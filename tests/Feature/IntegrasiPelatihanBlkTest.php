<?php

namespace Tests\Feature;

use App\Models\BLK\EtamBlk;
use App\Models\BLK\EtamBlkPelatihan;
use App\Models\UserIntegrasi;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class IntegrasiPelatihanBlkTest extends TestCase
{
    use DatabaseTransactions;

    private UserIntegrasi $integrasi;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->integrasi = UserIntegrasi::create([
            'username' => 'integrasi_pelatihan_'.uniqid(),
            'password' => Hash::make('secret'),
            'client_id' => UserIntegrasi::generateClientId(),
            'api_key' => UserIntegrasi::generateApiKey(),
            'status' => 1,
            'keterangan' => 'test pelatihan',
        ]);

        $this->token = $this->integrasi->issueTokens()['access_token'];
    }

    public function test_list_pelatihan_publik_dan_internal_menyertakan_url_detail_web(): void
    {
        $blk = EtamBlk::create([
            'nama_lembaga' => 'BLK API Samarinda',
            'tipe_lembaga' => 1,
            'provinsi_id' => 64,
            'kabkota_id' => 6472,
        ]);

        $aktif = EtamBlkPelatihan::create([
            'pelatihan_untuk' => EtamBlkPelatihan::UNTUK_PENCARI,
            'blk_id' => $blk->id,
            'nama_pelatihan' => 'Pelatihan Operator Alat Berat API',
            'sumber_pembiayaan' => 0,
            'tanggal_pendaftaran' => now()->subDay()->toDateString(),
            'tanggal_pendaftaran_selesai' => now()->addDays(7)->toDateString(),
            'tanggal_pelaksanaan' => now()->addDays(10)->toDateString(),
            'tanggal_pelaksanaan_selesai' => now()->addDays(20)->toDateString(),
            'tipe_pelatihan' => 0,
            'status' => EtamBlkPelatihan::STATUS_AKTIF,
            'slug' => 'api-pelatihan-'.uniqid(),
            'deskripsi' => 'Pelatihan uji API BLK',
        ]);

        EtamBlkPelatihan::create([
            'pelatihan_untuk' => EtamBlkPelatihan::UNTUK_PENCARI,
            'blk_id' => $blk->id,
            'nama_pelatihan' => 'Pelatihan Draft API',
            'sumber_pembiayaan' => 0,
            'tanggal_pendaftaran' => now()->toDateString(),
            'tanggal_pendaftaran_selesai' => now()->addDays(3)->toDateString(),
            'tanggal_pelaksanaan' => now()->addDays(5)->toDateString(),
            'tanggal_pelaksanaan_selesai' => now()->addDays(12)->toDateString(),
            'tipe_pelatihan' => 0,
            'status' => EtamBlkPelatihan::STATUS_DRAFT,
            'slug' => 'api-draft-'.uniqid(),
        ]);

        $publik = $this->getJson('/api/v1/integrasi/pelatihan/publik')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonFragment(['nama_pelatihan' => 'Pelatihan Operator Alat Berat API'])
            ->assertJsonMissing(['nama_pelatihan' => 'Pelatihan Draft API']);

        $item = collect($publik->json('data'))->firstWhere('id', $aktif->id);
        $this->assertNotNull($item);
        $this->assertStringContainsString('/depan/pelatihan/', $item['url_detail']);
        $encoded = basename(parse_url($item['url_detail'], PHP_URL_PATH));
        $this->assertSame((string) $aktif->id, (string) decode_url($encoded));

        $internal = $this->withToken($this->token)
            ->getJson('/api/v1/integrasi/pelatihan?kabkota_id=6472&per_page=10')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonFragment([
                'nama_pelatihan' => 'Pelatihan Operator Alat Berat API',
                'nama_blk' => 'BLK API Samarinda',
            ]);

        $row = collect($internal->json('data'))->firstWhere('id', $aktif->id);
        $this->assertNotNull($row);
        $this->assertStringContainsString('/depan/pelatihan/', $row['url_detail']);
    }
}
