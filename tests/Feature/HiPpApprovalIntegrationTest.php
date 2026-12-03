<?php

namespace Tests\Feature;

use App\Models\EtamTte;
use App\Models\HI\PP\EtamHiPpAjuan;
use App\Models\User;
use App\Services\Tte\TteQueue;
use App\Services\Tte\TteVerifikasi;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\UploadedFile;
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
        self::assertSame(
            'tte/before/hi-pp/'.now()->format('Y/m').'/'.$id.'/'.basename($tte->path_file_before),
            $tte->path_file_before
        );
        Storage::disk('local')->assertExists($tte->path_file_before);
        self::assertSame('%PDF-test', Storage::disk('local')->get($tte->path_file_before));
    }

    public function test_kabid_dashboard_and_menu_lead_to_application_list(): void
    {
        $this->actingAs($this->kabid)->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('backend.dashboard.index_kepalabidanghi')
            ->assertSee('Dashboard Bidang Hubungan Industrial dan Jamsostek');
        $this->actingAs($this->kabid)->get(route('hi.pp.kabid.index'))
            ->assertOk()->assertSee('Daftar Pengajuan')->assertSee('Ajuan PP')
            ->assertSee('box-layout container background-green');
    }

    public function test_kabid_applications_are_ordered_by_id_descending_across_pages(): void
    {
        foreach (range(1, 21) as $number) {
            DB::table('etam_hi_pp_ajuan')->insert([
                'id' => $number, 'jenis_ajuan' => 1, 'perusahaan_id' => $this->company->id,
                'created_by' => $this->company->id, 'verifikasi_admin' => 1,
                'verifikasi_kasi' => 1, 'verifikasi_kabid' => 0,
                'verifikasi_kasi_at' => $number === 1 ? '2030-01-01' : '2020-01-01',
            ]);
        }

        $this->actingAs($this->kabid)->get(route('hi.pp.kabid.index'))
            ->assertOk()->assertViewHas('ajuans', fn ($ajuans) => $ajuans->pluck('id')->all() === range(21, 2));
        $this->actingAs($this->kabid)->get(route('hi.pp.kabid.index', ['page' => 2]))
            ->assertOk()->assertViewHas('ajuans', fn ($ajuans) => $ajuans->pluck('id')->all() === [1]);
    }

    public function test_final_pp_upload_above_two_mb_marks_kabid_status_completed_and_shows_sk_preview(): void
    {
        $id = $this->submitApplication();
        DB::table('etam_hi_pp_ajuan')->where('id', $id)->update([
            'verifikasi_admin' => 1,
            'verifikasi_kasi' => 1,
            'verifikasi_kabid' => 1,
        ]);

        Storage::fake('public');
        $file = UploadedFile::fake()->createWithContent(
            'final-konsep.pdf',
            "%PDF-1.7\n".str_repeat('A', 3 * 1024 * 1024)
        );
        $response = $this->actingAs($this->admin)->postJson(
            route('hi.pp.admbidang.submitFinalKonsep', $id),
            ['dok_final_konsep_pp' => $file]
        );
        $response->assertOk()->assertJsonPath('status', true);
        $ajuan = DB::table('etam_hi_pp_ajuan')->where('id', $id)->first();
        self::assertSame(8, (int) $ajuan->verifikasi_admin);
        self::assertSame(8, (int) $ajuan->verifikasi_kasi);
        self::assertSame(8, (int) $ajuan->verifikasi_kabid);
        Storage::disk('public')->assertExists($ajuan->dok_final_konsep_pp);

        $adminDetail = $this->actingAs($this->admin)->get(route('hi.pp.admbidang.detail', $id));
        $adminDetail->assertOk()->assertSee('Status Kabid:')->assertSee('Selesai');

        $providerList = $this->actingAs($this->company)->get(route('hi.pp.penyedia.index'), ['X-Requested-With' => 'XMLHttpRequest']);
        $providerList->assertOk()->assertSee('status_kabid')->assertSee('Selesai');

        $path = 'tte/before/hi-pp/2026/11/'.$id.'/sk-'.$id.'-preview.pdf';
        Storage::disk('local')->put($path, '%PDF-preview');
        EtamTte::create([
            'nama_modul' => 'hi_pp',
            'nama_table' => 'etam_hi_pp_ajuan',
            'id_refrensi' => $id,
            'kode_dokumen' => 'suket_hi_pp',
            'path_file_before' => $path,
        ]);

        $detail = $this->actingAs($this->kabid)->get(route('hi.pp.kabid.detail', $id));
        $previewUrl = route('hi.pp.kabid.preview-sk', $id);
        $detail->assertOk()->assertSee('Selesai')->assertSee($previewUrl, false);
        $this->get($previewUrl)->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertSee('%PDF-preview');
    }

    public function test_executive_can_view_application_detail_but_not_admin_actions(): void
    {
        $id = $this->submitApplication();
        $executive = $this->user(5, 'eksekutif-provinsi');
        $detail = route('hi.pp.admbidang.detail', $id);
        $verify = route('hi.pp.admbidang.verifikasi', $id);
        $this->actingAs($executive)->get($detail)->assertOk()
            ->assertSee('Detail Pengajuan')->assertDontSee($verify, false)
            ->assertSee(route('dashboard.eksekutif'), false);
        $this->actingAs($executive)->get($verify)->assertForbidden();
        $this->actingAs($executive)->postJson(route('hi.pp.admbidang.verifikasi.submit', $id), ['type' => 'acc'])->assertForbidden();
        $this->actingAs($executive)->postJson(route('hi.pp.admbidang.submitSk', $id), $this->skData())->assertForbidden();
        $this->actingAs($executive)->get(route('hi.pp.admbidang.index'))->assertForbidden();
        $this->actingAs($this->company)->get($detail)->assertForbidden();
        $this->actingAs($this->admin)->get($detail)->assertOk()->assertSee($verify, false);

        DB::table('etam_hi_pp_ajuan')->where('id', $id)->update(['verifikasi_admin' => 1, 'verifikasi_kasi' => 1, 'verifikasi_kabid' => 1]);
        $this->actingAs($executive)->get($detail)->assertOk()
            ->assertDontSee(route('hi.pp.admbidang.formSk', $id), false)
            ->assertDontSee(route('hi.pp.admbidang.formFinalKonsep', $id), false);
        $this->actingAs($this->admin)->get($detail)->assertOk()
            ->assertSee(route('hi.pp.admbidang.formSk', $id), false);
    }

    public function test_provider_and_kasi_lists_default_to_newest_id(): void
    {
        $first = $this->submitApplication();
        $second = $this->submitApplication();
        DB::table('etam_hi_pp_ajuan')->whereIn('id', [$first, $second])->update(['verifikasi_admin' => 1]);
        DB::table('etam_hi_pp_ajuan')->where('id', $first)->update(['nomor' => 'A']);
        DB::table('etam_hi_pp_ajuan')->where('id', $second)->update(['nomor' => 'Z']);

        foreach ([[$this->company, 'hi.pp.penyedia.index'], [$this->kasi, 'hi.pp.kasibidang.index']] as [$user, $route]) {
            $this->app->forgetInstance('datatables.request');
            $response = $this->actingAs($user)->getJson(route($route, ['draw' => 1, 'start' => 0, 'length' => 10]), [
                'X-Requested-With' => 'XMLHttpRequest',
            ]);
            $response->assertOk();
            self::assertSame([$second, $first], array_column($response->json('data'), 'id'));

            $this->app->forgetInstance('datatables.request');
            $page = $this->actingAs($user)->getJson(route($route, ['draw' => 1, 'start' => 1, 'length' => 1]), [
                'X-Requested-With' => 'XMLHttpRequest',
            ]);
            $page->assertOk();
            self::assertSame([$first], array_column($page->json('data'), 'id'));

            $this->app->forgetInstance('datatables.request');
            $sorted = $this->actingAs($user)->getJson(route($route, [
                'draw' => 1, 'start' => 0, 'length' => 10,
                'columns' => [['data' => 'nomor', 'name' => 'nomor', 'orderable' => 'true', 'searchable' => 'true']],
                'order' => [['column' => 0, 'dir' => 'asc']],
            ]), ['X-Requested-With' => 'XMLHttpRequest']);
            $sorted->assertOk();
            self::assertSame([$first, $second], array_column($sorted->json('data'), 'id'));
        }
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

    public function test_company_deadline_is_required_visible_and_blocks_submission_after_the_date(): void
    {
        $this->travelTo(now()->startOfDay());
        $id = $this->submitApplication();
        $this->verifyAdmin($id, 'acc');

        $this->actingAs($this->kasi)->postJson(route('hi.pp.kasibidang.verifikasi.submit', $id), [
            'type' => 'revisi', 'keterangan' => 'Perbaiki',
        ])->assertUnprocessable()->assertJsonValidationErrors('batas_revisi');
        $this->actingAs($this->kasi)->postJson(route('hi.pp.kasibidang.verifikasi.submit', $id), [
            'type' => 'revisi', 'keterangan' => 'Perbaiki', 'batas_revisi' => now()->subDay()->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors('batas_revisi');

        $deadline = now()->addDay()->toDateString();
        $this->actingAs($this->kasi)->postJson(route('hi.pp.kasibidang.verifikasi.submit', $id), [
            'type' => 'revisi', 'keterangan' => 'Perbaiki', 'batas_revisi' => $deadline,
        ])->assertOk()->assertJsonPath('status', true);
        self::assertSame($deadline, EtamHiPpAjuan::findOrFail($id)->batas_revisi_perusahaan->toDateString());
        $this->verifyAdmin($id, 'revisi', 'Mohon diperbaiki');

        $this->actingAs($this->company)->get(route('hi.pp.penyedia.revisi', $id))
            ->assertOk()->assertSee('Batas Revisi:')->assertSee(now()->addDay()->format('d-m-Y'));
        $this->travel(2)->days();
        foreach ([[$this->company, 'hi.pp.penyedia.index'], [$this->admin, 'hi.pp.admbidang.index']] as [$user, $route]) {
            $this->app->forgetInstance('datatables.request');
            $response = $this->actingAs($user)->getJson(route($route, ['draw' => 1, 'start' => 0, 'length' => 10]), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])->assertOk();
            self::assertStringContainsString('Berhenti/Kedaluwarsa', $response->json('data.0.status_admin'));
        }
        $this->actingAs($this->company)->get(route('hi.pp.penyedia.revisi', $id))
            ->assertOk()->assertSee('Berhenti/Kedaluwarsa')->assertSee('disabled');
        $this->actingAs($this->company)->postJson(route('hi.pp.penyedia.updaterevisi', $id), ['jenis_ajuan' => 1])
            ->assertOk()->assertJsonPath('status', false)->assertJsonFragment(['message' => 'Batas waktu revisi telah berakhir pada '.\Carbon\Carbon::parse($deadline)->format('d-m-Y').'. Anda tidak dapat mengirim revisi. Silakan ajukan ulang.']);
        $this->assertState($id, 2, 2, 0);
        self::assertNotSame($id, $this->submitApplication());
    }

    public function test_company_can_submit_on_deadline_and_deadline_is_cleared(): void
    {
        $id = $this->submitApplication();
        $this->verifyAdmin($id, 'acc');
        $this->actingAs($this->kasi)->postJson(route('hi.pp.kasibidang.verifikasi.submit', $id), [
            'type' => 'revisi', 'keterangan' => 'Perbaiki', 'batas_revisi' => today()->toDateString(),
        ])->assertOk()->assertJsonPath('status', true);
        $this->verifyAdmin($id, 'revisi', 'Mohon diperbaiki');
        $this->actingAs($this->company)->postJson(route('hi.pp.penyedia.updaterevisi', $id), ['jenis_ajuan' => 1])
            ->assertOk()->assertJsonPath('status', true);
        $this->assertState($id, 0, 0, 0);
        self::assertNull(DB::table('etam_hi_pp_ajuan')->where('id', $id)->value('batas_revisi_perusahaan'));
    }

    public function test_deadline_can_expire_before_admin_returns_revision_to_company(): void
    {
        $this->travelTo(now()->startOfDay());
        $id = $this->submitApplication();
        $this->verifyAdmin($id, 'acc');
        $this->actingAs($this->kasi)->postJson(route('hi.pp.kasibidang.verifikasi.submit', $id), [
            'type' => 'revisi', 'keterangan' => 'Perbaiki', 'batas_revisi' => today()->toDateString(),
        ])->assertOk()->assertJsonPath('status', true);
        $this->travel(1)->days();
        self::assertTrue(EtamHiPpAjuan::findOrFail($id)->revisiPerusahaanKedaluwarsa());
        $this->verifyAdmin($id, 'revisi', 'Mohon diperbaiki');
        $this->actingAs($this->company)->postJson(route('hi.pp.penyedia.updaterevisi', $id), ['jenis_ajuan' => 1])
            ->assertOk()->assertJsonPath('status', false);
    }

    public function test_existing_new_flow_internal_date_does_not_block_company(): void
    {
        $id = $this->submitApplication();
        DB::table('etam_hi_pp_ajuan')->where('id', $id)->update([
            'verifikasi_admin' => 2, 'verifikasi_kasi' => 2,
            'batas_revisi' => now()->subDay()->toDateString(),
        ]);
        $this->actingAs($this->company)->get(route('hi.pp.penyedia.revisi', $id))
            ->assertOk()->assertDontSee('Berhenti/Kedaluwarsa');
        $this->actingAs($this->company)->postJson(route('hi.pp.penyedia.updaterevisi', $id), ['jenis_ajuan' => 1])
            ->assertOk()->assertJsonPath('status', true);
    }

    public function test_existing_legacy_deadline_still_blocks_late_revision(): void
    {
        $id = $this->submitApplication();
        DB::table('etam_hi_pp_ajuan')->where('id', $id)->update([
            'verifikasi_admin' => 2, 'verifikasi_kasi' => 2, 'verifikasi_kabid' => null,
            'batas_revisi' => now()->subDay()->toDateString(),
        ]);
        $this->actingAs($this->company)->postJson(route('hi.pp.penyedia.updaterevisi', $id), ['jenis_ajuan' => 1])
            ->assertOk()->assertJsonPath('status', false);
        $this->assertState($id, 2, 2, null);
    }

    public function test_submit_rolls_back_if_log_creation_fails(): void
    {
        Schema::drop('etam_hi_pp_logs');
        $response = $this->actingAs($this->company)->postJson(route('hi.pp.penyedia.store'), ['jenis_ajuan' => 1]);
        $response->assertStatus(500)->assertJsonPath('status', false);
        self::assertStringContainsString('etam_hi_pp_logs', $response->json('message'));
        self::assertSame(0, DB::table('etam_hi_pp_ajuan')->count());
    }

    public function test_document_url_accepts_only_http_or_https_on_each_write_endpoint(): void
    {
        foreach (['javascript:alert(1)', 'ftp://example.com/doc', 'drive.google.com/doc', 'https://'] as $invalid) {
            $this->actingAs($this->company)->postJson(route('hi.pp.penyedia.store'), [
                'jenis_ajuan' => 1, 'link_gdrive_dokumen8' => $invalid,
            ])->assertUnprocessable()->assertJsonValidationErrors('link_gdrive_dokumen8');
        }

        foreach (['https://drive.google.com/file/d/example/view?usp=sharing', 'http://example.com/document'] as $url) {
            $this->actingAs($this->company)->postJson(route('hi.pp.penyedia.store'), [
                'jenis_ajuan' => 1, 'link_gdrive_dokumen8' => $url,
            ])->assertOk()->assertJsonPath('status', true);
            self::assertSame($url, DB::table('etam_hi_pp_ajuan')->orderByDesc('id')->value('link_gdrive_dokumen8'));
        }

        $id = $this->submitApplication();
        foreach (['hi.pp.penyedia.update', 'hi.pp.penyedia.updaterevisi'] as $route) {
            $this->actingAs($this->company)->postJson(route($route, $id), [
                'jenis_ajuan' => 1, 'link_gdrive_dokumen8' => 'javascript:alert(1)',
            ])->assertUnprocessable()->assertJsonValidationErrors('link_gdrive_dokumen8');
        }
    }

    public function test_existing_document_url_is_preserved_when_revision_omits_it(): void
    {
        $id = $this->submitApplication();
        $url = 'https://drive.google.com/file/d/example/view';
        DB::table('etam_hi_pp_ajuan')->where('id', $id)->update(['link_gdrive_dokumen8' => $url]);
        $this->actingAs($this->company)->postJson(route('hi.pp.penyedia.update', $id), ['jenis_ajuan' => 1])->assertOk();
        self::assertSame($url, DB::table('etam_hi_pp_ajuan')->where('id', $id)->value('link_gdrive_dokumen8'));
        $this->verifyAdmin($id, 'revisi', 'Perbaiki');
        $this->actingAs($this->company)->postJson(route('hi.pp.penyedia.updaterevisi', $id), ['jenis_ajuan' => 1])->assertOk();
        self::assertSame($url, DB::table('etam_hi_pp_ajuan')->where('id', $id)->value('link_gdrive_dokumen8'));
    }

    public function test_edit_form_displays_and_updates_document_url(): void
    {
        $id = $this->submitApplication();
        $url = 'https://drive.google.com/doc?a=1&b=2';
        DB::table('etam_hi_pp_ajuan')->where('id', $id)->update(['link_gdrive_dokumen8' => $url]);

        $this->actingAs($this->company)->get(route('hi.pp.penyedia.edit', $id))
            ->assertOk()->assertSee('name="link_gdrive_dokumen8"', false)
            ->assertSee('value="https://drive.google.com/doc?a=1&amp;b=2"', false);

        $newUrl = 'https://drive.google.com/file/d/new/view';
        $this->actingAs($this->company)->postJson(route('hi.pp.penyedia.update', $id), [
            'jenis_ajuan' => 1, 'link_gdrive_dokumen8' => $newUrl,
        ])->assertOk()->assertJsonPath('status', true);
        self::assertSame($newUrl, DB::table('etam_hi_pp_ajuan')->where('id', $id)->value('link_gdrive_dokumen8'));

        $this->actingAs($this->company)->postJson(route('hi.pp.penyedia.update', $id), [
            'jenis_ajuan' => 1, 'link_gdrive_dokumen8' => 'ftp://example.com/doc',
        ])->assertUnprocessable()->assertJsonValidationErrors('link_gdrive_dokumen8');
        self::assertSame($newUrl, DB::table('etam_hi_pp_ajuan')->where('id', $id)->value('link_gdrive_dokumen8'));

        $this->actingAs($this->company)->postJson(route('hi.pp.penyedia.update', $id), [
            'jenis_ajuan' => 1, 'link_gdrive_dokumen8' => '',
        ])->assertOk()->assertJsonPath('status', true);
        self::assertNull(DB::table('etam_hi_pp_ajuan')->where('id', $id)->value('link_gdrive_dokumen8'));
    }

    public function test_document_link_partial_escapes_urls_and_does_not_link_unsafe_legacy_values(): void
    {
        $url = 'https://drive.google.com/doc?a=1&b=2';
        $html = view('backend.hi.pp._link-dokumen', ['ajuan' => new EtamHiPpAjuan(['link_gdrive_dokumen8' => $url])])->render();
        self::assertStringContainsString('href="https://drive.google.com/doc?a=1&amp;b=2"', $html);
        self::assertStringContainsString('target="_blank" rel="noopener noreferrer"', $html);

        $html = view('backend.hi.pp._link-dokumen', ['ajuan' => new EtamHiPpAjuan(['link_gdrive_dokumen8' => 'javascript:alert(1)'])])->render();
        self::assertStringNotContainsString('<a ', $html);
        self::assertStringContainsString('javascript:alert(1)', $html);
    }

    public function test_revision_form_displays_and_updates_document_url(): void
    {
        $id = $this->submitApplication();
        $url = 'https://drive.google.com/doc?a=1&b=2';
        DB::table('etam_hi_pp_ajuan')->where('id', $id)->update(['link_gdrive_dokumen8' => $url]);
        $this->verifyAdmin($id, 'revisi', 'Perbaiki');

        $this->actingAs($this->company)->get(route('hi.pp.penyedia.revisi', $id))
            ->assertOk()->assertSee('name="link_gdrive_dokumen8"', false)
            ->assertSee('value="https://drive.google.com/doc?a=1&amp;b=2"', false);

        $this->actingAs($this->company)->postJson(route('hi.pp.penyedia.updaterevisi', $id), [
            'jenis_ajuan' => 1, 'link_gdrive_dokumen8' => 'ftp://example.com/doc',
        ])->assertUnprocessable()->assertJsonValidationErrors('link_gdrive_dokumen8');
        self::assertSame($url, DB::table('etam_hi_pp_ajuan')->where('id', $id)->value('link_gdrive_dokumen8'));
        $this->assertState($id, 2, 0, 0);

        $newUrl = 'https://drive.google.com/file/d/new/view';
        $this->actingAs($this->company)->postJson(route('hi.pp.penyedia.updaterevisi', $id), [
            'jenis_ajuan' => 1, 'link_gdrive_dokumen8' => $newUrl,
        ])->assertOk()->assertJsonPath('status', true);
        self::assertSame($newUrl, DB::table('etam_hi_pp_ajuan')->where('id', $id)->value('link_gdrive_dokumen8'));
        $this->assertState($id, 0, 0, 0);

        $this->verifyAdmin($id, 'revisi', 'Perbaiki lagi');
        $this->actingAs($this->company)->postJson(route('hi.pp.penyedia.updaterevisi', $id), [
            'jenis_ajuan' => 1, 'link_gdrive_dokumen8' => '',
        ])->assertOk()->assertJsonPath('status', true);
        self::assertNull(DB::table('etam_hi_pp_ajuan')->where('id', $id)->value('link_gdrive_dokumen8'));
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
        $this->actingAs($this->kasi)->postJson(route('hi.pp.kasibidang.verifikasi.submit', $id), [
            'type' => $type, 'keterangan' => $note,
            'batas_revisi' => $type === 'revisi' ? now()->addDay()->toDateString() : null,
        ])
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
            $table->string('email')->nullable();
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
        Schema::create('etam_pjk3_ajuan', function (Blueprint $table): void {
            $table->id();
            $table->integer('penyedia_id');
            $table->integer('status_verifikasi');
            $table->softDeletes();
        });
        Schema::create('etam_hi_pp_jenisajuan', function (Blueprint $table): void {
            $table->id();
            $table->string('nama');
        });
        Schema::create('etam_hi_pp_syaratdokumen', function (Blueprint $table): void {
            $table->id();
            $table->string('nama');
        });
        Schema::create('etam_hi_pp_dokunggahpenyedia', function (Blueprint $table): void {
            $table->id();
            $table->integer('ajuan_id');
            $table->integer('syaratdokumen_id');
            $table->text('path_dokumen')->nullable();
            $table->softDeletes();
        });
        Schema::create('etam_hi_pp_ajuan', function (Blueprint $table): void {
            $table->id();
            foreach (['jenis_ajuan', 'perusahaan_id', 'created_by', 'verifikasi_admin', 'verifikasi_kasi', 'verifikasi_kabid', 'verifikasi_admin_by', 'verifikasi_kasi_by', 'verifikasi_kabid_by', 'jumlah_pekerja_pusat', 'jumlah_pekerja_cabang', 'sistem_hub_kerja_tertentu', 'sistem_hub_kerja_tidak_tertentu'] as $column) {
                $table->integer($column)->nullable();
            }
            foreach (['nomor', 'tanggal', 'nama_serikat_pekerja', 'nomor_peserta_bpjs', 'upah_pekerja_bulanan_min', 'upah_pekerja_bulanan_max', 'upah_pekerja_harian_min', 'upah_pekerja_harian_max', 'link_gdrive_dokumen8', 'verifikasi_admin_at', 'verifikasi_kasi_at', 'verifikasi_kabid_at', 'keterangan_revisi_admin', 'keterangan_revisi_kasi', 'keterangan_revisi_kabid', 'batas_revisi', 'batas_revisi_perusahaan', 'dok_revisi_admin', 'dok_revisi_kasi', 'dok_final_konsep_pp', 'nomor_sk', 'tanggal_berlaku_pp_baru'] as $column) {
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
            $table->string('nama_modul')->nullable();
            $table->string('nama_table')->nullable();
            $table->string('kode_dokumen')->nullable();
            $table->integer('id_refrensi')->nullable();
            $table->integer('status')->nullable();
            $table->string('token_verifikasi')->nullable();
            $table->string('path_file_before')->nullable();
            $table->string('path_file_after')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }
}
