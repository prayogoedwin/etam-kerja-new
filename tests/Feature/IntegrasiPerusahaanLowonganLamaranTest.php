<?php

namespace Tests\Feature;

use App\Models\Lamaran;
use App\Models\User;
use App\Models\UserIntegrasi;
use App\Models\UserPencari;
use App\Models\UserPenyedia;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class IntegrasiPerusahaanLowonganLamaranTest extends TestCase
{
    use DatabaseTransactions;

    private UserIntegrasi $integrasi;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['penyedia-kerja', 'pencari-kerja'] as $name) {
            Role::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        $this->integrasi = UserIntegrasi::create([
            'username' => 'integrasi_test_'.uniqid(),
            'password' => Hash::make('secret'),
            'client_id' => UserIntegrasi::generateClientId(),
            'api_key' => UserIntegrasi::generateApiKey(),
            'status' => 1,
            'keterangan' => 'test',
        ]);

        $issued = $this->integrasi->issueTokens();
        $this->token = $issued['access_token'];
    }

    public function test_register_perusahaan_lowongan_dan_update_status_lamaran(): void
    {
        $register = $this->withToken($this->token)
            ->postJson('/api/v1/integrasi/perusahaan/register', [
                'nama_perusahaan' => 'PT Integrasi API',
                'nib' => '998877665544'.random_int(10, 99),
                'sektor_id' => 1,
                'kabkota_id' => 6472,
                'kecamatan_id' => 6472010,
                'alamat' => 'Jl. API No. 1',
                'kodepos' => '75111',
                'telpon' => '0541123456',
                'jabatan_pic' => 'HRD',
                'email' => 'hrd.api.'.uniqid().'@example.test',
                'password' => 'secret123',
                'whatsapp' => '08'.fake()->unique()->numerify('##########'),
            ])
            ->assertCreated()
            ->assertJsonPath('status', true);

        $userId = (int) $register->json('data.user_id');
        $this->assertDatabaseHas('users_penyedia', [
            'user_id' => $userId,
            'id_integration' => $this->integrasi->id,
        ]);

        $lowonganResp = $this->withToken($this->token)
            ->postJson('/api/v1/integrasi/lowongan', [
                'user_id' => $userId,
                'judul_lowongan' => 'Teknisi API',
                'jabatan_id' => 1,
                'sektor_id' => 1,
                'tanggal_start' => now()->toDateString(),
                'tanggal_end' => now()->addDays(14)->toDateString(),
                'kabkota_id' => 6472,
                'lokasi_penempatan_text' => 'Samarinda',
                'kisaran_gaji' => 4000000,
                'jumlah_pria' => 1,
                'jumlah_wanita' => 0,
                'deskripsi' => 'Lowongan dari API integrasi',
                'pendidikan_id' => 3,
                'jurusan_id' => 1,
                'marital_id' => 'B',
                'status_id' => 1,
            ])
            ->assertCreated()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.judul_lowongan', 'Teknisi API');

        $lowonganId = (int) $lowonganResp->json('data.id');

        $pencariUser = User::factory()->create([
            'whatsapp' => '08'.fake()->unique()->numerify('##########'),
            'is_finished' => 1,
        ]);
        $pencariUser->assignRole('pencari-kerja');
        UserPencari::create([
            'user_id' => $pencariUser->id,
            'ktp' => '6401010101010'.random_int(100, 999),
            'name' => 'Pelamar API',
            'tempat_lahir' => 'Samarinda',
            'tanggal_lahir' => '2000-01-01',
            'gender' => 'L',
            'id_provinsi' => 64,
            'id_kota' => 6472,
            'id_kecamatan' => 6472010,
            'alamat' => 'Jl. Pelamar',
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
        ]);

        $lamaran = Lamaran::create([
            'pencari_id' => $pencariUser->id,
            'lowongan_id' => $lowonganId,
            'kabkota_penempatan_id' => 6472,
            'progres_id' => 4,
            'keterangan' => null,
        ]);

        $this->withToken($this->token)
            ->getJson('/api/v1/integrasi/lamaran?user_id='.$userId)
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonFragment(['id' => $lamaran->id, 'progres_id' => 4]);

        $this->withToken($this->token)
            ->putJson('/api/v1/integrasi/lamaran/'.$lamaran->id.'/status', [
                'progres_id' => 3,
                'keterangan' => 'Diterima kerja',
            ])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.progres_id', 3);

        $this->assertDatabaseHas('etam_lamaran', [
            'id' => $lamaran->id,
            'progres_id' => 3,
            'keterangan' => 'Diterima kerja',
        ]);
        $this->assertDatabaseHas('users_pencari', [
            'user_id' => $pencariUser->id,
            'is_diterima' => 1,
        ]);
    }

    public function test_input_lowongan_ditolak_jika_perusahaan_bukan_milik_integrasi(): void
    {
        $foreign = User::factory()->create([
            'whatsapp' => '08'.fake()->unique()->numerify('##########'),
            'is_finished' => 1,
        ]);
        UserPenyedia::create([
            'user_id' => $foreign->id,
            'name' => 'PT Asing',
            'nib' => '1122334455',
            'id_sektor' => 1,
            'id_provinsi' => 64,
            'id_kota' => 6472,
            'id_kecamatan' => 6472010,
            'alamat' => 'Jl. Asing',
            'status_id' => 1,
            'posted_by' => $foreign->id,
            'id_integration' => null,
        ]);

        $this->withToken($this->token)
            ->postJson('/api/v1/integrasi/lowongan', [
                'user_id' => $foreign->id,
                'judul_lowongan' => 'Tidak Boleh',
                'jabatan_id' => 1,
                'sektor_id' => 1,
                'tanggal_start' => now()->toDateString(),
                'tanggal_end' => now()->addDays(7)->toDateString(),
                'kabkota_id' => 6472,
                'lokasi_penempatan_text' => 'Samarinda',
                'kisaran_gaji' => 3000000,
                'jumlah_pria' => 1,
                'jumlah_wanita' => 0,
                'deskripsi' => 'Forbidden',
                'pendidikan_id' => 3,
                'jurusan_id' => 1,
                'marital_id' => 'B',
            ])
            ->assertNotFound()
            ->assertJsonPath('status', false);
    }
}
