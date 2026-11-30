<?php

namespace Tests\Feature;

use App\Models\EtamTte;
use App\Models\User;
use App\Services\Tte\TteQueue;
use App\Services\Tte\TteVerifikasi;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HiPpApprovalIntegrationTest extends TestCase
{
    private User $company;
    private User $admin;
    private User $kasi;
    private User $kabid;

    protected function setUp(): void
    {
        parent::setUp();

        // Never use the application's configured database or migrations.
        config([
            'database.default' => 'hi_pp_integration',
            'database.connections.hi_pp_integration' => [
                'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'session.driver' => 'array',
            'cache.default' => 'array',
        ]);
        DB::purge('hi_pp_integration');
        DB::setDefaultConnection('hi_pp_integration');
        self::assertSame(':memory:', DB::connection()->getDatabaseName());

        $this->createSchema();
        DB::table('etam_hi_pp_jenisajuan')->insert(['id' => 1, 'nama' => 'Baru']);
        $this->company = $this->user(1, 'penyedia-kerja');
        $this->admin = $this->user(2, 'admin-bidang');
        $this->kasi = $this->user(3, 'kepala-seksi');
        $this->kabid = $this->user(4, 'kepala-bidang', '4');
    }

    public function test_new_application_passes_every_stage_and_sk_requires_kabid(): void
    {
        $id = $this->submitApplication();
        $this->assertState($id, 0, 0, 0);

        $this->actingAs($this->kasi)->postJson(route('hi.pp.kasibidang.verifikasi.submit', $id), ['type' => 'acc'])->assertNotFound();
        $this->actingAs($this->kabid)->post(route('hi.pp.kabid.verifikasi.submit', $id), ['type' => 'acc'])->assertStatus(409);
        $this->verifyAdmin($id, 'acc');
        $this->assertState($id, 1, 0, 0);
        $this->verifyKasi($id, 'acc');
        $this->assertState($id, 1, 1, 0);

        $this->actingAs($this->admin)->postJson(route('hi.pp.admbidang.submitSk', $id), $this->skData())->assertStatus(409);
        $this->assertNull(DB::table('etam_hi_pp_ajuan')->where('id', $id)->value('nomor_sk'));
        $this->actingAs($this->kasi)->postJson(route('hi.pp.kasibidang.verifikasi.submit', $id), ['type' => 'acc'])->assertStatus(409);
        $this->verifyKabid($id, 'acc');
        $this->assertState($id, 1, 1, 1);
        $this->actingAs($this->kabid)->post(route('hi.pp.kabid.verifikasi.submit', $id), ['type' => 'acc'])->assertStatus(409);

        $this->fakeSkDependencies($id);
        $response = $this->actingAs($this->admin)->postJson(route('hi.pp.admbidang.submitSk', $id), $this->skData());
        self::assertSame(200, $response->status(), $response->getContent());
        $response->assertJsonPath('status', true);
        $this->assertSame('SK/123', DB::table('etam_hi_pp_ajuan')->where('id', $id)->value('nomor_sk'));
        $this->assertActions($id, ['submit_ajuan', 'admin_acc', 'kasi_acc', 'kabid_acc', 'input_sk']);
        $tte = EtamTte::firstOrFail();
        Storage::disk('local')->assertExists($tte->path_file_before);
        self::assertSame('%PDF-test', Storage::disk('local')->get($tte->path_file_before));
    }

    public function test_kabid_dashboard_and_menu_lead_to_application_list(): void
    {
        $this->actingAs($this->kabid)->get(route('dashboard'))
            ->assertRedirect(route('hi.pp.kabid.index'));
        $this->actingAs($this->kabid)->get(route('hi.pp.kabid.index'))
            ->assertOk()->assertSee('Daftar Pengajuan')->assertSee('Ajuan PP');
    }

    public function test_kabid_revision_returns_through_kasi_and_admin_to_company_then_resubmits(): void
    {
        $id = $this->submitApplication();
        $this->verifyAdmin($id, 'acc');
        $this->verifyKasi($id, 'acc');
        $this->verifyKabid($id, 'revisi', 'Perbaiki dokumen');
        $this->assertState($id, 1, 1, 2);
        $this->actingAs($this->admin)->postJson(route('hi.pp.admbidang.submitSk', $id), $this->skData())->assertStatus(409);

        $this->actingAs($this->company)->postJson(route('hi.pp.penyedia.updaterevisi', $id), ['jenis_ajuan' => 1])->assertStatus(409);
        $this->actingAs($this->admin)->postJson(route('hi.pp.admbidang.verifikasi.submit', $id), ['type' => 'revisi', 'keterangan' => 'Terlalu awal'])->assertStatus(409);
        $this->verifyKasi($id, 'revisi', 'Teruskan perbaikan');
        $this->assertState($id, 1, 2, 2);
        $this->verifyAdmin($id, 'revisi', 'Mohon diperbaiki');
        $this->assertState($id, 2, 2, 2);
        $otherCompany = $this->user(6, 'penyedia-kerja');
        $this->actingAs($otherCompany)->postJson(route('hi.pp.penyedia.updaterevisi', $id), ['jenis_ajuan' => 1])->assertNotFound();

        $this->actingAs($this->company)->postJson(route('hi.pp.penyedia.updaterevisi', $id), ['jenis_ajuan' => 1, 'nomor' => 'DIPERBAIKI'])
            ->assertOk()->assertJsonPath('status', true);
        $this->assertState($id, 0, 0, 0);
        $this->assertSame('DIPERBAIKI', DB::table('etam_hi_pp_ajuan')->where('id', $id)->value('nomor'));
        $this->actingAs($this->company)->postJson(route('hi.pp.penyedia.updaterevisi', $id), ['jenis_ajuan' => 1])->assertStatus(409);
        $this->verifyAdmin($id, 'acc');
        $this->verifyKasi($id, 'acc');
        $this->verifyKabid($id, 'acc');
        $this->assertState($id, 1, 1, 1);
        $this->assertActions($id, ['submit_ajuan', 'admin_acc', 'kasi_acc', 'kabid_revisi', 'kasi_revisi', 'admin_revisi', 'submit_revisi', 'admin_acc', 'kasi_acc', 'kabid_acc']);
    }

    public function test_legacy_application_can_create_sk_without_kabid(): void
    {
        $id = $this->submitApplication();
        DB::table('etam_hi_pp_ajuan')->where('id', $id)->update(['verifikasi_kabid' => null]);
        $this->verifyAdmin($id, 'acc');
        $this->verifyKasi($id, 'acc');
        $this->assertState($id, 1, 1, null);
        $this->actingAs($this->kabid)->post(route('hi.pp.kabid.verifikasi.submit', $id), ['type' => 'acc'])->assertStatus(409);
        $this->fakeSkDependencies($id);
        $response = $this->actingAs($this->admin)->postJson(route('hi.pp.admbidang.submitSk', $id), $this->skData());
        self::assertSame(200, $response->status(), $response->getContent());
        $response->assertJsonPath('status', true);
        $this->assertSame('SK/123', DB::table('etam_hi_pp_ajuan')->where('id', $id)->value('nomor_sk'));
        $this->assertActions($id, ['submit_ajuan', 'admin_acc', 'kasi_acc', 'input_sk']);
    }

    public function test_roles_field_and_company_ownership_are_enforced(): void
    {
        $id = $this->submitApplication();
        $this->actingAs($this->company)->postJson(route('hi.pp.admbidang.verifikasi.submit', $id), ['type' => 'acc'])->assertForbidden();
        $this->actingAs($this->kasi)->post(route('hi.pp.kabid.verifikasi.submit', $id), ['type' => 'acc'])->assertForbidden();
        $otherKabid = $this->user(5, 'kepala-bidang', '5');
        $this->actingAs($otherKabid)->post(route('hi.pp.kabid.verifikasi.submit', $id), ['type' => 'acc'])->assertForbidden();
        $otherCompany = $this->user(6, 'penyedia-kerja');
        $this->actingAs($otherCompany)->postJson(route('hi.pp.penyedia.updaterevisi', $id), ['jenis_ajuan' => 1])->assertNotFound();
        $this->assertState($id, 0, 0, 0);
        $this->assertActions($id, ['submit_ajuan']);
    }

    public function test_revision_validation_and_internal_return_can_be_resolved_without_company(): void
    {
        $id = $this->submitApplication();
        $this->verifyAdmin($id, 'acc');
        $this->verifyKasi($id, 'acc');
        $this->actingAs($this->kabid)->postJson(route('hi.pp.kabid.verifikasi.submit', $id), ['type' => 'revisi', 'keterangan' => '   '])
            ->assertUnprocessable()->assertJsonValidationErrors('keterangan');
        $this->assertState($id, 1, 1, 0);
        $this->verifyKabid($id, 'revisi', 'Periksa kembali');

        // Kasi can return directly to Kabid, or return to Admin for correction.
        $this->verifyKasi($id, 'acc');
        $this->assertState($id, 1, 1, 0);
        $this->verifyKabid($id, 'revisi', 'Periksa lagi');
        $this->verifyKasi($id, 'revisi', 'Koreksi internal');
        $this->verifyAdmin($id, 'acc');
        $this->assertState($id, 1, 0, 0);
        $this->verifyKasi($id, 'acc');
        $this->verifyKabid($id, 'acc');
        $this->assertState($id, 1, 1, 1);
        $this->assertActions($id, ['submit_ajuan', 'admin_acc', 'kasi_acc', 'kabid_revisi', 'kasi_acc', 'kabid_revisi', 'kasi_revisi', 'admin_acc', 'kasi_acc', 'kabid_acc']);
    }

    public function test_legacy_revision_requires_deadline_and_preserves_legacy_on_resubmission(): void
    {
        $id = $this->submitApplication();
        DB::table('etam_hi_pp_ajuan')->where('id', $id)->update(['verifikasi_kabid' => null]);
        $this->verifyAdmin($id, 'acc');
        $this->actingAs($this->kasi)->postJson(route('hi.pp.kasibidang.verifikasi.submit', $id), ['type' => 'revisi', 'keterangan' => 'Perbaiki'])
            ->assertUnprocessable()->assertJsonValidationErrors('batas_revisi');
        $this->actingAs($this->kasi)->postJson(route('hi.pp.kasibidang.verifikasi.submit', $id), [
            'type' => 'revisi', 'keterangan' => 'Perbaiki', 'batas_revisi' => now()->addDay()->toDateString(),
        ])->assertOk()->assertJsonPath('status', true);
        $this->verifyAdmin($id, 'revisi', 'Perbaiki');
        $this->actingAs($this->company)->postJson(route('hi.pp.penyedia.updaterevisi', $id), ['jenis_ajuan' => 1])
            ->assertOk()->assertJsonPath('status', true);
        $this->assertState($id, 0, 2, null);
        $this->verifyAdmin($id, 'acc');
        $this->verifyKasi($id, 'acc');
        $this->assertState($id, 1, 1, null);
    }

    public function test_submit_rolls_back_if_log_creation_fails(): void
    {
        Schema::drop('etam_hi_pp_logs');
        $response = $this->actingAs($this->company)->postJson(route('hi.pp.penyedia.store'), ['jenis_ajuan' => 1]);
        $response->assertStatus(500)->assertJsonPath('status', false);
        self::assertStringContainsString('etam_hi_pp_logs', $response->json('message'));
        self::assertSame(0, DB::table('etam_hi_pp_ajuan')->count());
    }

    private function submitApplication(): int
    {
        $this->actingAs($this->company)->postJson(route('hi.pp.penyedia.store'), ['jenis_ajuan' => 1, 'nomor' => 'PP/1'])
            ->assertOk()->assertJsonPath('status', true);
        return (int) DB::table('etam_hi_pp_ajuan')->max('id');
    }

    private function verifyAdmin(int $id, string $type, ?string $note = null): void
    {
        $this->actingAs($this->admin)->postJson(route('hi.pp.admbidang.verifikasi.submit', $id), ['type' => $type, 'keterangan' => $note])
            ->assertOk()->assertJsonPath('status', true);
    }

    private function verifyKasi(int $id, string $type, ?string $note = null): void
    {
        $this->actingAs($this->kasi)->postJson(route('hi.pp.kasibidang.verifikasi.submit', $id), ['type' => $type, 'keterangan' => $note])
            ->assertOk()->assertJsonPath('status', true);
    }

    private function verifyKabid(int $id, string $type, ?string $note = null): void
    {
        $this->actingAs($this->kabid)->post(route('hi.pp.kabid.verifikasi.submit', $id), ['type' => $type, 'keterangan' => $note])
            ->assertRedirect(route('hi.pp.kabid.index'));
    }

    private function assertState(int $id, int $admin, int $kasi, ?int $kabid): void
    {
        $row = DB::table('etam_hi_pp_ajuan')->where('id', $id)->first();
        self::assertSame([$admin, $kasi, $kabid], [$row->verifikasi_admin, $row->verifikasi_kasi, $row->verifikasi_kabid]);
    }

    private function assertActions(int $id, array $actions): void
    {
        self::assertSame($actions, DB::table('etam_hi_pp_logs')->where('ajuan_id', $id)->orderBy('id')->pluck('action')->all());
    }

    private function skData(): array
    {
        return ['nomor_sk' => 'SK/123', 'tanggal_berlaku_pp_baru' => '2026-11-30'];
    }

    private function fakeSkDependencies(int $id): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $queue = Mockery::mock(TteQueue::class);
        $queue->shouldReceive('ajukan')->once()->withArgs(fn (array $data) => $data['id_refrensi'] === $id && $data['nama_modul'] === 'hi_pp')
            ->andReturnUsing(fn () => EtamTte::create(['token_verifikasi' => 'test-token']));
        $this->app->instance(TteQueue::class, $queue);
        $verification = Mockery::mock(TteVerifikasi::class);
        $verification->shouldReceive('urlUntuk')->once()->andReturn('https://example.test/verify');
        $verification->shouldReceive('qrDataUri')->once()->andReturn('data:image/png;base64,');
        $this->app->instance(TteVerifikasi::class, $verification);
        $pdf = Mockery::mock(\Barryvdh\DomPDF\PDF::class);
        $pdf->shouldReceive('loadView')->once()->andReturnSelf();
        $pdf->shouldReceive('setPaper', 'setOption')->andReturnSelf();
        $pdf->shouldReceive('output')->once()->andReturn('%PDF-test');
        Pdf::swap($pdf);
    }

    private function user(int $id, string $role, ?string $structure = null): User
    {
        DB::table('users')->insert(['id' => $id, 'name' => $role, 'kode_struktur' => $structure]);
        $user = User::findOrFail($id);
        $user->setRelation('roles', collect([new Role(['name' => $role, 'guard_name' => 'web'])]));
        return $user;
    }

    private function createSchema(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('kode_struktur')->nullable();
            $table->string('lokasi_kerja')->nullable();
            $table->softDeletes();
        });
        Schema::create('users_penyedia', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('name')->nullable();
            $table->softDeletes();
        });
        Schema::create('etam_hi_pp_jenisajuan', function (Blueprint $table): void {
            $table->id();
            $table->string('nama');
        });
        Schema::create('etam_hi_pp_ajuan', function (Blueprint $table): void {
            $table->id();
            foreach (['jenis_ajuan', 'perusahaan_id', 'created_by', 'verifikasi_admin', 'verifikasi_kasi', 'verifikasi_kabid', 'verifikasi_admin_by', 'verifikasi_kasi_by', 'verifikasi_kabid_by', 'jumlah_pekerja_pusat', 'jumlah_pekerja_cabang', 'sistem_hub_kerja_tertentu', 'sistem_hub_kerja_tidak_tertentu'] as $column) {
                $table->integer($column)->nullable();
            }
            foreach (['nomor', 'tanggal', 'nama_serikat_pekerja', 'nomor_peserta_bpjs', 'upah_pekerja_bulanan_min', 'upah_pekerja_bulanan_max', 'upah_pekerja_harian_min', 'upah_pekerja_harian_max', 'link_gdrive_dokumen8', 'verifikasi_admin_at', 'verifikasi_kasi_at', 'verifikasi_kabid_at', 'keterangan_revisi_admin', 'keterangan_revisi_kasi', 'keterangan_revisi_kabid', 'batas_revisi', 'dok_revisi_admin', 'dok_revisi_kasi', 'nomor_sk', 'tanggal_berlaku_pp_baru'] as $column) {
                $table->text($column)->nullable();
            }
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('etam_hi_pp_logs', function (Blueprint $table): void {
            $table->id();
            $table->integer('ajuan_id');
            $table->integer('user_id')->nullable();
            foreach (['role', 'action', 'description', 'meta', 'ip_address', 'user_agent', 'created_at'] as $column) {
                $table->text($column)->nullable();
            }
        });
        Schema::create('etam_tte', function (Blueprint $table): void {
            $table->id();
            $table->string('token_verifikasi')->nullable();
            $table->string('path_file_before')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }
}
