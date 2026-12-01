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

    public function test_login_skip_recaptcha_tidak_memuat_script_google(): void
    {
        config(['services.recaptcha.skip' => true]);

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('recaptcha/api.js', false)
            ->assertSee('RECAPTCHA_SKIP = true', false);
    }

    public function test_login_aktif_recaptcha_pakai_host_recaptcha_net(): void
    {
        config([
            'services.recaptcha.skip' => false,
            'services.recaptcha.site_key' => 'test-site-key',
            'services.recaptcha.js_host' => 'https://www.recaptcha.net',
        ]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('https://www.recaptcha.net/recaptcha/api.js?render=test-site-key', false)
            ->assertDontSee('https://www.google.com/recaptcha/api.js', false);
    }
}
