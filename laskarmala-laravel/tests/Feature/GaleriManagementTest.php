<?php

namespace Tests\Feature;

use App\Models\Galeri;
use App\Models\GalleryAlbum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GaleriManagementTest extends TestCase
{
    use RefreshDatabase;

    private function png(string $name = 'photo.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p9sAAAAASUVORK5CYII='));
    }

    private function admin(): User
    {
        $user = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($user)->withSession(['admin_auth_expires_at' => now()->addHours(8)->timestamp]);

        return $user;
    }

    public function test_admin_can_manage_albums_and_delete_does_not_delete_photos(): void
    {
        $this->admin();
        $this->post(route('admin.dashboard.galeri.album.store'), [
            'name' => 'Kemah Bakti', 'description' => 'Dokumentasi kegiatan.', 'event_date' => '2026-12-10', 'sort_order' => 2, 'is_published' => '1',
        ])->assertRedirect(route('admin.dashboard.galeri.index'));

        $album = GalleryAlbum::query()->firstOrFail();
        $this->assertSame('kemah-bakti', $album->slug);
        $this->put(route('admin.dashboard.galeri.album.update', $album), [
            'name' => 'Kemah Bakti Tahunan', 'description' => 'Diperbarui.', 'event_date' => '2026-12-11', 'sort_order' => 1, 'is_published' => '1',
        ])->assertRedirect(route('admin.dashboard.galeri.index'));
        $this->assertSame('kemah-bakti-tahunan', $album->fresh()->slug);

        $item = Galeri::query()->create(['album_id' => $album->id, 'title' => 'Foto kemah', 'type' => 'foto', 'file_path' => 'galeri/2026/example.jpg']);
        $this->delete(route('admin.dashboard.galeri.album.destroy', $album->fresh()))->assertRedirect(route('admin.dashboard.galeri.index'));
        $this->assertDatabaseHas('galeri', ['id' => $item->id, 'album_id' => null]);
    }

    public function test_admin_can_upload_replace_and_delete_photo_with_safe_file_lifecycle(): void
    {
        Storage::fake('public');
        $this->admin();
        $album = GalleryAlbum::query()->create(['name' => 'Latihan', 'slug' => 'latihan']);
        $this->post(route('admin.dashboard.galeri.store'), [
            'title' => 'Latihan tali-temali', 'type' => 'foto', 'album_id' => $album->id, 'sort_order' => 0,
            'file' => $this->png('latihan.png'),
        ])->assertRedirect(route('admin.dashboard.galeri.index'));

        $item = Galeri::query()->firstOrFail();
        $oldPath = $item->file_path;
        Storage::disk('public')->assertExists($oldPath);
        $this->put(route('admin.dashboard.galeri.update', $item), [
            'title' => 'Latihan diperbarui', 'type' => 'foto', 'album_id' => $album->id, 'sort_order' => 1,
            'file' => $this->png('replacement.png'),
        ])->assertRedirect(route('admin.dashboard.galeri.index'));
        $item->refresh();
        $this->assertNotSame($oldPath, $item->file_path);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($item->file_path);

        $this->delete(route('admin.dashboard.galeri.destroy', $item))->assertRedirect(route('admin.dashboard.galeri.index'));
        Storage::disk('public')->assertMissing($item->file_path);
        $this->assertDatabaseMissing('galeri', ['id' => $item->id]);
    }

    public function test_upload_validation_rejects_invalid_type_and_oversized_file(): void
    {
        Storage::fake('public');
        $this->admin();
        $payload = ['title' => 'Foto uji validasi', 'type' => 'foto', 'sort_order' => 0];
        $this->post(route('admin.dashboard.galeri.store'), [...$payload, 'file' => UploadedFile::fake()->create('payload.txt', 10, 'text/plain')])
            ->assertSessionHasErrors('file');
        $this->post(route('admin.dashboard.galeri.store'), [...$payload, 'file' => UploadedFile::fake()->create('big.jpg', 4097, 'image/jpeg')])
            ->assertSessionHasErrors('file');
        $this->assertDatabaseCount('galeri', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_video_requires_https_and_public_gallery_uses_combined_route_without_breaking_news_detail(): void
    {
        Storage::fake('public');
        $this->admin();
        $this->post(route('admin.dashboard.galeri.store'), [
            'title' => 'Video kegiatan', 'type' => 'video', 'video_url' => 'http://example.test/video', 'sort_order' => 0,
        ])->assertSessionHasErrors('video_url');
        $this->post(route('admin.dashboard.galeri.store'), [
            'title' => 'Video kegiatan', 'type' => 'video', 'video_url' => 'https://example.test/video', 'sort_order' => 0,
        ])->assertRedirect(route('admin.dashboard.galeri.index'));

        $this->get('/galeri')->assertOk()->assertSee('Foto dan video')->assertSee('Video kegiatan')
            ->assertSee('grid auto-rows-[200px] gap-4 md:grid-cols-4', false)
            ->assertSee('target="_blank" rel="noopener noreferrer"', false)
            ->assertSee('Belum ada warta yang diterbitkan.');
        $this->get('/galeri/video-kegiatan')->assertNotFound();
    }

    public function test_public_gallery_hides_items_in_unpublished_album_but_keeps_unassigned_items(): void
    {
        $draftAlbum = GalleryAlbum::query()->create(['name' => 'Dokumentasi privat', 'slug' => 'dokumentasi-privat', 'is_published' => false]);
        Galeri::query()->create(['album_id' => $draftAlbum->id, 'title' => 'Foto draf', 'type' => 'video', 'external_url' => 'https://example.test/draft']);
        Galeri::query()->create(['title' => 'Dokumentasi publik lama', 'type' => 'video', 'external_url' => 'https://example.test/public']);

        $this->get('/galeri')->assertOk()->assertSee('Dokumentasi publik lama')->assertDontSee('Foto draf');
    }

    public function test_admin_routes_are_protected_and_public_empty_state_is_preserved(): void
    {
        $this->get(route('admin.dashboard.galeri.index'))->assertRedirect(route('admin.login'));
        $member = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $this->actingAs($member)->withSession(['admin_auth_expires_at' => now()->addHours(8)->timestamp])
            ->get(route('admin.dashboard.galeri.index'))->assertRedirect(route('admin.login'));

        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $this->actingAs($owner)->withSession(['admin_auth_expires_at' => now()->addHours(8)->timestamp])
            ->get(route('admin.dashboard.galeri.index'))->assertOk()
            ->assertSee('Media Master Bawaan (Permanen)')->assertSee('Logo Utama Ambalan');

        auth()->logout();
        $this->get('/galeri')->assertOk()->assertSee('Belum ada dokumentasi.')
            ->assertSee('Foto dan video kegiatan akan tampil di sini setelah ditambahkan oleh admin ambalan.')
            ->assertSee('h-16', false)->assertSee('container-public', false);
    }
}
