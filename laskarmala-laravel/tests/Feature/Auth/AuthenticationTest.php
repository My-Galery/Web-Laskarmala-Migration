<?php

namespace Tests\Feature\Auth;

use App\Mail\AdminLoginOtp;
use App\Models\OtpChallenge;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['auth.otp_hash_key' => str_repeat('t', 64)]);
        config(['session.lifetime' => 480]);
        Mail::fake();
    }

    public function test_admin_login_page_is_available_and_public_registration_is_disabled(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('Masuk admin');
        $this->get('/register')->assertNotFound();
    }

    public function test_correct_password_issues_otp_without_authenticating_until_verification(): void
    {
        $user = User::factory()->create(['username' => 'leader', 'password' => Hash::make('secret')]);

        $this->post('/admin/login', ['username' => 'LEADER', 'password' => 'secret'])
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();
        $challenge = OtpChallenge::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(0, $challenge->attempts);
        $this->assertSame(64, strlen($challenge->code_hash));
        $this->assertNotSame('secret', $challenge->code_hash);
        Mail::assertSent(AdminLoginOtp::class);
        $this->assertSame(480, config('session.lifetime'));
    }

    public function test_wrong_password_counts_failures_and_locks_after_five_attempts(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret')]);

        foreach (range(1, 5) as $attempt) {
            $this->from('/admin/login')->post('/admin/login', [
                'username' => $user->username,
                'password' => 'wrong',
            ])->assertRedirect('/admin/login');
        }

        $this->assertSame(0, $user->fresh()->failed_attempts);
        $this->assertEqualsWithDelta(900, abs($user->fresh()->locked_until->diffInSeconds(now())), 1);
        $this->post('/admin/login', ['username' => $user->username, 'password' => 'secret'])
            ->assertSessionHasErrors('login');
        Mail::assertNothingSent();
    }

    public function test_account_can_login_after_fifteen_minute_lockout(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('secret'),
            'locked_until' => now()->addMinutes(15),
        ]);

        $this->travel(15)->minutes();
        $this->post('/admin/login', ['username' => $user->username, 'password' => 'secret'])
            ->assertRedirect(route('admin.login'));
        Mail::assertSent(AdminLoginOtp::class);
    }

    public function test_valid_otp_authenticates_once_and_logout_invalidates_session(): void
    {
        $user = $this->beginLogin();
        $otp = $this->sentOtp();
        $sessionId = session()->getId();

        $this->post('/admin/otp/verify', ['code' => $otp])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($sessionId, session()->getId());
        $this->assertEqualsWithDelta(8 * 60 * 60, session()->get('admin_auth_expires_at') - now()->timestamp, 1);
        $this->assertNotNull(OtpChallenge::firstOrFail()->used_at);
        $this->get('/admin/dashboard')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->post('/admin/logout')->assertRedirect(route('admin.login'));
        $this->assertGuest();
        $this->get('/admin/dashboard')->assertRedirect(route('admin.login'));
    }

    public function test_absolute_eight_hour_session_expiry_is_enforced(): void
    {
        $this->withSession(['admin_auth_expires_at' => now()->subSecond()->timestamp])
            ->actingAs(User::factory()->create())
            ->get('/admin/dashboard')
            ->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_wrong_expired_and_reused_otp_are_rejected(): void
    {
        $this->beginLogin();
        $this->post('/admin/otp/verify', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertSame(1, OtpChallenge::firstOrFail()->attempts);

        $this->travel(5)->minutes();
        $this->post('/admin/otp/verify', ['code' => $this->sentOtp()])->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_used_otp_cannot_be_replayed(): void
    {
        $user = $this->beginLogin();
        $pending = session()->get('admin_otp');

        $this->post('/admin/otp/verify', ['code' => $this->sentOtp()])->assertRedirect(route('admin.dashboard'));
        $this->assertNotNull(OtpChallenge::firstOrFail()->used_at);
        $this->post('/admin/logout');
        $this->withSession(['admin_otp' => $pending])
            ->post('/admin/otp/verify', ['code' => $this->sentOtp()])
            ->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_resend_replaces_the_prior_challenge(): void
    {
        $this->beginLogin();
        $firstChallengeId = session()->get('admin_otp.challenge_id');

        $this->travel(5)->minutes();
        $this->post('/admin/otp/resend')->assertRedirect(route('admin.login'));
        $this->assertDatabaseMissing('otp_challenges', ['id' => $firstChallengeId]);
        $this->assertDatabaseCount('otp_challenges', 1);
        $this->assertNotSame($firstChallengeId, session()->get('admin_otp.challenge_id'));
    }

    public function test_fifth_wrong_otp_attempt_ends_pending_login(): void
    {
        $this->beginLogin();

        foreach (range(1, 5) as $attempt) {
            $response = $this->post('/admin/otp/verify', ['code' => '000000']);
        }

        $response->assertRedirect(route('admin.login'));
        $this->assertSame(5, OtpChallenge::firstOrFail()->attempts);
        $this->assertGuest();
    }

    public function test_inactive_and_disallowed_roles_cannot_authenticate_or_access_admin(): void
    {
        $inactive = User::factory()->create(['is_active' => false, 'password' => Hash::make('secret')]);
        $this->post('/admin/login', ['username' => $inactive->username, 'password' => 'secret'])
            ->assertSessionHasErrors('login');
        $this->withSession(['admin_auth_expires_at' => now()->addHours(8)->timestamp])
            ->actingAs(User::factory()->create(['role' => 'member']))
            ->get('/admin/dashboard')->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_owner_middleware_denies_admin_role(): void
    {
        Route::get('/__test-owner', fn () => 'ok')->middleware(['web', 'admin.role', 'admin.owner']);

        $this->withSession(['admin_auth_expires_at' => now()->addHours(8)->timestamp])
            ->actingAs(User::factory()->create(['role' => 'admin']))
            ->get('/__test-owner')->assertForbidden();
    }

    private function beginLogin(): User
    {
        $user = User::factory()->create(['password' => Hash::make('secret')]);
        $this->post('/admin/login', ['username' => $user->username, 'password' => 'secret'])
            ->assertRedirect(route('admin.login'));

        return $user;
    }

    private function sentOtp(): string
    {
        $sent = null;
        Mail::assertSent(AdminLoginOtp::class, function (AdminLoginOtp $mail) use (&$sent): bool {
            $sent = $mail->code;
            return true;
        });

        return $sent;
    }
}
