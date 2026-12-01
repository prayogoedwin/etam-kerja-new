<?php

namespace Tests\Feature;

use Tests\TestCase;

class LoginPagePerformanceTest extends TestCase
{
    public function test_halaman_login_memakai_aset_lokal_bukan_unsplash(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Login')
            ->assertSee('login-bg.jpg', false)
            ->assertDontSee('images.unsplash.com')
            ->assertDontSee('cdn.jsdelivr.net')
            ->assertDontSee('code.jquery.com');
    }
}
