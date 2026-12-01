<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class SiteMaintenanceBerandaTest extends TestCase
{
    public function test_beranda_tampil_maintenance_jika_flag_aktif(): void
    {
        Config::set('app.site_maintenance', true);

        $this->get('/')
            ->assertOk()
            ->assertSee('Sedang dalam pemeliharaan')
            ->assertDontSee('Ke halaman Login')
            ->assertDontSee('Beranda')
            ->assertDontSee('Daftar Sekarang');

        $this->get(route('login'))->assertOk();
    }

    public function test_beranda_normal_jika_flag_mati(): void
    {
        Config::set('app.site_maintenance', false);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Sedang dalam pemeliharaan');
    }
}
