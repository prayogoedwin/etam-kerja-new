<?php

namespace Tests\Feature;

use App\Models\Lowongan;
use App\Models\User;
use App\Models\UserIntegrasi;
use App\Models\UserPencari;
use App\Models\UserPenyedia;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardEksekutifIntegrasiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super-admin', 'eksekutif-provinsi', 'pencari-kerja', 'penyedia-kerja'] as $name) {
            Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
    }

    public function test_dashboard_menampilkan_top_user_integrasi(): void
    {
        $integrasi = UserIntegrasi::create([
            'username' => 'dash_integrasi_'.uniqid(),
            'kode_integrasi' => 'DASHINT',
            'nama_instansi' => 'Instansi Dashboard Integrasi',
            'password' => bcrypt('secret'),
            'client_id' => UserIntegrasi::generateClientId(),
            'api_key' => UserIntegrasi::generateApiKey(),
            'status' => 1,
            'keterangan' => 'Dashboard Integrasi',
        ]);

        $pencariUser = User::factory()->create([
            'whatsapp' => '08'.fake()->unique()->numerify('##########'),
            'is_finished' => 1,
        ]);
        $pencariUser->assignRole('pencari-kerja');
        UserPencari::create([
            'user_id' => $pencariUser->id,
            'ktp' => '6401010101010888',
            'name' => 'Pencari Dash Integrasi',
            'tempat_lahir' => 'Samarinda',
            'tanggal_lahir' => '1995-01-01',
            'gender' => 'L',
            'id_provinsi' => 64,
            'id_kota' => 6472,
            'id_kecamatan' => 6472010,
            'alamat' => 'Jl. Tes',
            'kodepos' => '75111',
            'id_pendidikan' => 3,
            'id_jurusan' => 1,
            'tahun_lulus' => 2018,
            'id_status_perkawinan' => '1',
            'id_agama' => 1,
            'status_id' => 1,
            'is_alumni_bkk' => 0,
            'posted_by' => $pencariUser->id,
            'is_diterima' => 0,
            'ex_tambang' => 'N',
            'disabilitas' => 0,
            'id_integration' => $integrasi->id,
        ]);

        $penyediaUser = User::factory()->create([
            'whatsapp' => '08'.fake()->unique()->numerify('##########'),
            'is_finished' => 1,
        ]);
        $penyediaUser->assignRole('penyedia-kerja');
        UserPenyedia::create([
            'user_id' => $penyediaUser->id,
            'name' => 'Perusahaan Dash Integrasi',
            'luar_negri' => 0,
            'jenis_perusahaan' => 1,
            'id_sektor' => 1,
            'id_provinsi' => 64,
            'id_kota' => 6472,
            'id_kecamatan' => 6472010,
            'alamat' => 'Jl. Perusahaan',
            'kodepos' => '75111',
            'telpon' => '054112345',
            'jabatan' => 'HRD',
            'status_id' => 1,
            'posted_by' => $penyediaUser->id,
            'id_integration' => $integrasi->id,
        ]);

        Lowongan::create([
            'jabatan_id' => 1,
            'sektor_id' => 1,
            'tanggal_start' => now()->toDateString(),
            'tanggal_end' => now()->addDays(10)->toDateString(),
            'judul_lowongan' => 'Lowongan Dash Integrasi',
            'kabkota_id' => 6472,
            'lokasi_penempatan_text' => 'Samarinda',
            'kisaran_gaji' => 3000000,
            'jumlah_pria' => 1,
            'jumlah_wanita' => 1,
            'deskripsi' => 'Tes dashboard integrasi',
            'pendidikan_id' => 3,
            'jurusan_id' => 1,
            'marital_id' => '1',
            'tipe_lowongan' => 0,
            'status_id' => 1,
            'posted_by' => $penyediaUser->id,
            'id_integration' => $integrasi->id,
        ]);

        $admin = User::factory()->create([
            'whatsapp' => '08'.fake()->unique()->numerify('##########'),
            'is_finished' => 1,
            'nik' => fake()->unique()->numerify('################'),
            'kode_struktur' => '99',
            'lokasi_kerja' => '64',
        ]);
        $admin->assignRole('eksekutif-provinsi');

        $this->actingAs($admin)
            ->get(route('dashboard.eksekutif'))
            ->assertOk()
            ->assertSee('Top 5 User Integrasi')
            ->assertSee($integrasi->nama_instansi)
            ->assertSee('Pencari Kerja')
            ->assertSee('Perusahaan')
            ->assertSee('Lowongan')
            ->assertViewHas('top_integrasi', function ($rows) use ($integrasi) {
                $row = collect($rows)->firstWhere('id', $integrasi->id);

                return $row
                    && (int) $row->pencari >= 1
                    && (int) $row->perusahaan >= 1
                    && (int) $row->lowongan >= 1;
            });
    }
}
