<?php

namespace Tests\Feature;

use App\Models\BLK\EtamBlk;
use App\Models\BLK\EtamBlkPelatihan;
use App\Models\BLK\EtamBlkPelatihanPeserta;
use App\Models\EtamStruktur;
use App\Models\EtamTte;
use App\Models\EtamTteLog;
use App\Models\HI\PP\EtamHiPpAjuan;
use App\Models\Pengawasan\K3\EtamPengawasanK3Kategori;
use App\Models\Pengawasan\Pjk3\EtamPjk3Suket;
use App\Models\User;
use App\Models\UserPencari;
use App\Services\Blk\BlkSertifikatKelulusanService;
use App\Services\Tte\DsClient;
use App\Services\Tte\TteQueue;
use App\Services\Tte\TteService;
use App\Services\Tte\TteVerifikasi;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TteModuleTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        foreach (['super-admin', 'admin-provinsi', 'pencari-kerja', 'penyedia-kerja', 'kepala-balai', 'admin-balai', 'eksekutif-provinsi', 'petugas-bidang'] as $name) {
            Role::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }
    }

    public function test_eksekutif_bukan_dinas_tidak_akses_tte(): void
    {
        $kadis = $this->makeUser('eksekutif-provinsi');
        $eksekutifBiasa = $this->makeUser('eksekutif-provinsi', [
            'kode_struktur' => '1',
            'lokasi_kerja' => '64',
        ]);

        $this->actingAs($kadis)
            ->get(route('dashboard.eksekutif'))
            ->assertOk()
            ->assertSee('TTE')
            ->assertSee(route('tte.menunggu'), false)
            ->assertDontSee(route('pengawasan.k3.kadis.index'), false);

        $this->actingAs($kadis)
            ->get(route('tte.menunggu'))
            ->assertOk()
            ->assertSee('TTE')
            ->assertDontSee('K3 Pengawas')
            ->assertDontSee('Pengawasan K3');

        $this->actingAs($eksekutifBiasa)
            ->get(route('tte.menunggu'))
            ->assertForbidden();

        $this->actingAs($eksekutifBiasa)
            ->get(route('dashboard.eksekutif'))
            ->assertOk()
            ->assertDontSee('Pengawasan K3')
            ->assertDontSee(route('pengawasan.k3.kadis.index'), false)
            ->assertDontSee(route('tte.menunggu'), false);
    }

    public function test_enqueue_blk_muncul_di_kepala_balai_bukan_kadis(): void
    {
        $peserta = $this->buatPesertaBlk('34', 'Peserta Antrean Balai');
        app(TteQueue::class)->ajukanBlkUptd($peserta);

        $kepala = $this->makeUser('kepala-balai', ['kode_struktur' => '34', 'lokasi_kerja' => '64']);
        $kadis = $this->makeUser('eksekutif-provinsi');

        $judulBalai = collect($this->actingAs($kepala)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('tte.menunggu'))
            ->assertOk()
            ->json('data'))->pluck('judul');

        $this->assertTrue($judulBalai->contains(fn ($judul) => str_contains((string) $judul, 'Peserta Antrean Balai')));

        $judulKadis = collect($this->actingAs($kadis)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('tte.menunggu'))
            ->assertOk()
            ->json('data'))->pluck('judul');

        $this->assertFalse($judulKadis->contains(fn ($judul) => str_contains((string) $judul, 'Peserta Antrean Balai')));
    }

    public function test_kepala_balai_lain_tidak_melihat_antrean(): void
    {
        $peserta = $this->buatPesertaBlk('34', 'Hanya Balikpapan');
        app(TteQueue::class)->ajukanBlkUptd($peserta);

        $lain = $this->makeUser('kepala-balai', ['kode_struktur' => '35', 'lokasi_kerja' => '64']);

        $judul = collect($this->actingAs($lain)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('tte.menunggu'))
            ->json('data'))->pluck('judul');

        $this->assertFalse($judul->contains(fn ($item) => str_contains((string) $item, 'Hanya Balikpapan')));
    }

    public function test_tte_balai_membuat_antrean_kadis(): void
    {
        $peserta = $this->buatPesertaBlk('34', 'Alur Dua Jenjang');
        $tte = app(TteQueue::class)->ajukanBlkUptd($peserta);
        $kepala = $this->makeUser('kepala-balai', ['kode_struktur' => '34', 'lokasi_kerja' => '64']);
        $kadis = $this->makeUser('eksekutif-provinsi');

        $this->actingAs($kepala)
            ->post(route('tte.tandatangani'), ['tte_ids' => [$tte->id], 'passphrase' => 'rahasia-tte'])
            ->assertOk()
            ->assertJsonPath('berhasil', 1);

        $this->assertDatabaseHas('etam_blk_pelatihan_peserta', [
            'id' => $peserta->id,
            'status_ttd' => EtamBlkPelatihanPeserta::TTD_TTD_UPTD,
        ]);
        $this->assertTrue(EtamTte::query()
            ->where('nama_modul', 'blk')
            ->where('id_refrensi', $peserta->id)
            ->where('id_struktur', EtamStruktur::KODE_DINAS)
            ->where('kode_dokumen', EtamBlkPelatihanPeserta::TTE_DOK_SERTIFIKAT)
            ->where('status', EtamTte::STATUS_MENUNGGU)
            ->exists());

        $judulKadis = collect($this->actingAs($kadis)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('tte.menunggu'))
            ->json('data'))->pluck('judul');
        $this->assertTrue($judulKadis->contains(fn ($judul) => str_contains((string) $judul, 'Alur Dua Jenjang')));
    }

    public function test_tte_kadis_mengupdate_status_ttd(): void
    {
        $peserta = $this->buatPesertaBlk('34', 'Selesai Kadis', EtamBlkPelatihanPeserta::TTD_TTD_UPTD);
        $tte = app(TteQueue::class)->ajukan([
            'nama_modul' => 'blk',
            'nama_table' => $peserta->getTable(),
            'id_refrensi' => $peserta->id,
            'kolom_status_refrensi' => 'status_ttd',
            'id_struktur' => null,
            'judul' => 'Sertifikat BLK — Selesai Kadis',
        ]);
        $kadis = $this->makeUser('eksekutif-provinsi');

        $this->actingAs($kadis)
            ->post(route('tte.tandatangani'), ['tte_ids' => [$tte->id], 'passphrase' => 'rahasia-tte'])
            ->assertOk()
            ->assertJsonPath('berhasil', 1);

        $this->assertDatabaseHas('etam_blk_pelatihan_peserta', [
            'id' => $peserta->id,
            'status_ttd' => EtamBlkPelatihanPeserta::TTD_TTD_DINAS,
        ]);
        $this->assertDatabaseHas('etam_tte', [
            'id' => $tte->id,
            'status' => EtamTte::STATUS_BERHASIL,
            'user_id_tte' => $kadis->id,
        ]);
        $this->assertEquals(0, EtamTte::query()
            ->where('nama_modul', 'blk')
            ->where('id_refrensi', $peserta->id)
            ->where('status', EtamTte::STATUS_MENUNGGU)
            ->count());
    }

    public function test_tte_blk_dua_berkas_terpisah_lalu_pencari_unduh_zip(): void
    {
        $peserta = $this->buatPesertaBlk('34', 'Peserta Dua Berkas');
        $tteKompetensi = app(TteQueue::class)->ajukanBlkUptd($peserta);
        $kepala = $this->makeUser('kepala-balai', ['kode_struktur' => '34', 'lokasi_kerja' => '64']);
        $kadis = $this->makeUser('eksekutif-provinsi');
        $pencariUser = User::find($peserta->pencari->user_id);

        $this->assertSame(EtamBlkPelatihanPeserta::TTE_DOK_KOMPETENSI, $tteKompetensi->kode_dokumen);
        $folder = now()->format('Y').'/'.now()->format('m');
        $beforeKompetensi = 'tte/before/blk/'.$folder.'/uji_kompetensi_tte_'.$peserta->id.'.pdf';
        $beforeSertifikat = 'tte/before/blk/'.$folder.'/sertifikat_tte_'.$peserta->id.'.pdf';
        Storage::disk('local')->assertExists($beforeKompetensi);
        $this->assertSame($beforeKompetensi, $tteKompetensi->path_file_before);
        $this->assertStringStartsWith('%PDF', Storage::disk('local')->get($tteKompetensi->path_file_before));

        $this->actingAs($kepala)
            ->post(route('tte.tandatangani'), ['tte_ids' => [$tteKompetensi->id], 'passphrase' => 'rahasia-tte'])
            ->assertOk()
            ->assertJsonPath('berhasil', 1);

        $tteKompetensi->refresh();
        Storage::disk('local')->assertExists($tteKompetensi->path_file_after);
        $this->assertSame('tte/after/blk/'.$folder.'/uji_kompetensi_tte_'.$peserta->id.'.pdf', $tteKompetensi->path_file_after);
        $this->assertStringStartsWith('%PDF', (string) Storage::disk('local')->get($tteKompetensi->path_file_after));
        Storage::disk('local')->assertExists($beforeSertifikat);
        $this->assertDatabaseHas('etam_tte_log', [
            'etam_tte_id' => $tteKompetensi->id,
            'status' => EtamTteLog::STATUS_BERHASIL,
        ]);
        $this->assertDatabaseHas('etam_tte', [
            'nama_modul' => 'blk',
            'id_refrensi' => $peserta->id,
            'kode_dokumen' => EtamBlkPelatihanPeserta::TTE_DOK_SERTIFIKAT,
            'id_struktur' => EtamStruktur::KODE_DINAS,
            'status' => EtamTte::STATUS_MENUNGGU,
        ]);
        $this->assertDatabaseHas('etam_tte', [
            'nama_modul' => 'blk',
            'id_refrensi' => $peserta->id,
            'kode_dokumen' => EtamBlkPelatihanPeserta::TTE_DOK_SERTIFIKAT,
            'path_file_before' => $beforeSertifikat,
        ]);

        $this->actingAs($pencariUser)
            ->get(route('historypelatihan.pencari.sertifikat', [$peserta->id, 'sertifikat']))
            ->assertForbidden();

        $options = collect($this->actingAs($pencariUser)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('historypelatihan.pencari.index'))
            ->json('data'))->pluck('options')->implode(' ');
        $this->assertStringNotContainsString('>Unduh</a>', $options);

        $tteSertifikat = EtamTte::query()
            ->where('id_refrensi', $peserta->id)
            ->where('kode_dokumen', EtamBlkPelatihanPeserta::TTE_DOK_SERTIFIKAT)
            ->where('status', EtamTte::STATUS_MENUNGGU)
            ->first();

        $this->actingAs($kadis)
            ->post(route('tte.tandatangani'), ['tte_ids' => [$tteSertifikat->id], 'passphrase' => 'rahasia-tte'])
            ->assertOk()
            ->assertJsonPath('berhasil', 1);

        $tteSertifikat->refresh();
        Storage::disk('local')->assertExists($tteSertifikat->path_file_after);
        $this->assertSame('tte/after/blk/'.$folder.'/sertifikat_tte_'.$peserta->id.'.pdf', $tteSertifikat->path_file_after);
        $this->assertStringStartsWith('%PDF', (string) Storage::disk('local')->get($tteSertifikat->path_file_after));
        $this->assertDatabaseHas('etam_blk_pelatihan_peserta', [
            'id' => $peserta->id,
            'status_ttd' => EtamBlkPelatihanPeserta::TTD_TTD_DINAS,
        ]);

        $options = collect($this->actingAs($pencariUser)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('historypelatihan.pencari.index'))
            ->json('data'))->pluck('options')->implode(' ');
        $this->assertStringContainsString('>Unduh</a>', $options);
        $this->assertStringContainsString('data-unduh-tte=', $options);
        $this->assertStringContainsString('sertifikat_tte_'.$peserta->id.'.pdf', $options);
        $this->assertStringContainsString('uji_kompetensi_tte_'.$peserta->id.'.pdf', $options);

        $this->actingAs($pencariUser)
            ->get(route('blk.pelatihan.daftar', $peserta->blk_pelatihan_id))
            ->assertOk()
            ->assertSee('>Unduh</a>', false)
            ->assertSee(route('historypelatihan.pencari.sertifikat', [$peserta->id, 'sertifikat']), false);

        $signedSertifikat = (string) Storage::disk('local')->get($tteSertifikat->path_file_after);
        $signedKompetensi = (string) Storage::disk('local')->get($tteKompetensi->path_file_after);

        $unduhSertifikat = $this->actingAs($pencariUser)
            ->get(route('historypelatihan.pencari.sertifikat', [$peserta->id, 'sertifikat']));
        $unduhSertifikat->assertOk();
        $unduhSertifikat->assertDownload('sertifikat_tte_'.$peserta->id.'.pdf');
        $this->assertSame($signedSertifikat, $unduhSertifikat->streamedContent());

        $unduhKompetensi = $this->actingAs($pencariUser)
            ->get(route('historypelatihan.pencari.sertifikat', [$peserta->id, 'kompetensi']));
        $unduhKompetensi->assertOk();
        $unduhKompetensi->assertDownload('uji_kompetensi_tte_'.$peserta->id.'.pdf');
        $this->assertSame($signedKompetensi, $unduhKompetensi->streamedContent());

        $admin = $this->makeUser('admin-balai', ['kode_struktur' => '34', 'lokasi_kerja' => '64']);
        $adminRows = collect($this->actingAs($admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('blk.pelatihan.peserta', $peserta->blk_pelatihan_id))
            ->json('data'));
        $adminOptions = $adminRows->pluck('options')->implode(' ');
        $adminTtd = $adminRows->pluck('status_ttd_label')->implode(' ');
        $this->assertStringNotContainsString('>Unduh</a>', $adminOptions);
        $this->assertStringContainsString('>Unduh</a>', $adminTtd);
        $this->assertStringContainsString('data-unduh-tte=', $adminTtd);
        $this->assertStringContainsString('sertifikat_tte_'.$peserta->id.'.pdf', $adminTtd);
        $this->assertStringContainsString('uji_kompetensi_tte_'.$peserta->id.'.pdf', $adminTtd);

        $this->actingAs($admin)
            ->get(route('blk.pelatihan.peserta.show', [$peserta->blk_pelatihan_id, $peserta->id]))
            ->assertOk()
            ->assertSee('>Unduh</a>', false)
            ->assertSee(route('blk.pelatihan.peserta.unduh', [$peserta->blk_pelatihan_id, $peserta->id, 'sertifikat']), false);

        $unduhAdminSertifikat = $this->actingAs($admin)
            ->get(route('blk.pelatihan.peserta.unduh', [$peserta->blk_pelatihan_id, $peserta->id, 'sertifikat']));
        $unduhAdminSertifikat->assertOk();
        $unduhAdminSertifikat->assertDownload('sertifikat_tte_'.$peserta->id.'.pdf');
        $this->assertSame($signedSertifikat, $unduhAdminSertifikat->streamedContent());

        $unduhAdminKompetensi = $this->actingAs($admin)
            ->get(route('blk.pelatihan.peserta.unduh', [$peserta->blk_pelatihan_id, $peserta->id, 'kompetensi']));
        $unduhAdminKompetensi->assertOk();
        $unduhAdminKompetensi->assertDownload('uji_kompetensi_tte_'.$peserta->id.'.pdf');
        $this->assertSame($signedKompetensi, $unduhAdminKompetensi->streamedContent());
    }

    public function test_modul_tak_terdaftar_tidak_merusak_tabel_sumber(): void
    {
        $peserta = $this->buatPesertaBlk('34', 'Sumber Aman', EtamBlkPelatihanPeserta::TTD_DIAJUKAN_UPTD);
        $statusAwal = (int) $peserta->status_ttd;

        $tte = app(TteQueue::class)->ajukan([
            'nama_modul' => 'modul_tidak_ada',
            'nama_table' => $peserta->getTable(),
            'id_refrensi' => $peserta->id,
            'kolom_status_refrensi' => 'status_ttd',
            'id_struktur' => '34',
            'judul' => 'Dokumen modul asing',
        ]);
        $kepala = $this->makeUser('kepala-balai', ['kode_struktur' => '34', 'lokasi_kerja' => '64']);

        $this->actingAs($kepala)
            ->post(route('tte.tandatangani'), ['tte_ids' => [$tte->id], 'passphrase' => 'rahasia-tte'])
            ->assertOk()
            ->assertJsonPath('gagal', 1);

        $this->assertDatabaseHas('etam_tte', [
            'id' => $tte->id,
            'status' => EtamTte::STATUS_GAGAL,
        ]);
        $this->assertDatabaseHas('etam_blk_pelatihan_peserta', [
            'id' => $peserta->id,
            'status_ttd' => $statusAwal,
        ]);
    }

    public function test_super_admin_melihat_menu_dan_semua_antrean(): void
    {
        $peserta = $this->buatPesertaBlk('34', 'Terlihat Super Admin');
        app(TteQueue::class)->ajukanBlkUptd($peserta);
        $admin = $this->makeUser('super-admin');

        $this->actingAs($admin)
            ->get(route('tte.menunggu'))
            ->assertOk()
            ->assertSee('TTE')
            ->assertSee('Filter modul')
            ->assertSee('blk');

        $judul = collect($this->actingAs($admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('tte.menunggu'))
            ->json('data'))->pluck('judul');

        $this->assertTrue($judul->contains(fn ($item) => str_contains((string) $item, 'Terlihat Super Admin')));
    }

    public function test_admin_provinsi_melihat_menu_tte_tapi_hanya_antrean_untuk_dirinya(): void
    {
        $peserta = $this->buatPesertaBlk('34', 'Bukan Untuk Admin Provinsi');
        app(TteQueue::class)->ajukanBlkUptd($peserta);
        $admin = $this->makeUser('admin-provinsi', ['kode_struktur' => '21']);
        $khusus = $this->makeUser('admin-provinsi', ['kode_struktur' => '21']);
        app(TteQueue::class)->ajukan([
            'nama_modul' => 'suket_k3',
            'nama_table' => 'etam_pjk3_suket',
            'id_refrensi' => 91001,
            'kolom_status_refrensi' => 'status',
            'id_struktur' => '21',
            'user_id_tujuan' => $khusus->id,
            'kode_dokumen' => 'lhpp',
            'judul' => 'LHPP khusus admin provinsi',
        ]);

        $this->actingAs($admin)
            ->get(route('tte.menunggu'))
            ->assertOk()
            ->assertSee('TTE')
            ->assertSee(route('tte.menunggu'), false);

        $judulAdmin = collect($this->actingAs($admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('tte.menunggu'))
            ->json('data'))->pluck('judul');
        $this->assertFalse($judulAdmin->contains(fn ($item) => str_contains((string) $item, 'Bukan Untuk Admin Provinsi')));
        $this->assertFalse($judulAdmin->contains(fn ($item) => str_contains((string) $item, 'LHPP khusus admin provinsi')));

        $judulKhusus = collect($this->actingAs($khusus)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('tte.menunggu'))
            ->json('data'))->pluck('judul');
        $this->assertTrue($judulKhusus->contains(fn ($item) => str_contains((string) $item, 'LHPP khusus admin provinsi')));
        $this->assertFalse($judulKhusus->contains(fn ($item) => str_contains((string) $item, 'Bukan Untuk Admin Provinsi')));
    }

    public function test_pengawas_hanya_melihat_tte_yang_ditujukan_kepadanya(): void
    {
        $pengawas = $this->makeUser('petugas-bidang', [
            'kode_struktur' => '21',
            'nik' => fake()->unique()->numerify('################'),
        ]);
        $pengawasLain = $this->makeUser('petugas-bidang', [
            'kode_struktur' => '21',
            'nik' => fake()->unique()->numerify('################'),
        ]);
        app(TteQueue::class)->ajukan([
            'nama_modul' => 'suket_k3',
            'nama_table' => 'etam_pjk3_suket',
            'id_refrensi' => 91002,
            'kolom_status_refrensi' => 'status',
            'id_struktur' => '21',
            'user_id_tujuan' => $pengawas->id,
            'kode_dokumen' => 'lhpp',
            'judul' => 'LHPP milik pengawas A',
        ]);

        $this->actingAs($pengawas)
            ->get(route('tte.menunggu'))
            ->assertOk()
            ->assertSee('TTE');

        $judul = collect($this->actingAs($pengawas)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('tte.menunggu'))
            ->json('data'))->pluck('judul');
        $this->assertTrue($judul->contains(fn ($item) => str_contains((string) $item, 'LHPP milik pengawas A')));

        $judulLain = collect($this->actingAs($pengawasLain)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('tte.menunggu'))
            ->json('data'))->pluck('judul');
        $this->assertFalse($judulLain->contains(fn ($item) => str_contains((string) $item, 'LHPP milik pengawas A')));
    }

    public function test_filter_modul_dari_distinct_etam_tte(): void
    {
        $peserta = $this->buatPesertaBlk('34', 'Dokumen BLK Filter');
        app(TteQueue::class)->ajukanBlkUptd($peserta);
        app(TteQueue::class)->ajukan([
            'nama_modul' => 'hi_pp',
            'nama_table' => 'etam_hi_pp_ajuan',
            'id_refrensi' => 999001,
            'kolom_status_refrensi' => 'status',
            'id_struktur' => null,
            'judul' => 'SK PP Filter',
        ]);
        $admin = $this->makeUser('super-admin');

        $this->actingAs($admin)
            ->get(route('tte.menunggu'))
            ->assertOk()
            ->assertSee('blk')
            ->assertSee('hi_pp');

        $filtered = collect($this->actingAs($admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('tte.menunggu', ['filter_modul' => 'blk']))
            ->json('data'));

        $this->assertTrue($filtered->pluck('judul')->contains(fn ($item) => str_contains((string) $item, 'Dokumen BLK Filter')));
        $this->assertFalse($filtered->pluck('judul')->contains(fn ($item) => str_contains((string) $item, 'SK PP Filter')));
        $this->assertTrue($filtered->every(fn ($row) => ($row['modul'] ?? '') === 'blk'));
    }

    public function test_antrean_menunggu_dan_sudah_urut_id_desc(): void
    {
        $admin = $this->makeUser('super-admin');

        $lama = EtamTte::create([
            'nama_modul' => 'hi_pp',
            'nama_table' => 'etam_hi_pp_ajuan',
            'id_refrensi' => 910001,
            'kolom_status_refrensi' => 'status',
            'judul' => 'TTE Lama Order',
            'token_verifikasi' => str_repeat('d', 40),
            'status' => EtamTte::STATUS_MENUNGGU,
        ]);
        $baru = EtamTte::create([
            'nama_modul' => 'hi_pp',
            'nama_table' => 'etam_hi_pp_ajuan',
            'id_refrensi' => 910002,
            'kolom_status_refrensi' => 'status',
            'judul' => 'TTE Baru Order',
            'token_verifikasi' => str_repeat('e', 40),
            'status' => EtamTte::STATUS_MENUNGGU,
        ]);

        $menunggu = collect($this->actingAs($admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('tte.menunggu'))
            ->json('data'));

        $posisiBaru = $menunggu->search(fn ($row) => (int) ($row['id'] ?? 0) === (int) $baru->id);
        $posisiLama = $menunggu->search(fn ($row) => (int) ($row['id'] ?? 0) === (int) $lama->id);
        $this->assertNotFalse($posisiBaru);
        $this->assertNotFalse($posisiLama);
        $this->assertLessThan($posisiLama, $posisiBaru);

        $lama->update(['status' => EtamTte::STATUS_BERHASIL]);
        $baru->update(['status' => EtamTte::STATUS_BERHASIL]);

        $sudah = collect($this->actingAs($admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('tte.sudah'))
            ->json('data'));

        $posisiBaruSudah = $sudah->search(fn ($row) => (int) ($row['id'] ?? 0) === (int) $baru->id);
        $posisiLamaSudah = $sudah->search(fn ($row) => (int) ($row['id'] ?? 0) === (int) $lama->id);
        $this->assertNotFalse($posisiBaruSudah);
        $this->assertNotFalse($posisiLamaSudah);
        $this->assertLessThan($posisiLamaSudah, $posisiBaruSudah);
    }

    public function test_penyedia_mengunduh_sk_dari_dokumen_tte_sukses(): void
    {
        $penyedia = $this->makeUser('penyedia-kerja');
        $ajuan = EtamHiPpAjuan::create([
            'jenis_ajuan' => 1,
            'perusahaan_id' => $penyedia->id,
            'created_by' => $penyedia->id,
        ]);
        $path = 'tte/after/hi-pp-'.$ajuan->id.'.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 HI PP SIGNED');
        $token = str_repeat('a', 40);
        EtamTte::create([
            'nama_modul' => 'hi_pp',
            'nama_table' => 'etam_hi_pp_ajuan',
            'id_refrensi' => $ajuan->id,
            'kolom_status_refrensi' => 'status_ttd',
            'kode_dokumen' => 'suket_hi_pp',
            'path_file_after' => $path,
            'token_verifikasi' => $token,
            'status' => EtamTte::STATUS_BERHASIL,
        ]);

        $listing = $this->actingAs($penyedia)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('hi.pp.penyedia.index'))
            ->assertOk();
        $this->assertStringContainsString(
            route('tte.berkas', ['token' => $token, 'unduh' => 1]),
            $listing->json('data.0.options')
        );

        $this->get(route('tte.berkas', ['token' => $token, 'unduh' => 1]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_kelola_admin_nik_tidak_wajib(): void
    {
        $admin = $this->makeUser('super-admin');
        $role = Role::where('name', 'eksekutif-provinsi')->first();

        $this->actingAs($admin)
            ->postJson(route('admin.add'), [
                'name' => 'Kadis Tanpa NIK',
                'email' => 'kadis-nonik@example.test',
                'whatsapp' => '08'.fake()->unique()->numerify('##########'),
                'role_id' => $role->id,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('users', [
            'email' => 'kadis-nonik@example.test',
            'nik' => null,
        ]);
    }

    public function test_kelola_admin_bisa_simpan_nik(): void
    {
        $admin = $this->makeUser('super-admin');
        $role = Role::where('name', 'kepala-balai')->first();

        $this->actingAs($admin)
            ->postJson(route('admin.add'), [
                'name' => 'Kepala Balai NIK',
                'email' => 'kepala-nik@example.test',
                'whatsapp' => '08'.fake()->unique()->numerify('##########'),
                'nik' => '6401010101010007',
                'role_id' => $role->id,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('users', [
            'email' => 'kepala-nik@example.test',
            'nik' => '6401010101010007',
        ]);
    }

    public function test_kelola_admin_bisa_simpan_jabatan_saat_create(): void
    {
        $admin = $this->makeUser('super-admin');
        $role = Role::where('name', 'admin-provinsi')->first()
            ?? Role::firstOrCreate(['name' => 'admin-provinsi', 'guard_name' => 'web']);

        $email = 'admin-jabatan-'.uniqid().'@example.test';

        $this->actingAs($admin)
            ->postJson(route('admin.add'), [
                'name' => 'Admin Dengan Jabatan',
                'email' => $email,
                'whatsapp' => '08'.fake()->unique()->numerify('##########'),
                'role_id' => $role->id,
                'jabatan' => 'Kepala Seksi Pelatihan',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $user = User::where('email', $email)->first();
        $this->assertNotNull($user);
        $this->assertDatabaseHas('user_admins', [
            'user_id' => $user->id,
            'jabatan' => 'Kepala Seksi Pelatihan',
        ]);
    }

    public function test_tte_ditolak_jika_nik_penandatangan_kosong(): void
    {
        $peserta = $this->buatPesertaBlk('34', 'Tanpa NIK');
        $tte = app(TteQueue::class)->ajukanBlkUptd($peserta);
        $kepala = $this->makeUser('kepala-balai', [
            'kode_struktur' => '34',
            'lokasi_kerja' => '64',
            'nik' => null,
        ]);

        $this->actingAs($kepala)
            ->post(route('tte.tandatangani'), ['tte_ids' => [$tte->id], 'passphrase' => 'rahasia-tte'])
            ->assertStatus(422)
            ->assertJsonPath('kode', DsClient::NIK_KOSONG);

        $this->assertDatabaseHas('etam_tte', [
            'id' => $tte->id,
            'status' => EtamTte::STATUS_MENUNGGU,
        ]);
        $this->assertDatabaseMissing('etam_tte_log', [
            'etam_tte_id' => $tte->id,
        ]);
    }

    public function test_passphrase_salah_tidak_mengubah_status_dan_wajib_ada_log(): void
    {
        $peserta = $this->buatPesertaBlk('34', 'Passphrase Salah');
        $tte = app(TteQueue::class)->ajukanBlkUptd($peserta);
        $kepala = $this->makeUser('kepala-balai', ['kode_struktur' => '34', 'lokasi_kerja' => '64']);

        $this->actingAs($kepala)
            ->post(route('tte.tandatangani'), ['tte_ids' => [$tte->id], 'passphrase' => 'bukan-rahasia'])
            ->assertStatus(422)
            ->assertJsonPath('kode', DsClient::PASSPHRASE_SALAH);

        $this->assertDatabaseHas('etam_tte', [
            'id' => $tte->id,
            'status' => EtamTte::STATUS_MENUNGGU,
        ]);
        $this->assertDatabaseHas('etam_tte_log', [
            'etam_tte_id' => $tte->id,
            'kode' => DsClient::PASSPHRASE_SALAH,
            'status' => EtamTteLog::STATUS_GAGAL,
        ]);
    }

    public function test_koneksi_ds_putus_memberi_notif_dan_log(): void
    {
        config(['tte.ds.simulate_disconnect' => true]);
        $peserta = $this->buatPesertaBlk('34', 'Koneksi Putus');
        $tte = app(TteQueue::class)->ajukanBlkUptd($peserta);
        $kepala = $this->makeUser('kepala-balai', ['kode_struktur' => '34', 'lokasi_kerja' => '64']);

        $this->actingAs($kepala)
            ->post(route('tte.tandatangani'), ['tte_ids' => [$tte->id], 'passphrase' => 'rahasia-tte'])
            ->assertStatus(422)
            ->assertJsonPath('kode', DsClient::KONEKSI_PUTUS)
            ->assertJsonFragment(['message' => 'Koneksi ke server DS terputus. Proses TTE dihentikan.']);

        $this->assertDatabaseHas('etam_tte', [
            'id' => $tte->id,
            'status' => EtamTte::STATUS_MENUNGGU,
        ]);
        $this->assertDatabaseHas('etam_tte_log', [
            'etam_tte_id' => $tte->id,
            'kode' => DsClient::KONEKSI_PUTUS,
            'status' => EtamTteLog::STATUS_GAGAL,
        ]);
    }

    public function test_halaman_tte_memuat_passphrase_tanpa_cache_dan_log_menu(): void
    {
        $admin = $this->makeUser('super-admin');

        $this->actingAs($admin)
            ->get(route('tte.menunggu'))
            ->assertOk()
            ->assertSee('id="tte_passphrase"', false)
            ->assertSee('type="password"', false)
            ->assertSee('autocomplete="new-password"', false)
            ->assertSee('data-lpignore="true"', false)
            ->assertSee('readonly', false)
            ->assertSee('Log TTE');
    }

    public function test_halaman_log_tte_dapat_dibuka(): void
    {
        $admin = $this->makeUser('super-admin');

        $this->actingAs($admin)
            ->get(route('tte.log'))
            ->assertOk()
            ->assertSee('Log TTE');
    }

    public function test_qr_verifikasi_mengarah_ke_berkas_asli(): void
    {
        $peserta = $this->buatPesertaBlk('34', 'QR Berkas');
        $tte = app(TteQueue::class)->ajukanBlkUptd($peserta);
        $tte->refresh();

        $this->assertNotEmpty($tte->token_verifikasi);
        $url = url('verifikasi/tte/blk/'.$tte->token_verifikasi);
        $this->assertSame($url, app(TteVerifikasi::class)->urlUntuk($tte));

        $this->get(route('tte.berkas', $tte->token_verifikasi))
            ->assertRedirect(route('tte.verifikasi', [
                'modul' => 'blk',
                'kode' => $tte->token_verifikasi,
            ]));

        $this->get($url)
            ->assertOk()
            ->assertSee('Verifikasi TTE')
            ->assertSee('QR Berkas')
            ->assertSee('Berkas asli belum tersedia')
            ->assertSee('Menunggu tanda tangan elektronik')
            ->assertDontSee('Lihat File');

        $pelatihan = $peserta->pelatihan()->with(['blk', 'kompetensiInti', 'kompetensiPenunjang'])->first();
        $qr = app(TteVerifikasi::class)->untukDokumen('blk', $peserta->id, EtamBlkPelatihanPeserta::TTE_DOK_KOMPETENSI);
        $html = view('backend.blk.pelatihan.sertifikat', [
            'pelatihan' => $pelatihan,
            'peserta' => $peserta,
            'sertifikat' => app(BlkSertifikatKelulusanService::class)->build($pelatihan, $peserta),
            'halaman' => 'kompetensi',
            'modeUnduh' => true,
            'untukDs' => true,
            'tampilanAdmin' => false,
            'urlVerifikasi' => $qr['url'],
            'qrVerifikasi' => $qr['qr'],
        ])->render();
        $this->assertStringContainsString('verifikasi/tte/blk/'.$tte->token_verifikasi, $html);
        $this->assertStringContainsString('QR verifikasi TTE', $html);
        $this->assertStringContainsString('ttd-qr', $html);
        $this->assertNotEmpty($qr['qr']);
        $this->assertStringStartsWith('data:image/png;base64,', (string) $qr['qr']);
        $png = base64_decode(substr((string) $qr['qr'], strlen('data:image/png;base64,')), true);
        $this->assertIsString($png);
        $this->assertStringStartsWith("\x89PNG", $png);
    }

    public function test_halaman_verifikasi_menampilkan_berkas_asli(): void
    {
        $peserta = $this->buatPesertaBlk('34', 'QR Asli');
        $tte = app(TteQueue::class)->ajukanBlkUptd($peserta);
        $path = 'tte/after/blk/2026/11/uji_kompetensi_tte_'.$peserta->id.'.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 signed-kompetensi');
        $tte->update([
            'status' => EtamTte::STATUS_BERHASIL,
            'path_file_after' => $path,
        ]);

        $halaman = $this->get(route('tte.verifikasi', [
            'modul' => 'blk',
            'kode' => $tte->token_verifikasi,
        ]));
        $halaman->assertOk()
            ->assertSee('Telah ditandatangani secara elektronik')
            ->assertSee('Lihat File')
            ->assertSee('Unduh PDF')
            ->assertSee(route('tte.verifikasi.berkas', [
                'modul' => 'blk',
                'kode' => $tte->token_verifikasi,
            ]), false)
            ->assertDontSee('Berkas asli belum tersedia');

        $this->get(route('tte.verifikasi.berkas', [
            'modul' => 'blk',
            'kode' => $tte->token_verifikasi,
        ]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'inline; filename="uji_kompetensi_tte_'.$peserta->id.'.pdf"');

        $this->get(route('tte.verifikasi.berkas', [
            'modul' => 'blk',
            'kode' => $tte->token_verifikasi,
            'unduh' => 1,
        ]))
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename="uji_kompetensi_tte_'.$peserta->id.'.pdf"');
        $this->assertSame('%PDF-1.4 signed-kompetensi', $this->get(route('tte.verifikasi.berkas', [
            'modul' => 'blk',
            'kode' => $tte->token_verifikasi,
            'unduh' => 1,
        ]))->getContent());
    }

    public function test_verifikasi_modul_salah_tidak_ketemu(): void
    {
        $peserta = $this->buatPesertaBlk('34', 'QR Salah Modul');
        $tte = app(TteQueue::class)->ajukanBlkUptd($peserta);

        $this->get(route('tte.verifikasi', [
            'modul' => 'suket_k3',
            'kode' => $tte->token_verifikasi,
        ]))
            ->assertNotFound()
            ->assertSee('Kode verifikasi tidak ditemukan');
    }

    public function test_tombol_detail_mengarah_ke_sumber_modul(): void
    {
        $peserta = $this->buatPesertaBlk('34', 'Detail dari Menu TTE');
        $tteBlk = app(TteQueue::class)->ajukanBlkUptd($peserta);
        $urlBlk = route('blk.pelatihan.peserta.show', [$peserta->blk_pelatihan_id, $peserta->id]);

        $this->assertSame($urlBlk, app(TteService::class)->urlDetailUntuk($tteBlk));

        $kepala = $this->makeUser('kepala-balai', ['kode_struktur' => '34', 'lokasi_kerja' => '64']);
        $options = collect($this->actingAs($kepala)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('tte.menunggu'))
            ->assertOk()
            ->json('data'))
            ->firstWhere('id', $tteBlk->id)['options'] ?? '';

        $this->assertStringContainsString('>Detail</a>', $options);
        $this->assertStringContainsString($urlBlk, $options);
        $this->assertStringContainsString('btn-ttd-satu', $options);

        $pathPreview = 'tte/before/preview-test-'.$tteBlk->id.'.pdf';
        Storage::disk('local')->put($pathPreview, "%PDF-1.4\npreview\n%%EOF\n");
        $tteBlk->update(['path_file_before' => $pathPreview]);

        $optionsDenganPreview = collect($this->actingAs($kepala)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('tte.menunggu'))
            ->assertOk()
            ->json('data'))
            ->firstWhere('id', $tteBlk->id)['options'] ?? '';
        $this->assertStringContainsString('>Preview</a>', $optionsDenganPreview);
        $this->assertStringContainsString(route('tte.preview', $tteBlk->id), $optionsDenganPreview);

        $preview = $this->actingAs($kepala)
            ->get(route('tte.preview', $tteBlk->id))
            ->assertOk();
        $preview->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $preview->getContent());

        $tteBlk->update(['status' => EtamTte::STATUS_BERHASIL]);
        $this->actingAs($kepala)
            ->get(route('tte.preview', $tteBlk->id))
            ->assertNotFound();

        $penyedia = $this->makeUser('penyedia-kerja');
        $ajuan = EtamHiPpAjuan::create([
            'jenis_ajuan' => 1,
            'perusahaan_id' => $penyedia->id,
            'created_by' => $penyedia->id,
        ]);
        $tteHi = EtamTte::create([
            'nama_modul' => 'hi_pp',
            'nama_table' => 'etam_hi_pp_ajuan',
            'id_refrensi' => $ajuan->id,
            'kolom_status_refrensi' => 'status_ttd',
            'status' => EtamTte::STATUS_MENUNGGU,
        ]);
        $this->assertSame(
            route('hi.pp.admbidang.detail', $ajuan->id),
            app(TteService::class)->urlDetailUntuk($tteHi)
        );

        $kategori = EtamPengawasanK3Kategori::query()->first()
            ?? EtamPengawasanK3Kategori::create([
                'nama' => 'Listrik',
                'kode' => 'LIS',
            ]);
        $suket = EtamPjk3Suket::create([
            'pjk3_penyedia_id' => $penyedia->id,
            'perusahaan_id' => $penyedia->id,
            'kategori_id' => $kategori->id,
            'status' => 0,
            'created_by' => $penyedia->id,
        ]);
        $tteSuket = EtamTte::create([
            'nama_modul' => 'suket_k3',
            'nama_table' => 'etam_pjk3_suket',
            'id_refrensi' => $suket->id,
            'kolom_status_refrensi' => 'status',
            'status' => EtamTte::STATUS_MENUNGGU,
        ]);
        $this->assertSame(
            route('pengawasan.suket.admin.show', $suket->id),
            app(TteService::class)->urlDetailUntuk($tteSuket)
        );
    }

    private function buatPesertaBlk(string $kodeStruktur, string $nama, int $statusTtd = EtamBlkPelatihanPeserta::TTD_DIAJUKAN_UPTD): EtamBlkPelatihanPeserta
    {
        $blk = EtamBlk::create([
            'nama_lembaga' => 'BLK TTE '.$kodeStruktur,
            'tipe_lembaga' => 1,
            'provinsi_id' => 64,
            'kode_struktur' => $kodeStruktur,
        ]);
        $pelatihan = EtamBlkPelatihan::create([
            'pelatihan_untuk' => EtamBlkPelatihan::UNTUK_PENCARI,
            'blk_id' => $blk->id,
            'nama_pelatihan' => 'Pelatihan TTE',
            'sumber_pembiayaan' => 0,
            'tanggal_pendaftaran' => now()->subDay()->toDateString(),
            'tanggal_pendaftaran_selesai' => now()->addDays(7)->toDateString(),
            'tanggal_pelaksanaan' => now()->addDays(10)->toDateString(),
            'tanggal_pelaksanaan_selesai' => now()->addDays(20)->toDateString(),
            'tipe_pelatihan' => 0,
            'status' => EtamBlkPelatihan::STATUS_AKTIF,
            'slug' => 'pelatihan-tte-'.uniqid(),
        ]);

        $user = $this->makeUser('pencari-kerja');
        $pencari = UserPencari::create([
            'user_id' => $user->id,
            'ktp' => '64'.fake()->unique()->numerify('##############'),
            'name' => $nama,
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

        return EtamBlkPelatihanPeserta::create([
            'blk_pelatihan_id' => $pelatihan->id,
            'pencari_id' => $pencari->id,
            'status_pendaftaran' => EtamBlkPelatihanPeserta::STATUS_LULUS,
            'status_ttd' => $statusTtd,
            'name' => $nama,
            'ktp' => $pencari->ktp,
            'created_by' => $user->id,
        ]);
    }

    private function makeUser(string $role, array $overrides = []): User
    {
        $defaults = [
            'whatsapp' => '08'.fake()->unique()->numerify('##########'),
            'is_finished' => 1,
        ];
        if (in_array($role, ['kepala-balai', 'eksekutif-provinsi', 'super-admin'], true)
            && ! array_key_exists('nik', $overrides)) {
            $defaults['nik'] = fake()->unique()->numerify('################');
        }
        if ($role === 'eksekutif-provinsi' && ! array_key_exists('kode_struktur', $overrides)) {
            $defaults['kode_struktur'] = EtamStruktur::KODE_DINAS;
            $defaults['lokasi_kerja'] = $overrides['lokasi_kerja'] ?? '64';
        }

        $user = User::factory()->create(array_merge($defaults, $overrides));
        $user->assignRole($role);

        return $user;
    }
}
