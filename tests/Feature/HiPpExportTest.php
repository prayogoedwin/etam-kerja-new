<?php

namespace Tests\Feature;

use App\Models\HI\PP\EtamHiPpAjuan;
use App\Models\HI\PP\EtamHiPpDokunggahpenyedia;
use App\Models\HI\PP\EtamHiPpJenisajuan;
use App\Models\User;
use App\Models\UserPenyedia;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HiPpExportTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'super-admin', 'admin-provinsi', 'admin-bidang', 'penyedia-kerja',
        ] as $name) {
            Role::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }
    }

    public function test_admin_bisa_filter_dan_export_peraturan_perusahaan(): void
    {
        Storage::fake('public');

        $jenisId = EtamHiPpJenisajuan::query()->value('id')
            ?? EtamHiPpJenisajuan::query()->create(['nama' => 'Baru'])->id;

        $penyedia = $this->makePenyediaUser('PT Export PP');
        $path = 'hi/pp/dokumen/permohonan.pdf';
        Storage::disk('public')->put($path, '%PDF-1.4 test');

        $menunggu = EtamHiPpAjuan::query()->create([
            'jenis_ajuan' => $jenisId,
            'perusahaan_id' => $penyedia->id,
            'nomor' => 'PP/001/2026',
            'tanggal' => now()->toDateString(),
            'verifikasi_admin' => 0,
            'verifikasi_kasi' => 0,
            'created_by' => $penyedia->id,
            'created_at' => now(),
        ]);

        EtamHiPpDokunggahpenyedia::query()->create([
            'ajuan_id' => $menunggu->id,
            'syaratdokumen_id' => 1,
            'path_dokumen' => $path,
            'created_by' => $penyedia->id,
        ]);

        $selesai = EtamHiPpAjuan::query()->create([
            'jenis_ajuan' => $jenisId,
            'perusahaan_id' => $penyedia->id,
            'nomor' => 'PP/002/2026',
            'tanggal' => now()->subDays(15)->toDateString(),
            'verifikasi_admin' => 8,
            'verifikasi_kasi' => 8,
            'created_by' => $penyedia->id,
            'created_at' => now()->subDays(10),
        ]);

        $admin = $this->makeUser('super-admin');

        $this->actingAs($admin)
            ->get(route('hi.pp.admbidang.index'))
            ->assertOk()
            ->assertSee('Download Excel')
            ->assertSee('Download ZIP')
            ->assertSee('Filter status');

        $filtered = collect($this->actingAs($admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('hi.pp.admbidang.index', [
                'filter_status' => 0,
            ]))
            ->assertOk()
            ->json('data'));
        $this->assertTrue($filtered->contains('id', $menunggu->id));
        $this->assertFalse($filtered->contains('id', $selesai->id));

        $byDate = collect($this->actingAs($admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('hi.pp.admbidang.index', [
                'tanggal_start' => now()->subDay()->toDateString(),
                'tanggal_end' => now()->toDateString(),
            ]))
            ->assertOk()
            ->json('data'));
        $this->assertTrue($byDate->contains('id', $menunggu->id));
        $this->assertFalse($byDate->contains('id', $selesai->id));

        $excel = $this->actingAs($admin)
            ->get(route('hi.pp.admbidang.export', [
                'mode' => 'excel',
                'filter_status' => 0,
            ]))
            ->assertOk();
        $excel->assertHeader('content-type', 'application/vnd.ms-excel; charset=UTF-8');
        $this->assertStringContainsString('PT Export PP', $excel->streamedContent());

        $zip = $this->actingAs($admin)
            ->get(route('hi.pp.admbidang.export', [
                'mode' => 'zip',
                'filter_status' => 0,
            ]))
            ->assertOk();
        $this->assertStringContainsString('application/zip', (string) $zip->headers->get('content-type'));
        $this->assertSame('PK', substr($zip->getFile()->getContent(), 0, 2));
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

    private function makePenyediaUser(string $name = 'PT Demo'): User
    {
        $user = $this->makeUser('penyedia-kerja');
        UserPenyedia::create([
            'user_id' => $user->id,
            'name' => $name,
            'nib' => fake()->unique()->numerify('##########'),
            'id_sektor' => 1,
            'id_provinsi' => 64,
            'id_kota' => 6472,
            'id_kecamatan' => 6472010,
            'status_id' => 1,
            'posted_by' => $user->id,
        ]);

        return $user;
    }
}
