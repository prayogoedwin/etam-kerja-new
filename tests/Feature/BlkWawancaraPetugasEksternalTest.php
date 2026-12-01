<?php

namespace Tests\Feature;

use App\Models\BLK\EtamBlk;
use App\Models\BLK\EtamBlkForm;
use App\Models\BLK\EtamBlkFormPertanyaan;
use App\Models\BLK\EtamBlkPelatihan;
use App\Models\BLK\EtamBlkPelatihanJawaban;
use App\Models\BLK\EtamBlkPelatihanPeserta;
use App\Models\BLK\EtamBlkPelatihanPetugasEksternal;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BlkWawancaraPetugasEksternalTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super-admin', 'admin-balai'] as $name) {
            Role::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }
    }

    public function test_admin_bisa_menyimpan_petugas_eksternal_saat_buat_pelatihan(): void
    {
        [$admin, $blk, $form] = $this->siapkanAdminDanForm();

        $this->actingAs($admin)->post(route('blk.pelatihan.store'), [
            'pelatihan_untuk' => EtamBlkPelatihan::UNTUK_PENCARI,
            'blk_id' => $blk->id,
            'nama_pelatihan' => 'Pelatihan Petugas Eksternal',
            'sumber_pembiayaan' => 0,
            'tanggal_pendaftaran' => now()->toDateString(),
            'tanggal_pendaftaran_selesai' => now()->addDays(5)->toDateString(),
            'tanggal_pelaksanaan' => now()->addDays(10)->toDateString(),
            'tanggal_pelaksanaan_selesai' => now()->addDays(20)->toDateString(),
            'tipe_pelatihan' => 0,
            'status' => EtamBlkPelatihan::STATUS_AKTIF,
            'wawancara_form_id' => $form->id,
            'petugas' => [
                [
                    'nama' => 'Budi Petugas',
                    'username' => 'budi.petugas',
                    'kode_akses' => '',
                ],
            ],
        ])->assertRedirect(route('blk.pelatihan.index'));

        $pelatihan = EtamBlkPelatihan::where('nama_pelatihan', 'Pelatihan Petugas Eksternal')->first();
        $this->assertNotNull($pelatihan);

        $petugas = EtamBlkPelatihanPetugasEksternal::where('blk_pelatihan_id', $pelatihan->id)->first();
        $this->assertNotNull($petugas);
        $this->assertSame('Budi Petugas', $petugas->nama);
        $this->assertSame('budi.petugas', $petugas->username);
        $this->assertSame(6, strlen((string) $petugas->kode_akses));
        $this->assertTrue(ctype_digit((string) $petugas->kode_akses));
    }

    public function test_petugas_login_dan_simpan_wawancara_readonly_setelahnya(): void
    {
        [$pelatihan, $petugas, $peserta, $jawabanId] = $this->siapkanWawancaraSiapDinilai();

        $encoded = encode_url($pelatihan->id);

        $this->get(route('blk.wawancara.petugas.login', ['id' => $encoded]))
            ->assertOk()
            ->assertSee('Login Petugas Wawancara');

        $login = $this->post(route('blk.wawancara.petugas.login.store', ['id' => $encoded]), [
            'username' => $petugas->username,
            'kode_akses' => $petugas->kode_akses,
        ]);
        $login->assertRedirect();
        $this->assertStringContainsString('/wawancara-petugas/form', (string) $login->headers->get('Location'));

        $this->get(route('blk.wawancara.petugas.form', ['id' => $encoded]))
            ->assertOk()
            ->assertSee($pelatihan->nama_pelatihan)
            ->assertSee($peserta->name);

        $this->get(route('blk.wawancara.petugas.form', [
            'id' => $encoded,
            'peserta_id' => $peserta->id,
        ]))->assertOk()->assertSee('Hasil wawancara');

        $store = $this->post(route('blk.wawancara.petugas.store', ['id' => $encoded]), [
            'peserta_id' => $peserta->id,
            'hasil_wawancara' => EtamBlkPelatihanPeserta::HASIL_WAWANCARA_DIPRIORITASKAN,
            'jawaban' => [
                $jawabanId => 'Motivasi kuat',
            ],
        ]);
        $store->assertRedirect();
        $this->assertStringContainsString('/wawancara-petugas/form', (string) $store->headers->get('Location'));

        $this->assertSame(
            EtamBlkPelatihanPeserta::HASIL_WAWANCARA_DIPRIORITASKAN,
            $peserta->fresh()->hasil_wawancara
        );
        $this->assertSame($petugas->id, (int) $peserta->fresh()->wawancara_petugas_id);
        $this->assertNotNull(
            EtamBlkPelatihanJawaban::where('blk_peserta_id', $peserta->id)
                ->whereNotNull('submitted_at')
                ->first()
        );

        $page = $this->get(route('blk.wawancara.petugas.form', ['id' => $encoded]))
            ->assertOk()
            ->assertSee('Hasil wawancara tersimpan')
            ->assertSee($peserta->name)
            ->assertSee('Diprioritaskan');
        $this->assertStringNotContainsString(
            'value="'.$peserta->id.'"',
            $page->getContent()
        );

        $this->post(route('blk.wawancara.petugas.store', ['id' => $encoded]), [
            'peserta_id' => $peserta->id,
            'hasil_wawancara' => EtamBlkPelatihanPeserta::HASIL_WAWANCARA_CADANGAN,
            'jawaban' => [
                $jawabanId => 'Coba ubah',
            ],
        ])->assertSessionHasErrors('peserta_id');

        $this->assertSame(
            EtamBlkPelatihanPeserta::HASIL_WAWANCARA_DIPRIORITASKAN,
            $peserta->fresh()->hasil_wawancara
        );
    }

    public function test_login_gagal_jika_kode_salah(): void
    {
        [$pelatihan, $petugas] = array_slice($this->siapkanWawancaraSiapDinilai(), 0, 2);
        $encoded = encode_url($pelatihan->id);

        $this->from(route('blk.wawancara.petugas.login', ['id' => $encoded]))
            ->post(route('blk.wawancara.petugas.login.store', ['id' => $encoded]), [
                'username' => $petugas->username,
                'kode_akses' => '000000',
            ])
            ->assertSessionHasErrors('username');
    }

    public function test_halaman_daftar_pertanyaan_wawancara_publik(): void
    {
        [$pelatihan] = $this->siapkanWawancaraSiapDinilai();
        $encoded = encode_url($pelatihan->id);

        $this->get(route('blk.wawancara.petugas.pertanyaan', ['id' => $encoded]))
            ->assertOk()
            ->assertSee('Daftar Pertanyaan Wawancara')
            ->assertSee($pelatihan->nama_pelatihan)
            ->assertSee('Apa motivasi Anda?')
            ->assertSee('Diprioritaskan');
    }

    public function test_edit_pelatihan_menampilkan_link_pertanyaan_dan_penilaian(): void
    {
        [$admin] = $this->siapkanAdminDanForm();
        [$pelatihan] = $this->siapkanWawancaraSiapDinilai();

        $this->actingAs($admin)
            ->get(route('blk.pelatihan.edit', $pelatihan->id))
            ->assertOk()
            ->assertSee('Link wawancara (bisa disalin)')
            ->assertSee('Lihat daftar pertanyaan wawancara')
            ->assertSee('Penilaian wawancara (login petugas eksternal)')
            ->assertSee('wawancara-pertanyaan')
            ->assertSee('wawancara-petugas')
            ->assertSee('btn-copy-url', false);
    }

    /**
     * @return array{0: User, 1: EtamBlk, 2: EtamBlkForm}
     */
    private function siapkanAdminDanForm(): array
    {
        $blk = EtamBlk::create([
            'nama_lembaga' => 'BLK Petugas',
            'tipe_lembaga' => 1,
            'provinsi_id' => 64,
            'kode_struktur' => '34',
        ]);
        $form = EtamBlkForm::create([
            'blk_id' => $blk->id,
            'jenis' => EtamBlkForm::JENIS_WAWANCARA,
            'nama' => 'Form Wawancara Petugas',
        ]);
        EtamBlkFormPertanyaan::create([
            'form_id' => $form->id,
            'urutan' => 1,
            'jenis_pertanyaan' => 1,
            'pertanyaan' => 'Apa motivasi Anda?',
            'wajib' => 1,
        ]);
        $admin = User::factory()->create([
            'whatsapp' => '08'.fake()->unique()->numerify('##########'),
            'is_finished' => 1,
            'kode_struktur' => '34',
            'lokasi_kerja' => '64',
        ]);
        $admin->assignRole('admin-balai');

        return [$admin, $blk, $form];
    }

    /**
     * @return array{0: EtamBlkPelatihan, 1: EtamBlkPelatihanPetugasEksternal, 2: EtamBlkPelatihanPeserta, 3: int}
     */
    private function siapkanWawancaraSiapDinilai(): array
    {
        [, $blk, $form] = $this->siapkanAdminDanForm();

        $pelatihan = EtamBlkPelatihan::create([
            'pelatihan_untuk' => EtamBlkPelatihan::UNTUK_PENCARI,
            'blk_id' => $blk->id,
            'nama_pelatihan' => 'Pelatihan Wawancara Eksternal',
            'sumber_pembiayaan' => 0,
            'tanggal_pendaftaran' => now()->subDay()->toDateString(),
            'tanggal_pendaftaran_selesai' => now()->addDays(7)->toDateString(),
            'tanggal_pelaksanaan' => now()->addDays(10)->toDateString(),
            'tanggal_pelaksanaan_selesai' => now()->addDays(20)->toDateString(),
            'tipe_pelatihan' => 0,
            'status' => EtamBlkPelatihan::STATUS_AKTIF,
            'slug' => 'pelatihan-wawancara-eksternal-'.uniqid(),
            'wawancara_form_id' => $form->id,
        ]);

        $petugas = EtamBlkPelatihanPetugasEksternal::create([
            'blk_pelatihan_id' => $pelatihan->id,
            'nama' => 'Ani Petugas',
            'username' => 'ani.petugas',
            'kode_akses' => '123456',
        ]);

        $peserta = EtamBlkPelatihanPeserta::create([
            'blk_pelatihan_id' => $pelatihan->id,
            'name' => 'Peserta Proses',
            'ktp' => '6401010101010999',
            'email' => 'proses@example.test',
            'hp' => '081234567890',
            'status_pendaftaran' => EtamBlkPelatihanPeserta::STATUS_SELEKSI,
        ]);

        $snapshot = EtamBlkPelatihanJawaban::create([
            'blk_pelatihan_id' => $pelatihan->id,
            'jenis' => EtamBlkForm::JENIS_WAWANCARA,
            'form_id' => $form->id,
            'form_pertanyaan_id' => $form->pertanyaan()->first()->id,
            'blk_peserta_id' => $peserta->id,
            'jenis_pertanyaan' => 1,
            'urutan' => 1,
            'pertanyaan' => 'Apa motivasi Anda?',
            'wajib' => 1,
        ]);

        return [$pelatihan, $petugas, $peserta, $snapshot->id];
    }
}
