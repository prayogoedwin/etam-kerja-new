<?php

namespace Tests\Feature;

use App\Models\Lowongan;
use App\Models\User;
use App\Models\UserAdmin;
use App\Models\UserIntegrasi;
use App\Models\UserPencari;
use App\Models\UserPenyedia;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DataIntegrasiFilterTest extends TestCase
{
    use DatabaseTransactions;

    private UserIntegrasi $integrasi;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super-admin', 'pencari-kerja', 'penyedia-kerja'] as $name) {
            Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        $this->admin = User::factory()->create([
            'whatsapp' => '08'.fake()->unique()->numerify('##########'),
            'is_finished' => 1,
        ]);
        $this->admin->assignRole('super-admin');
        UserAdmin::create([
            'user_id' => $this->admin->id,
            'province_id' => 64,
        ]);

        $this->integrasi = UserIntegrasi::create([
            'username' => 'filter_uji_'.uniqid(),
            'kode_integrasi' => 'BLKPPN',
            'nama_instansi' => 'BLK Kota Balikpapan',
            'password' => bcrypt('secret'),
            'client_id' => UserIntegrasi::generateClientId(),
            'api_key' => UserIntegrasi::generateApiKey(),
            'status' => 1,
            'keterangan' => 'Filter Test',
        ]);
    }

    public function test_data_pencari_menampilkan_dan_filter_integrasi(): void
    {
        $user = User::factory()->create([
            'whatsapp' => '08'.fake()->unique()->numerify('##########'),
            'is_finished' => 1,
        ]);
        $user->assignRole('pencari-kerja');

        $pencari = UserPencari::create([
            'user_id' => $user->id,
            'ktp' => '6401010101010777',
            'name' => 'Pencari Integrasi Filter',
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
            'posted_by' => $user->id,
            'is_diterima' => 0,
            'ex_tambang' => 'N',
            'disabilitas' => 0,
            'id_integration' => $this->integrasi->id,
        ]);

        $this->actingAs($this->admin)
            ->get(route('datapencari.index'))
            ->assertOk()
            ->assertSee('Filter User Integrasi')
            ->assertSee($this->integrasi->nama_instansi)
            ->assertDontSee($this->integrasi->username, false);

        $ajax = $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('datapencari.index', ['id_integration' => $this->integrasi->id]))
            ->assertOk();

        $names = collect($ajax->json('data'))->pluck('name');
        $this->assertTrue($names->contains($pencari->name));
        $labels = collect($ajax->json('data'))->pluck('integrasi_label');
        $this->assertTrue($labels->contains('BLK Kota Balikpapan (#'.$this->integrasi->id.')'));
        $this->assertFalse($labels->contains(fn ($v) => str_contains((string) $v, '@')));
    }

    public function test_data_penyedia_dan_lowongan_filter_integrasi(): void
    {
        $user = User::factory()->create([
            'whatsapp' => '08'.fake()->unique()->numerify('##########'),
            'is_finished' => 1,
        ]);
        $user->assignRole('penyedia-kerja');

        $penyedia = UserPenyedia::create([
            'user_id' => $user->id,
            'name' => 'Perusahaan Integrasi Filter',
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
            'posted_by' => $user->id,
            'id_integration' => $this->integrasi->id,
        ]);

        Lowongan::create([
            'jabatan_id' => 1,
            'sektor_id' => 1,
            'tanggal_start' => now()->toDateString(),
            'tanggal_end' => now()->addDays(10)->toDateString(),
            'judul_lowongan' => 'Lowongan Integrasi Filter',
            'kabkota_id' => 6472,
            'lokasi_penempatan_text' => 'Samarinda',
            'kisaran_gaji' => 3000000,
            'jumlah_pria' => 1,
            'jumlah_wanita' => 1,
            'deskripsi' => 'Tes filter integrasi',
            'pendidikan_id' => 3,
            'jurusan_id' => 1,
            'marital_id' => '1',
            'tipe_lowongan' => 0,
            'status_id' => 0,
            'posted_by' => $user->id,
            'id_integration' => $this->integrasi->id,
        ]);

        $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('datapenyedia.index', ['id_integration' => $this->integrasi->id]))
            ->assertOk()
            ->assertJsonFragment(['name' => $penyedia->name]);

        $lowonganAjax = $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('lowongan.admin.index', [
                'draw' => 1,
                'start' => 0,
                'length' => 50,
                'id_integration' => $this->integrasi->id,
            ]))
            ->assertOk();

        $judul = collect($lowonganAjax->json('data'))->pluck('judul_lowongan');
        $this->assertTrue($judul->contains('Lowongan Integrasi Filter'));

        // Lowongan lama: id_integration hanya di perusahaan
        Lowongan::create([
            'jabatan_id' => 1,
            'sektor_id' => 1,
            'tanggal_start' => now()->toDateString(),
            'tanggal_end' => now()->addDays(10)->toDateString(),
            'judul_lowongan' => 'Lowongan Via Penyedia Saja',
            'kabkota_id' => 6472,
            'lokasi_penempatan_text' => 'Samarinda',
            'kisaran_gaji' => 3000000,
            'jumlah_pria' => 1,
            'jumlah_wanita' => 1,
            'deskripsi' => 'Tanpa id di lowongan',
            'pendidikan_id' => 3,
            'jurusan_id' => 1,
            'marital_id' => '1',
            'tipe_lowongan' => 0,
            'status_id' => 0,
            'posted_by' => $user->id,
            'id_integration' => null,
        ]);

        $viaPenyedia = $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('lowongan.admin.index', [
                'draw' => 1,
                'start' => 0,
                'length' => 50,
                'id_integration' => $this->integrasi->id,
            ]))
            ->assertOk();

        $judulVia = collect($viaPenyedia->json('data'))->pluck('judul_lowongan');
        $this->assertTrue($judulVia->contains('Lowongan Via Penyedia Saja'));
        $labels = collect($viaPenyedia->json('data'))->pluck('integrasi_label');
        $this->assertTrue($labels->contains('BLK Kota Balikpapan (#'.$this->integrasi->id.')'));
    }
}
