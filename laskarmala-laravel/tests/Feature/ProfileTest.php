<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProfileTest extends TestCase
{
    public function test_unapproved_breeze_profile_routes_are_not_available(): void
    {
        $this->get('/profile')->assertNotFound();
        $this->patch('/profile', [])->assertNotFound();
        $this->delete('/profile', [])->assertNotFound();
    }
}