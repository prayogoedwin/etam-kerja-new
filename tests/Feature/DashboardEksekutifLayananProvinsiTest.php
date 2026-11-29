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

class DashboardEksekutifLayananProvinsiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super-admin', 'eksekutif-provinsi'] as $name) {
            Role::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }
    }

    public function test_dashboard_provinsi_menampilkan_ringkasan_layanan(): void
    {
        $blkA = EtamBlk::create([
            'nama_lembaga' => 'BLK Dashboard A',
            'tipe_lembaga' => 1,
            'provinsi_id' => 64,
        ]);
        $blkB = EtamBlk::create([
            'nama_lembaga' => 'BLK Dashboard B',
            'tipe_lembaga' => 1,
            'provinsi_id' => 64,
        ]);

        $this->buatPelatihan($blkA->id, 'Pelatihan A1');
        $this->buatPelatihan($blkA->id, 'Pelatihan A2');
        $pelatihanB = $this->buatPelatihan($blkB->id, 'Pelatihan B1');

        EtamBlkPelatihanPeserta::create([
            'blk_pelatihan_id' => $pelatihanB->id,
            'name' => 'Peserta Diterima Dash',
            'status_pendaftaran' => EtamBlkPelatihanPeserta::STATUS_DITERIMA,
        ]);
        EtamBlkPelatihanPeserta::create([
            'blk_pelatihan_id' => $pelatihanB->id,
            'name' => 'Peserta Lulus Dash',
            'status_pendaftaran' => EtamBlkPelatihanPeserta::STATUS_LULUS,
        ]);
        EtamBlkPelatihanPeserta::create([
            'blk_pelatihan_id' => $pelatihanB->id,
            'name' => 'Peserta Menunggu Dash',
            'status_pendaftaran' => EtamBlkPelatihanPeserta::STATUS_MENUNGGU,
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
            'nomor_sk' => 'SK/001',
            'created_by' => 1,
        ]);

        $aktif = User::factory()->create(['whatsapp' => '08'.fake()->unique()->numerify('##########')]);
        $nonaktif = User::factory()->create(['whatsapp' => '08'.fake()->unique()->numerify('##########')]);
        EtamPjk3Ajuan::create([
            'penyedia_id' => $aktif->id,
            'tanggal_ajuan' => now()->toDateString(),
            'status_verifikasi' => EtamPjk3Ajuan::STATUS_ACC,
            'masa_berlaku' => now()->addYear()->toDateString(),
        ]);
        EtamPjk3Ajuan::create([
            'penyedia_id' => $nonaktif->id,
            'tanggal_ajuan' => now()->subYears(2)->toDateString(),
            'status_verifikasi' => EtamPjk3Ajuan::STATUS_ACC,
            'masa_berlaku' => now()->subMonth()->toDateString(),
        ]);

        $kategori = EtamPengawasanK3Kategori::query()->first()
            ?? EtamPengawasanK3Kategori::create(['nama' => 'Listrik', 'kode' => 'LIS']);

        EtamPjk3Suket::create([
            'pjk3_penyedia_id' => $aktif->id,
            'perusahaan_id' => $aktif->id,
            'kategori_id' => $kategori->id,
            'status' => EtamPjk3Suket::STATUS_DRAFT,
            'created_by' => $aktif->id,
        ]);
        EtamPjk3Suket::create([
            'pjk3_penyedia_id' => $aktif->id,
            'perusahaan_id' => $aktif->id,
            'kategori_id' => $kategori->id,
            'status' => EtamPjk3Suket::STATUS_TTD_KADIS,
            'is_layak' => 1,
            'created_by' => $aktif->id,
        ]);
        EtamPjk3Suket::create([
            'pjk3_penyedia_id' => $aktif->id,
            'perusahaan_id' => $aktif->id,
            'kategori_id' => $kategori->id,
            'status' => EtamPjk3Suket::STATUS_TTD_KADIS,
            'is_layak' => 0,
            'created_by' => $aktif->id,
        ]);

        $user = User::factory()->create([
            'whatsapp' => '08'.fake()->unique()->numerify('##########'),
            'is_finished' => 1,
            'nik' => fake()->unique()->numerify('################'),
            'kode_struktur' => '99',
            'lokasi_kerja' => '64',
        ]);
        $user->assignRole('eksekutif-provinsi');

        $this->actingAs($user)
            ->get(route('dashboard.eksekutif'))
            ->assertOk()
            ->assertSee('Pelatihan BLK')
            ->assertSee('BLK Dashboard A')
            ->assertSee('BLK Dashboard B')
            ->assertSee('Peserta Pelatihan')
            ->assertSee('Pengajuan PP')
            ->assertSee('PJK3')
            ->assertSee('Ajuan SUKET')
            ->assertSee('Terbit Layak')
            ->assertSee('Terbit Tidak Layak')
            ->assertViewHas('blk_pelatihan', function (array $data) {
                return $data['per_blk']->contains(fn ($row) => $row->nama === 'BLK Dashboard A' && (int) $row->total === 2)
                    && $data['per_blk']->contains(fn ($row) => $row->nama === 'BLK Dashboard B' && (int) $row->total === 1)
                    && (int) $data['total'] >= 3;
            })
            ->assertViewHas('blk_peserta', function (array $data) {
                return (int) $data['pendaftar'] >= 3
                    && (int) $data['diterima'] >= 1
                    && (int) $data['lulus'] >= 1;
            })
            ->assertViewHas('pp', function (array $data) {
                return (int) $data['total'] >= 2
                    && (int) $data['terbit_sk'] >= 1
                    && (int) $data['proses'] >= 1;
            })
            ->assertViewHas('pjk3', function (array $data) {
                return (int) $data['total'] >= 2
                    && (int) $data['aktif'] >= 1
                    && (int) $data['nonaktif'] >= 1;
            })
            ->assertViewHas('suket', function (array $data) {
                return (int) $data['proses'] >= 1
                    && (int) $data['layak'] >= 1
                    && (int) $data['tidak_layak'] >= 1;
            });
    }

    private function buatPelatihan(int $blkId, string $nama): EtamBlkPelatihan
    {
        return EtamBlkPelatihan::create([
            'pelatihan_untuk' => EtamBlkPelatihan::UNTUK_PENCARI,
            'blk_id' => $blkId,
            'nama_pelatihan' => $nama,
            'sumber_pembiayaan' => 0,
            'tanggal_pendaftaran' => now()->subDay()->toDateString(),
            'tanggal_pendaftaran_selesai' => now()->addDays(7)->toDateString(),
            'tanggal_pelaksanaan' => now()->addDays(10)->toDateString(),
            'tanggal_pelaksanaan_selesai' => now()->addDays(20)->toDateString(),
            'tipe_pelatihan' => 0,
            'status' => EtamBlkPelatihan::STATUS_AKTIF,
            'slug' => 'dash-'.uniqid(),
        ]);
    }
}
