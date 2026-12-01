<?php

namespace Tests\Feature;

use App\Models\BLK\EtamBlk;
use App\Models\BLK\EtamBlkPelatihan;
use App\Models\User;
use App\Models\UserPencari;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DepanPelatihanTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['pencari-kerja', 'super-admin'] as $name) {
            Role::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }
    }

    public function test_halaman_pelatihan_publik_menampilkan_filter_dan_data_aktif(): void
    {
        $blk = EtamBlk::create([
            'nama_lembaga' => 'BLK Depan Samarinda',
            'tipe_lembaga' => 2,
            'provinsi_id' => 64,
            'kabkota_id' => 6472,
        ]);
        $aktif = $this->makePelatihan($blk->id, [
            'nama_pelatihan' => 'Pelatihan Las Publik',
            'status' => EtamBlkPelatihan::STATUS_AKTIF,
        ]);
        $this->makePelatihan($blk->id, [
            'nama_pelatihan' => 'Pelatihan Draft Tersembunyi',
            'status' => EtamBlkPelatihan::STATUS_DRAFT,
        ]);

        $this->get(route('depan.pelatihan'))
            ->assertOk()
            ->assertSee('Pelatihan')
            ->assertSee('Kabupaten / Kota')
            ->assertSee('Pelatihan milik BLK')
            ->assertSee('BLK Depan Samarinda')
            ->assertSee('Pelatihan Las Publik')
            ->assertDontSee('Pelatihan Draft Tersembunyi');

        $this->get(route('depan.pelatihan', ['blk_id' => $blk->id]))
            ->assertOk()
            ->assertSee('Pelatihan Las Publik')
            ->assertSee('pelatihan-poster-mask', false);

        $this->get(route('depan.pelatihan.show', ['id' => encode_url($aktif->id)]))
            ->assertOk()
            ->assertSee('Pelatihan Las Publik')
            ->assertSee('Daftar')
            ->assertSee('BLK Depan Samarinda');

        $aktif->update(['poster' => 'blk/pelatihan/tidak-ada.jpg']);
        $this->get(route('depan.pelatihan.show', ['id' => encode_url($aktif->id)]))
            ->assertOk()
            ->assertDontSee('storage/blk/pelatihan/tidak-ada.jpg');
    }

    public function test_tombol_daftar_guest_diarahkan_ke_login(): void
    {
        $blk = EtamBlk::create([
            'nama_lembaga' => 'BLK Login Redirect',
            'tipe_lembaga' => 1,
            'provinsi_id' => 64,
        ]);
        $pelatihan = $this->makePelatihan($blk->id);

        $this->get(route('depan.pelatihan.daftar', ['id' => encode_url($pelatihan->id)]))
            ->assertRedirect(route('login'));
    }

    public function test_tombol_daftar_pencari_diarahkan_ke_halaman_daftar_blk(): void
    {
        $blk = EtamBlk::create([
            'nama_lembaga' => 'BLK Pencari Redirect',
            'tipe_lembaga' => 1,
            'provinsi_id' => 64,
        ]);
        $pelatihan = $this->makePelatihan($blk->id);
        $user = $this->makeUser('pencari-kerja');
        UserPencari::create([
            'user_id' => $user->id,
            'ktp' => '6401010101010888',
            'name' => 'Pencari Depan',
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
            ->get(route('depan.pelatihan.daftar', ['id' => encode_url($pelatihan->id)]))
            ->assertRedirect(route('blk.pelatihan.daftar', $pelatihan->id));
    }

    private function makeUser(string $role): User
    {
        $user = User::create([
            'name' => 'User '.$role,
            'email' => $role.'-depan-'.uniqid().'@example.com',
            'password' => Hash::make('password'),
            'whatsapp' => '081234567890',
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function makePelatihan(int $blkId, array $overrides = []): EtamBlkPelatihan
    {
        return EtamBlkPelatihan::create(array_merge([
            'pelatihan_untuk' => EtamBlkPelatihan::UNTUK_PENCARI,
            'blk_id' => $blkId,
            'nama_pelatihan' => 'Pelatihan Depan',
            'sumber_pembiayaan' => 0,
            'tanggal_pendaftaran' => now()->subDay()->toDateString(),
            'tanggal_pendaftaran_selesai' => now()->addDays(7)->toDateString(),
            'tanggal_pelaksanaan' => now()->addDays(10)->toDateString(),
            'tanggal_pelaksanaan_selesai' => now()->addDays(20)->toDateString(),
            'tipe_pelatihan' => 0,
            'status' => EtamBlkPelatihan::STATUS_AKTIF,
            'slug' => 'pelatihan-depan-'.uniqid(),
        ], $overrides));
    }
}
