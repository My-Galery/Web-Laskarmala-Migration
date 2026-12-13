<?php

namespace Tests\Unit;

use Tests\TestCase;

class TimezoneConfigurationTest extends TestCase
{
    public function test_application_uses_jakarta_timezone(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('Asia/Jakarta', date_default_timezone_get());
    }
}
