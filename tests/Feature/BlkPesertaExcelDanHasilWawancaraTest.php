<?php

namespace Tests\Feature;

use App\Models\BLK\EtamBlk;
use App\Models\BLK\EtamBlkForm;
use App\Models\BLK\EtamBlkFormPertanyaan;
use App\Models\BLK\EtamBlkPelatihan;
use App\Models\BLK\EtamBlkPelatihanJawaban;
use App\Models\BLK\EtamBlkPelatihanPeserta;
use App\Models\EtamTte;
use App\Models\User;
use App\Models\UserPencari;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use ZipArchive;

class BlkPesertaExcelDanHasilWawancaraTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super-admin', 'admin-balai', 'pencari-kerja'] as $name) {
            Role::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }
    }

    public function test_download_excel_menghormati_filter_status(): void
    {
        [$admin, $pelatihan, $lulus, $menunggu] = $this->siapkanPesertaDenganStatus();

        $semua = $this->actingAs($admin)
            ->get(route('blk.pelatihan.peserta.export', $pelatihan->id))
            ->assertOk();
        $semua->assertHeader('content-type', 'application/vnd.ms-excel; charset=UTF-8');
        $isiSemua = $semua->streamedContent();
        $this->assertStringContainsString($lulus->name, $isiSemua);
        $this->assertStringContainsString($menunggu->name, $isiSemua);
        $this->assertStringContainsString('Hasil CBT', $isiSemua);
        $this->assertStringContainsString('Hasil Wawancara', $isiSemua);

        $filterLulus = $this->actingAs($admin)
            ->get(route('blk.pelatihan.peserta.export', [
                'id' => $pelatihan->id,
                'filter_status' => EtamBlkPelatihanPeserta::STATUS_LULUS,
            ]))
            ->assertOk();
        $isiLulus = $filterLulus->streamedContent();
        $this->assertStringContainsString($lulus->name, $isiLulus);
        $this->assertStringNotContainsString($menunggu->name, $isiLulus);
    }

    public function test_download_zip_berisi_excel_sertifikat_dan_kompetensi(): void
    {
        [$admin, $pelatihan, $lulus, $menunggu] = $this->siapkanPesertaDenganStatus();

        Storage::fake('local');
        $pathSk = 'tte/after/blk/'.$lulus->id.'/sertifikat_tte_'.$lulus->id.'.pdf';
        $pathKompetensi = 'tte/after/blk/'.$lulus->id.'/uji_kompetensi_tte_'.$lulus->id.'.pdf';
        Storage::disk('local')->put($pathSk, '%PDF-1.4 SERTIFIKAT');
        Storage::disk('local')->put($pathKompetensi, '%PDF-1.4 KOMPETENSI');

        EtamTte::create([
            'nama_modul' => 'blk',
            'nama_table' => 'etam_blk_pelatihan_peserta',
            'id_refrensi' => $lulus->id,
            'kolom_status_refrensi' => 'status_ttd',
            'kode_dokumen' => EtamBlkPelatihanPeserta::TTE_DOK_SERTIFIKAT,
            'path_file_after' => $pathSk,
            'token_verifikasi' => str_repeat('b', 40),
            'status' => EtamTte::STATUS_BERHASIL,
        ]);
        EtamTte::create([
            'nama_modul' => 'blk',
            'nama_table' => 'etam_blk_pelatihan_peserta',
            'id_refrensi' => $lulus->id,
            'kolom_status_refrensi' => 'status_ttd',
            'kode_dokumen' => EtamBlkPelatihanPeserta::TTE_DOK_KOMPETENSI,
            'path_file_after' => $pathKompetensi,
            'token_verifikasi' => str_repeat('c', 40),
            'status' => EtamTte::STATUS_BERHASIL,
        ]);

        $this->actingAs($admin)
            ->get(route('blk.pelatihan.peserta', $pelatihan->id))
            ->assertOk()
            ->assertSee('Download Excel + File (ZIP)');

        $response = $this->actingAs($admin)
            ->get(route('blk.pelatihan.peserta.export-zip', [
                'id' => $pelatihan->id,
                'filter_status' => EtamBlkPelatihanPeserta::STATUS_LULUS,
            ]))
            ->assertOk()
            ->assertDownload();

        $zipPath = $response->baseResponse->getFile()->getPathname();
        $this->assertFileExists($zipPath);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($zipPath) === true);
        $this->assertNotFalse($zip->locateName('data-peserta.xls'));

        $excel = $zip->getFromName('data-peserta.xls');
        $this->assertIsString($excel);
        $this->assertStringContainsString($lulus->name, $excel);
        $this->assertStringNotContainsString($menunggu->name, $excel);

        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }
        $this->assertTrue(collect($names)->contains(fn ($n) => str_contains((string) $n, 'sertifikat_')));
        $this->assertTrue(collect($names)->contains(fn ($n) => str_contains((string) $n, 'kompetensi_')));

        $zip->close();
    }

    public function test_hasil_wawancara_tampil_di_tabel_dan_form(): void
    {
        [$admin, $pelatihan, $peserta] = $this->siapkanWawancara();

        $this->actingAs($admin)
            ->get(route('blk.pelatihan.peserta.wawancara', [$pelatihan->id, $peserta->id]))
            ->assertOk()
            ->assertSee('Hasil wawancara')
            ->assertSee('Diprioritaskan')
            ->assertSee('Tidak diprioritaskan')
            ->assertSee('Cadangan');

        $jawaban = EtamBlkPelatihanJawaban::where('jenis', 'wawancara')
            ->where('blk_peserta_id', $peserta->id)
            ->first();
        $this->assertNotNull($jawaban);

        $this->actingAs($admin)->post(
            route('blk.pelatihan.peserta.wawancara.store', [$pelatihan->id, $peserta->id]),
            [
                'submit' => 1,
                'jawaban' => [$jawaban->id => 'Jawaban uji'],
            ]
        )->assertSessionHasErrors('hasil_wawancara');

        $this->actingAs($admin)->post(
            route('blk.pelatihan.peserta.wawancara.store', [$pelatihan->id, $peserta->id]),
            [
                'submit' => 1,
                'hasil_wawancara' => EtamBlkPelatihanPeserta::HASIL_WAWANCARA_CADANGAN,
                'jawaban' => [$jawaban->id => 'Jawaban uji'],
            ]
        )->assertRedirect(route('blk.pelatihan.peserta.wawancara', [$pelatihan->id, $peserta->id]));

        $this->assertSame(
            EtamBlkPelatihanPeserta::HASIL_WAWANCARA_CADANGAN,
            $peserta->fresh()->hasil_wawancara
        );

        $listing = $this->actingAs($admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('blk.pelatihan.peserta', [
                'id' => $pelatihan->id,
                'filter_status' => '',
            ]))
            ->assertOk();

        $row = collect($listing->json('data'))->firstWhere('id', $peserta->id);
        $this->assertNotNull($row);
        $this->assertStringContainsString('Cadangan', $row['hasil_wawancara_label'] ?? '');
    }

    /**
     * @return array{0: User, 1: EtamBlkPelatihan, 2: EtamBlkPelatihanPeserta, 3: EtamBlkPelatihanPeserta}
     */
    private function siapkanPesertaDenganStatus(): array
    {
        $blk = EtamBlk::create([
            'nama_lembaga' => 'BLK Export',
            'tipe_lembaga' => 1,
            'provinsi_id' => 64,
            'kode_struktur' => '34',
        ]);
        $pelatihan = EtamBlkPelatihan::create([
            'pelatihan_untuk' => EtamBlkPelatihan::UNTUK_PENCARI,
            'blk_id' => $blk->id,
            'nama_pelatihan' => 'Pelatihan Export Excel',
            'sumber_pembiayaan' => 0,
            'tanggal_pendaftaran' => now()->subDay()->toDateString(),
            'tanggal_pendaftaran_selesai' => now()->addDays(7)->toDateString(),
            'tanggal_pelaksanaan' => now()->addDays(10)->toDateString(),
            'tanggal_pelaksanaan_selesai' => now()->addDays(20)->toDateString(),
            'tipe_pelatihan' => 0,
            'status' => EtamBlkPelatihan::STATUS_AKTIF,
            'slug' => 'pelatihan-export-'.uniqid(),
        ]);
        $admin = $this->makeUser('admin-balai', [
            'kode_struktur' => '34',
            'lokasi_kerja' => '64',
        ]);

        $lulus = EtamBlkPelatihanPeserta::create([
            'blk_pelatihan_id' => $pelatihan->id,
            'name' => 'Peserta Lulus Export',
            'ktp' => '6401010101010001',
            'email' => 'lulus@example.test',
            'hp' => '081111111111',
            'status_pendaftaran' => EtamBlkPelatihanPeserta::STATUS_LULUS,
            'hasil_wawancara' => EtamBlkPelatihanPeserta::HASIL_WAWANCARA_DIPRIORITASKAN,
            'created_by' => $admin->id,
        ]);
        $menunggu = EtamBlkPelatihanPeserta::create([
            'blk_pelatihan_id' => $pelatihan->id,
            'name' => 'Peserta Menunggu Export',
            'ktp' => '6401010101010002',
            'email' => 'menunggu@example.test',
            'hp' => '082222222222',
            'status_pendaftaran' => EtamBlkPelatihanPeserta::STATUS_MENUNGGU,
            'created_by' => $admin->id,
        ]);

        return [$admin, $pelatihan, $lulus, $menunggu];
    }

    public function test_hasil_cbt_tampil_di_list_dan_excel(): void
    {
        $blk = EtamBlk::create([
            'nama_lembaga' => 'BLK CBT Skor',
            'tipe_lembaga' => 1,
            'provinsi_id' => 64,
            'kode_struktur' => '34',
        ]);
        $form = EtamBlkForm::create([
            'blk_id' => $blk->id,
            'jenis' => EtamBlkForm::JENIS_CBT,
            'nama' => 'CBT Skor',
            'acak_soal' => 0,
        ]);
        EtamBlkFormPertanyaan::create([
            'form_id' => $form->id,
            'urutan' => 1,
            'jenis_pertanyaan' => 2,
            'pertanyaan' => 'Ibukota?',
            'pilihan' => json_encode(['Jakarta', 'Bandung']),
            'kunci' => 'Jakarta',
            'wajib' => 0,
        ]);
        EtamBlkFormPertanyaan::create([
            'form_id' => $form->id,
            'urutan' => 2,
            'jenis_pertanyaan' => 2,
            'pertanyaan' => 'Warna?',
            'pilihan' => json_encode(['Merah', 'Biru']),
            'kunci' => 'Biru',
            'wajib' => 0,
        ]);
        $pelatihan = EtamBlkPelatihan::create([
            'pelatihan_untuk' => EtamBlkPelatihan::UNTUK_PENCARI,
            'blk_id' => $blk->id,
            'nama_pelatihan' => 'Pelatihan CBT Skor',
            'sumber_pembiayaan' => 0,
            'tanggal_pendaftaran' => now()->subDay()->toDateString(),
            'tanggal_pendaftaran_selesai' => now()->addDays(7)->toDateString(),
            'tanggal_pelaksanaan' => now()->addDays(10)->toDateString(),
            'tanggal_pelaksanaan_selesai' => now()->addDays(20)->toDateString(),
            'tipe_pelatihan' => 0,
            'status' => EtamBlkPelatihan::STATUS_AKTIF,
            'slug' => 'pelatihan-cbt-skor-'.uniqid(),
            'cbt_form_id' => $form->id,
            'cbt_buka' => 1,
        ]);
        $admin = $this->makeUser('admin-balai', [
            'kode_struktur' => '34',
            'lokasi_kerja' => '64',
        ]);
        $peserta = EtamBlkPelatihanPeserta::create([
            'blk_pelatihan_id' => $pelatihan->id,
            'name' => 'Peserta CBT Skor',
            'ktp' => '6401010101010999',
            'email' => 'cbt.skor@example.test',
            'hp' => '081200000099',
            'status_pendaftaran' => EtamBlkPelatihanPeserta::STATUS_SELEKSI,
            'created_by' => $admin->id,
        ]);
        EtamBlkPelatihanJawaban::create([
            'blk_pelatihan_id' => $pelatihan->id,
            'jenis' => EtamBlkForm::JENIS_CBT,
            'form_id' => $form->id,
            'blk_peserta_id' => $peserta->id,
            'jenis_pertanyaan' => 2,
            'urutan' => 1,
            'wajib' => 0,
            'pertanyaan' => 'Ibukota?',
            'pilihan' => json_encode(['Jakarta', 'Bandung']),
            'jawaban' => 'Jakarta',
            'kunci' => 'Jakarta',
            'submitted_at' => now(),
        ]);
        EtamBlkPelatihanJawaban::create([
            'blk_pelatihan_id' => $pelatihan->id,
            'jenis' => EtamBlkForm::JENIS_CBT,
            'form_id' => $form->id,
            'blk_peserta_id' => $peserta->id,
            'jenis_pertanyaan' => 2,
            'urutan' => 2,
            'wajib' => 0,
            'pertanyaan' => 'Warna?',
            'pilihan' => json_encode(['Merah', 'Biru']),
            'jawaban' => 'Merah',
            'kunci' => 'Biru',
            'submitted_at' => now(),
        ]);

        $ajax = $this->actingAs($admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('blk.pelatihan.peserta', $pelatihan->id))
            ->assertOk();
        $row = collect($ajax->json('data'))->firstWhere('name', 'Peserta CBT Skor');
        $this->assertNotNull($row);
        $this->assertSame('1/2', $row['hasil_cbt']);

        $excel = $this->actingAs($admin)
            ->get(route('blk.pelatihan.peserta.export', $pelatihan->id))
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString('Hasil CBT', $excel);
        $this->assertStringContainsString('1/2', $excel);
    }

    /**
     * @return array{0: User, 1: EtamBlkPelatihan, 2: EtamBlkPelatihanPeserta}
     */
    private function siapkanWawancara(): array
    {
        $blk = EtamBlk::create([
            'nama_lembaga' => 'BLK Hasil Wawancara',
            'tipe_lembaga' => 1,
            'provinsi_id' => 64,
            'kode_struktur' => '34',
        ]);
        $form = EtamBlkForm::create([
            'blk_id' => $blk->id,
            'jenis' => EtamBlkForm::JENIS_WAWANCARA,
            'nama' => 'Form Wawancara Hasil',
        ]);
        EtamBlkFormPertanyaan::create([
            'form_id' => $form->id,
            'urutan' => 1,
            'jenis_pertanyaan' => 1,
            'pertanyaan' => 'Apa motivasi Anda?',
            'wajib' => 1,
        ]);
        $pelatihan = EtamBlkPelatihan::create([
            'pelatihan_untuk' => EtamBlkPelatihan::UNTUK_PENCARI,
            'blk_id' => $blk->id,
            'nama_pelatihan' => 'Pelatihan Hasil Wawancara',
            'sumber_pembiayaan' => 0,
            'tanggal_pendaftaran' => now()->subDay()->toDateString(),
            'tanggal_pendaftaran_selesai' => now()->addDays(7)->toDateString(),
            'tanggal_pelaksanaan' => now()->addDays(10)->toDateString(),
            'tanggal_pelaksanaan_selesai' => now()->addDays(20)->toDateString(),
            'tipe_pelatihan' => 0,
            'status' => EtamBlkPelatihan::STATUS_AKTIF,
            'slug' => 'pelatihan-hasil-wawancara-'.uniqid(),
            'wawancara_form_id' => $form->id,
        ]);
        $admin = $this->makeUser('admin-balai', [
            'kode_struktur' => '34',
            'lokasi_kerja' => '64',
        ]);
        $pencariUser = $this->makeUser('pencari-kerja');
        $pencari = UserPencari::create([
            'user_id' => $pencariUser->id,
            'ktp' => '6401010101010888',
            'name' => 'Peserta Hasil Wawancara',
            'tempat_lahir' => 'Samarinda',
            'tanggal_lahir' => '2000-01-01',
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
        ]);
        $peserta = EtamBlkPelatihanPeserta::create([
            'blk_pelatihan_id' => $pelatihan->id,
            'pencari_id' => $pencari->id,
            'status_pendaftaran' => EtamBlkPelatihanPeserta::STATUS_SELEKSI,
            'name' => $pencari->name,
            'ktp' => $pencari->ktp,
            'created_by' => $pencariUser->id,
        ]);

        return [$admin, $pelatihan, $peserta];
    }

    private function makeUser(string $role, array $overrides = []): User
    {
        $user = User::factory()->create(array_merge([
            'whatsapp' => '08'.fake()->unique()->numerify('##########'),
            'is_finished' => 1,
        ], $overrides));
        $user->assignRole($role);

        return $user;
    }
}
