<?php

namespace Tests\Feature;

use App\Models\BLK\EtamBlk;
use App\Models\BLK\EtamBlkPelatihan;
use App\Models\BLK\EtamBlkPelatihanPeserta;
use App\Models\HI\PP\EtamHiPpAjuan;
use App\Models\Pengawasan\K3\EtamPengawasanK3Kategori;
use App\Models\Pengawasan\Pjk3\EtamPjk3Ajuan;
use App\Models\Pengawasan\Pjk3\EtamPjk3Suket;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardLayananCountingTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super-admin', 'admin-bidang'] as $name) {
            Role::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }
    }

    public function test_dashboard_admin_tidak_tampil_sample_draft_dan_tampil_counting_layanan(): void
    {
        $this->seedLayananData();

        $user = User::factory()->create([
            'whatsapp' => '08'.fake()->unique()->numerify('##########'),
            'is_finished' => 1,
            'nik' => fake()->unique()->numerify('################'),
            'kode_struktur' => '99',
            'lokasi_kerja' => '64',
        ]);
        $user->assignRole('super-admin');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Sample LHA')
            ->assertDontSee('cek template')
            ->assertSee('Ajuan PP')
            ->assertSee('Sudah TTD Kadis')
            ->assertSee('Perusahaan PJK3')
            ->assertSee('Ajuan Suket')
            ->assertSee('Layak + TTD Kadis')
            ->assertSee('Pelatihan')
            ->assertSee('Pendaftar')
            ->assertViewHas('layanan', function (array $data) {
                return (int) $data['pp']['total'] >= 2
                    && (int) $data['pp']['ttd_kadis'] >= 1
                    && (int) $data['pjk3']['total'] >= 1
                    && (int) $data['suket']['total'] >= 2
                    && (int) $data['suket']['layak_ttd_kadis'] >= 1
                    && (int) $data['pelatihan']['total'] >= 1
                    && (int) $data['pelatihan']['pendaftar'] >= 2
                    && (int) $data['pelatihan']['diterima'] >= 1
                    && (int) $data['pelatihan']['lulus'] >= 1;
            });
    }

    public function test_dashboard_bidang_k3_tampil_counting_bukan_draft_sample(): void
    {
        $user = User::factory()->create([
            'whatsapp' => '08'.fake()->unique()->numerify('##########'),
            'is_finished' => 1,
            'nik' => fake()->unique()->numerify('################'),
            'kode_struktur' => '21',
            'lokasi_kerja' => '64',
        ]);
        $user->assignRole('admin-bidang');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('backend.dashboard.index_bidangk3')
            ->assertDontSee('Sample LHA')
            ->assertSee('Ajuan PP')
            ->assertSee('Perusahaan PJK3')
            ->assertSee('Ajuan Suket')
            ->assertSee('Pelatihan');
    }

    private function seedLayananData(): void
    {
        $blk = EtamBlk::create([
            'nama_lembaga' => 'BLK Counting Test',
            'tipe_lembaga' => 1,
            'provinsi_id' => 64,
        ]);
        $pelatihan = EtamBlkPelatihan::create([
            'pelatihan_untuk' => EtamBlkPelatihan::UNTUK_PENCARI,
            'blk_id' => $blk->id,
            'nama_pelatihan' => 'Pelatihan Counting',
            'sumber_pembiayaan' => 0,
            'tanggal_pendaftaran' => now()->subDay()->toDateString(),
            'tanggal_pendaftaran_selesai' => now()->addDays(7)->toDateString(),
            'tanggal_pelaksanaan' => now()->addDays(10)->toDateString(),
            'tanggal_pelaksanaan_selesai' => now()->addDays(20)->toDateString(),
            'tipe_pelatihan' => 0,
            'status' => EtamBlkPelatihan::STATUS_AKTIF,
            'slug' => 'count-'.uniqid(),
        ]);

        EtamBlkPelatihanPeserta::create([
            'blk_pelatihan_id' => $pelatihan->id,
            'name' => 'Peserta Diterima Counting',
            'status_pendaftaran' => EtamBlkPelatihanPeserta::STATUS_DITERIMA,
        ]);
        EtamBlkPelatihanPeserta::create([
            'blk_pelatihan_id' => $pelatihan->id,
            'name' => 'Peserta Lulus Counting',
            'status_pendaftaran' => EtamBlkPelatihanPeserta::STATUS_LULUS,
        ]);

        EtamHiPpAjuan::create([
            'jenis_ajuan' => 1,
            'perusahaan_id' => 1,
            'verifikasi_admin' => 0,
            'verifikasi_kasi' => 0,
            'created_by' => 1,
        ]);
        EtamHiPpAjuan::create([
            'jenis_ajuan' => 1,
            'perusahaan_id' => 1,
            'verifikasi_admin' => 8,
            'verifikasi_kasi' => 8,
            'nomor_sk' => 'SK/COUNT/001',
            'created_by' => 1,
        ]);

        $penyedia = User::factory()->create([
            'whatsapp' => '08'.fake()->unique()->numerify('##########'),
        ]);
        EtamPjk3Ajuan::create([
            'penyedia_id' => $penyedia->id,
            'tanggal_ajuan' => now()->toDateString(),
            'status_verifikasi' => EtamPjk3Ajuan::STATUS_ACC,
            'masa_berlaku' => now()->addYear()->toDateString(),
        ]);

        $kategori = EtamPengawasanK3Kategori::query()->first()
            ?? EtamPengawasanK3Kategori::create(['nama' => 'Listrik Counting', 'kode' => 'LISC']);

        EtamPjk3Suket::create([
            'pjk3_penyedia_id' => $penyedia->id,
            'perusahaan_id' => $penyedia->id,
            'kategori_id' => $kategori->id,
            'status' => EtamPjk3Suket::STATUS_DRAFT,
            'created_by' => $penyedia->id,
        ]);
        EtamPjk3Suket::create([
            'pjk3_penyedia_id' => $penyedia->id,
            'perusahaan_id' => $penyedia->id,
            'kategori_id' => $kategori->id,
            'status' => EtamPjk3Suket::STATUS_TTD_KADIS,
            'is_layak' => 1,
            'created_by' => $penyedia->id,
        ]);
    }
}
