<?php

namespace Tests\Feature;

use App\Models\Lowongan;
use App\Models\User;
use App\Models\UserPencari;
use App\Models\UserPenyedia;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DepanLowonganDaftarTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate([
            'name' => 'pencari-kerja',
            'guard_name' => 'web',
        ]);
    }

    public function test_detail_lowongan_menampilkan_tombol_daftar(): void
    {
        $lowongan = $this->makeLowongan();

        $this->get(route('lowongan.show', ['id' => encode_url($lowongan->id)]))
            ->assertOk()
            ->assertSee('Detail Lowongan')
            ->assertSee('Daftar')
            ->assertSee('/depan/lowongan-detail/', false)
            ->assertSee('/daftar', false);
    }

    public function test_beranda_kartu_lowongan_mengarah_ke_detail(): void
    {
        config(['app.site_maintenance' => false]);
        $lowongan = $this->makeLowongan();

        $response = $this->get('/');
        $response->assertOk()
            ->assertSee('Sales Promotor Team')
            ->assertSee('Lihat Detail')
            ->assertSee('loker-card-link', false)
            ->assertSee('/depan/lowongan-detail/', false);
    }

    public function test_tombol_daftar_guest_diarahkan_ke_login(): void
    {
        $lowongan = $this->makeLowongan();

        $this->get(route('depan.lowongan.daftar', ['id' => encode_url($lowongan->id)]))
            ->assertRedirect(route('login'));
    }

    public function test_tombol_daftar_login_diarahkan_ke_halaman_lamar_akun(): void
    {
        $lowongan = $this->makeLowongan();
        $user = User::factory()->create([
            'whatsapp' => '08'.fake()->unique()->numerify('##########'),
            'is_finished' => 1,
        ]);
        $user->assignRole('pencari-kerja');
        UserPencari::create([
            'user_id' => $user->id,
            'ktp' => '6401010101010999',
            'name' => 'Pencari Lamar',
            'tempat_lahir' => 'Samarinda',
            'tanggal_lahir' => '2000-01-01',
            'gender' => 'L',
            'id_provinsi' => 64,
            'id_kota' => 6472,
            'id_kecamatan' => 6472010,
            'alamat' => 'Jl. Pencari',
            'kodepos' => '75111',
            'id_pendidikan' => 3,
            'id_jurusan' => 1,
            'tahun_lulus' => 2018,
            'id_status_perkawinan' => '1',
            'id_agama' => 1,
            'status_id' => 1,
            'is_alumni_bkk' => 0,
            'posted_by' => $user->id,
            'is_diterima' => 0,
            'ex_tambang' => 'N',
        ]);

        $this->actingAs($user)
            ->get(route('depan.lowongan.daftar', ['id' => encode_url($lowongan->id)]))
            ->assertRedirect(route('lowongan.pencari.index', ['lamar' => $lowongan->id]));
    }

    private function makeLowongan(): Lowongan
    {
        $penyediaUser = User::factory()->create([
            'whatsapp' => '08'.fake()->unique()->numerify('##########'),
            'is_finished' => 1,
        ]);
        UserPenyedia::create([
            'user_id' => $penyediaUser->id,
            'name' => 'PT Duta Abadi Primantara',
            'nib' => '1234567890',
            'id_sektor' => 1,
            'id_provinsi' => 64,
            'id_kota' => 6472,
            'id_kecamatan' => 6472010,
            'alamat' => 'Jl. Nusyirwan Ismail, Samarinda',
            'status_id' => 1,
            'posted_by' => $penyediaUser->id,
        ]);

        return Lowongan::create([
            'jabatan_id' => 1,
            'sektor_id' => 1,
            'tanggal_start' => now()->toDateString(),
            'tanggal_end' => now()->addDays(14)->toDateString(),
            'judul_lowongan' => 'Sales Promotor Team',
            'deskripsi' => 'Butuh tenaga sales',
            'kisaran_gaji' => 3983882,
            'kabkota_id' => 6472,
            'lokasi_penempatan_text' => 'Samarinda',
            'jumlah_pria' => 2,
            'jumlah_wanita' => 0,
            'pendidikan_id' => 3,
            'jurusan_id' => 1,
            'marital_id' => 'B',
            'status_id' => 1,
            'acc_by' => 1,
            'acc_by_role' => 1,
            'posted_by' => $penyediaUser->id,
            'tipe_lowongan' => 0,
        ]);
    }
}
