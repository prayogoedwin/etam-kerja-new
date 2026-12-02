<?php

namespace App\Http\Controllers\Pengawasan\Pjk3;

use App\Http\Controllers\Controller;
use App\Models\Pengawasan\K3\EtamPengawasanK3Jenis;
use App\Models\Pengawasan\K3\EtamPengawasanK3Kategori;
use App\Models\Pengawasan\Pjk3\EtamPjk3Suket;
use App\Models\Pengawasan\Pjk3\EtamPjk3SuketRiwayat;
use App\Models\Pengawasan\Pjk3\EtamPjk3SuketUji;
use App\Models\User;
use App\Services\Pengawasan\SuketDokumenTteService;
use App\Services\Pengawasan\SuketRiwayatService;
use App\Services\Tte\Handlers\SuketK3Handler;
use App\Services\Tte\TteQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\Facades\DataTables;
use ZipArchive;

class AdminSuketController extends Controller
{
    use ManagesPjk3Access;

    public function pengajuanIndex(Request $request)
    {
        abort_unless($this->canAccessSuketAdmin(), 403);

        if ($request->ajax()) {
            $query = $this->pengajuanQuery($request);

            return DataTables::of($query->latest())
                ->addIndexColumn()
                ->addColumn('pjk3', fn (EtamPjk3Suket $row) => $row->profilPjk3->name ?? '-')
                ->addColumn('perusahaan', fn (EtamPjk3Suket $row) => $row->profilPerusahaan->name ?? '-')
                ->addColumn('kategori_nama', fn (EtamPjk3Suket $row) => $row->kategori->nama ?? '-')
                ->addColumn('status_label', fn (EtamPjk3Suket $row) => $this->statusTimeline($row, true))
                ->addColumn('options', function (EtamPjk3Suket $row) {
                    return '<a href="'.route('pengawasan.suket.admin.show', $row->id).'" class="btn btn-info btn-sm">Detail</a>';
                })
                ->rawColumns(['status_label', 'options'])
                ->make(true);
        }

        return view('backend.pengawasan.pjk3.suket.admin-pengajuan-index', [
            'statusLabels' => EtamPjk3Suket::statusAdminFilterLabels(),
        ]);
    }

    public function exportZip(Request $request): BinaryFileResponse|StreamedResponse
    {
        abort_unless($this->canAccessSuketAdmin(), 403);

        $mode = (string) $request->input('mode', 'zip');
        if (! in_array($mode, ['excel', 'zip'], true)) {
            $mode = 'zip';
        }

        $rows = $this->pengajuanQuery($request)
            ->with(['profilPjk3:id,user_id,name', 'profilPerusahaan:id,user_id,name', 'kategori:id,nama,kode'])
            ->latest('id')
            ->get();

        $excelContent = $this->buildPengajuanExcelContent($rows);

        if ($mode === 'excel') {
            $filename = 'suket-k3-'.now()->format('Ymd-His').'.xls';

            return response()->streamDownload(function () use ($excelContent) {
                echo $excelContent;
            }, $filename, [
                'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            ]);
        }

        abort_unless(class_exists(ZipArchive::class), 500, 'Ekstensi ZipArchive tidak tersedia.');

        $tmp = tempnam(sys_get_temp_dir(), 'suketzip');
        $zip = new ZipArchive;
        abort_unless($zip->open($tmp, ZipArchive::OVERWRITE) === true, 500, 'Gagal membuat ZIP.');

        $zip->addFromString('data-suket.xls', $excelContent);

        $disk = Storage::disk('public');
        foreach ($rows as $row) {
            $folder = 'files/'.$row->id.'-'.Str::slug((string) ($row->profilPerusahaan->name ?? 'suket'));
            $links = [];
            foreach (EtamPjk3Suket::dokumenKeys() as $key => $label) {
                $item = $row->dokumen[$key] ?? null;
                if (! is_array($item) || empty($item['value'])) {
                    continue;
                }
                if (($item['tipe'] ?? null) === 'file' && $disk->exists($item['value'])) {
                    $basename = basename((string) $item['value']);
                    $zip->addFile($disk->path($item['value']), $folder.'/'.$key.'_'.$basename);
                } elseif (($item['tipe'] ?? null) === 'link') {
                    $links[] = $label.': '.$item['value'];
                }
            }
            if ($links !== []) {
                $zip->addFromString($folder.'/links.txt', implode("\n", $links)."\n");
            }
        }

        $zip->close();

        $filename = 'suket-k3-'.now()->format('Ymd-His').'.zip';

        return response()->download($tmp, $filename, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    public function terbitIndex(Request $request)
    {
        abort_unless($this->canAccessSuketAdmin(), 403);

        if ($request->ajax()) {
            $query = EtamPjk3Suket::query()
                ->with(['profilPjk3:id,user_id,name', 'profilPerusahaan:id,user_id,name', 'kategori:id,nama,kode'])
                ->where('status', '>=', EtamPjk3Suket::STATUS_DRAFT);

            if ($this->currentRoleName() === 'petugas-bidang') {
                $query->where('pengawas_id', Auth::id());
            }

            return DataTables::of($query->latest())
                ->addIndexColumn()
                ->addColumn('nomor', fn (EtamPjk3Suket $row) => $row->nomor_suket ?? '-')
                ->addColumn('pjk3', fn (EtamPjk3Suket $row) => $row->profilPjk3->name ?? '-')
                ->addColumn('perusahaan', fn (EtamPjk3Suket $row) => $row->profilPerusahaan->name ?? '-')
                ->addColumn('hasil', function (EtamPjk3Suket $row) {
                    if ($row->is_layak === null) {
                        return '-';
                    }

                    return (int) $row->is_layak === 1
                        ? '<span class="badge bg-success">Layak</span>'
                        : '<span class="badge bg-danger">Tidak layak</span>';
                })
                ->addColumn('status_label', fn (EtamPjk3Suket $row) => $this->statusTimeline($row, true))
                ->addColumn('options', function (EtamPjk3Suket $row) {
                    return '<a href="'.route('pengawasan.suket.admin.show', $row->id).'" class="btn btn-info btn-sm">Detail</a>';
                })
                ->rawColumns(['hasil', 'status_label', 'options'])
                ->make(true);
        }

        return view('backend.pengawasan.pjk3.suket.admin-terbit-index');
    }

    public function show(string $id)
    {
        abort_unless($this->canAccessSuketAdmin(), 403);
        $suket = $this->findVisible($id);

        $suket = $suket->load([
            'profilPjk3', 'profilPerusahaan', 'kategori', 'ahliK3Kategori', 'jenis',
            'pengawas', 'kasi', 'perangkat.jenis', 'perangkat.uji', 'riwayat.user',
        ]);

        return view('backend.pengawasan.pjk3.suket.admin-show', [
            'suket' => $suket,
            'lhppForm' => $this->lhppFormDefaults($suket),
            'kategoriList' => EtamPengawasanK3Kategori::query()->orderBy('nama')->get(['id', 'nama', 'kode']),
            'jenisList' => EtamPengawasanK3Jenis::query()->orderBy('nama')->get(['id', 'kategori_id', 'nama']),
            'dokumenKeys' => EtamPjk3Suket::dokumenKeys(),
            'daftarPengawas' => $this->daftarPengawasBidangDua(),
            'canDispo' => $this->canDisposisiSuket() && (int) $suket->status === EtamPjk3Suket::STATUS_DIAJUKAN,
            'canGantiPengawas' => $this->canDisposisiSuket()
                && (int) $suket->status > EtamPjk3Suket::STATUS_DIAJUKAN
                && (int) $suket->status < EtamPjk3Suket::STATUS_TTD_KADIS,
            'canAnalisis' => $this->isPengawasK3() && in_array((int) $suket->status, [EtamPjk3Suket::STATUS_DISPO, EtamPjk3Suket::STATUS_DRAFT], true)
                && ($this->currentRoleName() !== 'petugas-bidang' || (int) $suket->pengawas_id === (int) Auth::id()),
            'canAjukanKasi' => $this->canAjukanKeKasi() && (int) $suket->status === EtamPjk3Suket::STATUS_TTD_PENGAWAS,
            'canAjukanKabid' => $this->canAjukanKeKabid() && (int) $suket->status === EtamPjk3Suket::STATUS_KE_KASI,
            'canAccKabid' => $this->canAccKabidSuket() && (int) $suket->status === EtamPjk3Suket::STATUS_KE_KABID,
        ]);
    }

    public function file(string $id, string $key)
    {
        abort_unless($this->canAccessSuketAdmin(), 403);

        return $this->streamSuketDokumen($this->findVisible($id), $key);
    }

    public function disposisi(Request $request, string $id)
    {
        abort_unless($this->canDisposisiSuket(), 403);
        $suket = EtamPjk3Suket::findOrFail($id);
        $statusSekarang = (int) $suket->status;
        $adalahGanti = $statusSekarang > EtamPjk3Suket::STATUS_DIAJUKAN
            && $statusSekarang < EtamPjk3Suket::STATUS_TTD_KADIS;
        abort_unless(
            $statusSekarang === EtamPjk3Suket::STATUS_DIAJUKAN || $adalahGanti,
            422
        );

        $validator = Validator::make($request->all(), [
            'pengawas_id' => 'required|exists:users,id',
            'catatan_disposisi' => 'nullable|string|max:1000',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()]);
        }

        $pengawasId = (int) $request->pengawas_id;
        abort_unless(
            $this->daftarPengawasBidangDua()->contains(fn ($user) => (int) $user->id === $pengawasId),
            422
        );

        $pengawasLamaId = $suket->pengawas_id ? (int) $suket->pengawas_id : null;
        if ($adalahGanti && $pengawasLamaId === $pengawasId && $statusSekarang === EtamPjk3Suket::STATUS_DISPO) {
            return response()->json([
                'success' => false,
                'message' => 'Pengawas yang dipilih sama dengan pengawas saat ini.',
            ]);
        }

        $dari = $statusSekarang;
        $payload = [
            'pengawas_id' => $pengawasId,
            'kasi_id' => Auth::id(),
            'catatan_disposisi' => $request->catatan_disposisi,
            'status' => EtamPjk3Suket::STATUS_DISPO,
            'updated_by' => Auth::id(),
        ];
        if ($adalahGanti && $dari > EtamPjk3Suket::STATUS_DISPO) {
            $payload['ttd_pengawas_at'] = null;
        }

        DB::transaction(function () use ($suket, $payload, $adalahGanti, $dari, $pengawasLamaId, $pengawasId, $request) {
            $suket->update($payload);

            if ($adalahGanti) {
                app(TteQueue::class)->batalkanMenunggu('suket_k3', $suket->getTable(), (int) $suket->id);
                app(SuketRiwayatService::class)->catat(
                    $suket,
                    EtamPjk3SuketRiwayat::AKSI_GANTI_PENGAWAS,
                    $dari,
                    EtamPjk3Suket::STATUS_DISPO,
                    $request->catatan_disposisi ?: 'Pengawas diganti; status kembali ke disposisi.',
                    null,
                    [
                        'pengawas_lama_id' => $pengawasLamaId,
                        'pengawas_baru_id' => $pengawasId,
                    ],
                );

                return;
            }

            app(SuketRiwayatService::class)->catat(
                $suket,
                EtamPjk3SuketRiwayat::AKSI_DISPOSISI,
                $dari,
                EtamPjk3Suket::STATUS_DISPO,
                $request->catatan_disposisi,
            );
        });

        return response()->json([
            'success' => true,
            'message' => $adalahGanti
                ? 'Pengawas diganti. Status kembali ke disposisi; riwayat tetap tersimpan.'
                : 'Disposisi ke pengawas berhasil.',
        ]);
    }

    public function analisis(Request $request, string $id)
    {
        abort_unless($this->isPengawasK3(), 403);
        $suket = $this->findVisible($id);
        abort_unless(in_array((int) $suket->status, [EtamPjk3Suket::STATUS_DISPO, EtamPjk3Suket::STATUS_DRAFT], true), 422);

        $hasilUji = EtamPjk3SuketUji::HASIL_LAYAK.','.EtamPjk3SuketUji::HASIL_TIDAK_LAYAK;
        $validator = Validator::make($request->all(), [
            'tanggal_pemeriksaan' => 'required|date',
            'ahli_k3_kategori_id' => 'required|exists:etam_pengawasan_k3_kategori,id',
            'tempat_pengujian' => 'nullable|string|max:255',
            'nomor_surat_permohonan' => 'nullable|string|max:120',
            'nama_pengurus' => 'required|string|max:255',
            'jenis_usaha' => 'nullable|string|max:255',
            'jumlah_pekerja' => 'nullable|integer|min:0',
            'nomor_wlkp' => 'nullable|string|max:100',
            'nomor_unit' => 'nullable|string|max:100',
            'nomor_seri' => 'nullable|string|max:100',
            'pabrik' => 'nullable|string|max:255',
            'model' => 'nullable|string|max:255',
            'negara_pembuat' => 'nullable|string|max:100',
            'tahun_pasang' => 'nullable|integer|min:1900|max:2100',
            'nomor_lhpp_pjk3' => 'required|string|max:120',
            'dasar_hukum' => 'nullable|string',
            'perangkat' => 'required|array|min:1',
            'perangkat.*.jenis_id' => 'nullable|exists:etam_pengawasan_k3_jenis,id',
            'perangkat.*.nama' => 'nullable|string|max:255',
            'perangkat.*.merk' => 'nullable|string|max:255',
            'perangkat.*.jumlah' => 'nullable|string|max:50',
            'perangkat.*.lokasi' => 'nullable|string|max:255',
            'perangkat.*.is_layak' => 'nullable|in:0,1',
            'perangkat.*.narasi_uji' => 'nullable|string',
            'perangkat.*.hasil_analisis' => 'nullable|string',
            'perangkat.*.rekomendasi' => 'nullable|string',
            'uji' => 'nullable|array',
            'uji.*.perangkat_index' => 'nullable|integer|min:0',
            'uji.*.item' => 'nullable|string|max:255',
            'uji.*.status' => 'nullable|in:'.EtamPjk3SuketUji::STATUS_MEMENUHI.','.EtamPjk3SuketUji::STATUS_TIDAK_MEMENUHI,
            'uji.*.hasil' => 'nullable|in:'.$hasilUji,
            'perangkat.*.uji' => 'nullable|array',
            'perangkat.*.uji.*.item' => 'nullable|string|max:255',
            'perangkat.*.uji.*.status' => 'nullable|in:'.EtamPjk3SuketUji::STATUS_MEMENUHI.','.EtamPjk3SuketUji::STATUS_TIDAK_MEMENUHI,
            'perangkat.*.uji.*.hasil' => 'nullable|in:'.$hasilUji,
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()]);
        }

        $perangkat = $this->gabungkanUjiKePerangkat((array) $request->input('perangkat', []), (array) $request->input('uji', []));
        if ($perangkat === []) {
            return response()->json([
                'success' => false,
                'errors' => ['perangkat' => ['Isi minimal satu objek pengujian (jenis perangkat).']],
            ]);
        }

        foreach ($perangkat as $i => $row) {
            if (! array_key_exists('is_layak', $row) || $row['is_layak'] === null || $row['is_layak'] === '') {
                return response()->json([
                    'success' => false,
                    'errors' => ['perangkat.'.$i.'.is_layak' => ['Hasil layak/tidak layak wajib diisi untuk setiap objek.']],
                ]);
            }
            if (trim((string) ($row['hasil_analisis'] ?? '')) === '') {
                return response()->json([
                    'success' => false,
                    'errors' => ['perangkat.'.$i.'.hasil_analisis' => ['Uraian kesimpulan wajib diisi untuk setiap objek.']],
                ]);
            }
        }

        $layakCount = collect($perangkat)->where('is_layak', 1)->count();
        $tidakCount = collect($perangkat)->where('is_layak', 0)->count();
        $totalObjek = count($perangkat);
        $isLayak = $tidakCount === 0 && $layakCount > 0 ? 1 : 0;
        $rekap = $totalObjek.' objek: '.$layakCount.' layak, '.$tidakCount.' tidak layak';
        $hasilGabungan = collect($perangkat)
            ->map(fn (array $row, int $i) => ($i + 1).'. '.trim((string) ($row['nama'] ?? 'Objek')).': '.trim((string) ($row['hasil_analisis'] ?? '')))
            ->implode("\n");
        $rekomendasiGabungan = collect($perangkat)
            ->map(function (array $row, int $i) {
                $teks = trim((string) ($row['rekomendasi'] ?? ''));

                return $teks !== '' ? ($i + 1).'. '.trim((string) ($row['nama'] ?? 'Objek')).': '.$teks : null;
            })
            ->filter()
            ->implode("\n");

        $nomor = $suket->nomor_suket;
        if (! $nomor) {
            $nomor = $this->nextNomorSuket((int) $suket->kategori_id);
        }

        $kategoriAhli = EtamPengawasanK3Kategori::query()->findOrFail((int) $request->ahli_k3_kategori_id);

        DB::transaction(function () use ($request, $suket, $nomor, $kategoriAhli, $perangkat, $isLayak, $rekap, $hasilGabungan, $rekomendasiGabungan) {
            $dari = (int) $suket->status;
            $lhpp = $this->collectLhpp($request, $kategoriAhli->nama);
            $lhpp['kesimpulan_keseluruhan'] = $rekap;
            $suket->update([
                'tanggal_pemeriksaan' => $request->tanggal_pemeriksaan,
                'is_layak' => $isLayak,
                'hasil_analisis' => $hasilGabungan !== '' ? $hasilGabungan : $rekap,
                'rekomendasi' => $rekomendasiGabungan !== '' ? $rekomendasiGabungan : null,
                'ahli_k3_kategori_id' => $kategoriAhli->id,
                'lhpp' => $lhpp,
                'nomor_suket' => $nomor,
                'status' => EtamPjk3Suket::STATUS_DRAFT,
                'updated_by' => Auth::id(),
            ]);
            $suket->sinkronkanPerangkatDanUji($perangkat);
            app(SuketRiwayatService::class)->catat(
                $suket,
                EtamPjk3SuketRiwayat::AKSI_ANALISIS,
                $dari,
                EtamPjk3Suket::STATUS_DRAFT,
                'LHA diisi dan diajukan ke antrean TTE pengawas',
            );
        });

        app(SuketK3Handler::class)->ajukanPengawas($suket->fresh(['perangkat']));

        return response()->json([
            'success' => true,
            'message' => 'Hasil analisis disimpan. LHA (1) dan Suket ('.count($perangkat).') masuk antrean TTE Anda.',
        ]);
    }

    public function ajukanKasi(Request $request, string $id)
    {
        abort_unless($this->canAjukanKeKasi(), 403);
        $suket = $this->findVisible($id);
        abort_unless((int) $suket->status === EtamPjk3Suket::STATUS_TTD_PENGAWAS, 422);

        $catatan = trim((string) $request->input('catatan', ''));
        $dari = (int) $suket->status;
        $suket->update([
            'status' => EtamPjk3Suket::STATUS_KE_KASI,
            'updated_by' => Auth::id(),
        ]);
        app(SuketRiwayatService::class)->catat(
            $suket,
            EtamPjk3SuketRiwayat::AKSI_AJUKAN_KASI,
            $dari,
            EtamPjk3Suket::STATUS_KE_KASI,
            $catatan !== '' ? $catatan : 'Diajukan ke Kepala Seksi',
        );

        return response()->json(['success' => true, 'message' => 'Berhasil diajukan ke Kasi.']);
    }

    public function ajukanKabid(Request $request, string $id)
    {
        abort_unless($this->canAjukanKeKabid(), 403);
        $suket = $this->findVisible($id);
        abort_unless((int) $suket->status === EtamPjk3Suket::STATUS_KE_KASI, 422);

        $catatan = trim((string) $request->input('catatan', ''));
        $dari = (int) $suket->status;
        $suket->update([
            'status' => EtamPjk3Suket::STATUS_KE_KABID,
            'updated_by' => Auth::id(),
        ]);
        app(SuketRiwayatService::class)->catat(
            $suket,
            EtamPjk3SuketRiwayat::AKSI_AJUKAN_KABID,
            $dari,
            EtamPjk3Suket::STATUS_KE_KABID,
            $catatan !== '' ? $catatan : 'Diajukan ke Kepala Bidang',
        );

        return response()->json(['success' => true, 'message' => 'Berhasil diajukan ke Kabid.']);
    }

    public function accKabid(Request $request, string $id)
    {
        abort_unless($this->canAccKabidSuket(), 403);
        $suket = $this->findVisible($id);
        abort_unless((int) $suket->status === EtamPjk3Suket::STATUS_KE_KABID, 422);

        $catatan = trim((string) $request->input('catatan', ''));
        $dari = (int) $suket->status;
        $suket->update([
            'status' => EtamPjk3Suket::STATUS_ACC_KABID,
            'updated_by' => Auth::id(),
        ]);
        app(SuketRiwayatService::class)->catat(
            $suket,
            EtamPjk3SuketRiwayat::AKSI_ACC_KABID,
            $dari,
            EtamPjk3Suket::STATUS_ACC_KABID,
            $catatan !== '' ? $catatan : 'ACC Kabid — antrean TTE Kepala Dinas dibuat',
        );

        app(SuketK3Handler::class)->ajukanKadisSetelahAccKabid($suket->fresh());

        return response()->json([
            'success' => true,
            'message' => 'ACC Kabid berhasil. LHA dan Suket masuk antrean TTE Kepala Dinas.',
        ]);
    }

    public function cetakLhpp(string $id)
    {
        return $this->cetakDokumen($id, EtamPjk3Suket::TTE_DOK_LHPP);
    }

    public function cetakSuket(string $id, ?string $perangkatId = null)
    {
        $suket = $this->cetakContext($id);
        $kodeDokumen = $this->resolveKodeDokumenSuket($suket, $perangkatId);

        return $this->cetakDokumen($id, $kodeDokumen);
    }

    public function previewDraft(string $id, string $dok, ?string $perangkatId = null)
    {
        $suket = $this->cetakContext($id);
        $kodeDokumen = $this->kodeDokumenDariParam($dok, $suket, $perangkatId);

        return $this->renderCetakHtml($suket, $kodeDokumen, tampilDraft: true);
    }

    public function previewDs(string $id, string $dok, ?string $perangkatId = null)
    {
        abort_unless($this->canAccessSuketAdmin(), 403);

        $suket = $this->cetakContext($id);
        $kodeDokumen = $this->kodeDokumenDariParam($dok, $suket, $perangkatId);
        $pdf = app(SuketDokumenTteService::class)->pdfUntukDs($suket, $kodeDokumen);
        $nama = EtamPjk3Suket::isKodeDokumenSuket($kodeDokumen)
            ? 'preview-ds-suket-'.$suket->id.($perangkatId ? '-'.$perangkatId : '').'.pdf'
            : 'preview-ds-lha-'.$suket->id.'.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$nama.'"',
        ]);
    }

    private function cetakDokumen(string $id, string $kodeDokumen)
    {
        $suket = $this->cetakContext($id);
        $admin = $this->canAccessSuketAdmin();
        $pakaiAsli = $admin || ! $suket->isDraft();
        if ($pakaiAsli) {
            $path = app(SuketDokumenTteService::class)->pathBerkasTte($suket, $kodeDokumen);
            if ($path) {
                $nama = EtamPjk3Suket::isKodeDokumenSuket($kodeDokumen)
                    ? 'suket-k3-'.$suket->id.'.pdf'
                    : 'lha-k3-'.$suket->id.'.pdf';

                return response(Storage::disk('local')->get($path), 200, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="'.$nama.'"',
                ]);
            }
        }

        return $this->renderCetakHtml(
            $suket,
            $kodeDokumen,
            tampilDraft: ! $admin && $suket->isDraft(),
        );
    }

    private function kodeDokumenDariParam(string $dok, EtamPjk3Suket $suket, ?string $perangkatId = null): string
    {
        $dok = strtolower(trim($dok));
        if (in_array($dok, ['lha', 'lhpp'], true)) {
            return EtamPjk3Suket::TTE_DOK_LHPP;
        }
        if ($dok === 'suket' || str_starts_with($dok, 'suket-')) {
            if (str_starts_with($dok, 'suket-')) {
                return $dok;
            }

            return $this->resolveKodeDokumenSuket($suket, $perangkatId);
        }

        abort(404);
    }

    private function resolveKodeDokumenSuket(EtamPjk3Suket $suket, ?string $perangkatId = null): string
    {
        $suket->loadMissing('perangkat');
        if ($perangkatId) {
            $id = (int) $perangkatId;
            abort_unless($suket->perangkat->contains('id', $id), 404);

            return EtamPjk3Suket::kodeDokumenSuket($id);
        }

        if ($suket->perangkat->count() === 1) {
            return EtamPjk3Suket::kodeDokumenSuket((int) $suket->perangkat->first()->id);
        }

        if ($suket->perangkat->isNotEmpty()) {
            return EtamPjk3Suket::kodeDokumenSuket((int) $suket->perangkat->first()->id);
        }

        return EtamPjk3Suket::TTE_DOK_SUKET;
    }

    private function renderCetakHtml(EtamPjk3Suket $suket, string $kodeDokumen, bool $tampilDraft)
    {
        $view = EtamPjk3Suket::isKodeDokumenSuket($kodeDokumen)
            ? 'backend.pengawasan.pjk3.suket.cetak-suket'
            : 'backend.pengawasan.pjk3.suket.cetak-lhpp';

        $suket->loadMissing(['pengawas.admin', 'perangkat.jenis', 'perangkat.uji']);
        $kadisId = User::idKepalaDinas();
        $kadis = $kadisId
            ? User::query()->with('admin')->find($kadisId)
            : null;
        $fokusPerangkat = null;
        $perangkatId = EtamPjk3Suket::perangkatIdDariKodeDokumen($kodeDokumen);
        if ($perangkatId) {
            $fokusPerangkat = $suket->perangkat->firstWhere('id', $perangkatId);
        }

        return view($view, [
            'suket' => $suket,
            'fokusPerangkat' => $fokusPerangkat,
            'untukDs' => false,
            'tampilDraft' => $tampilDraft,
            'logoBsre' => asset('assets/etam_be/images/logo/logo_bsre.png'),
            'logoKaltim' => asset('assets/etam_fe/images/logo/logo_kaltim.png'),
            'bsreTeks' => SuketDokumenTteService::BSRE_TEKS,
            'kadis' => $kadis,
            'slotTte' => 'pengawas',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function lhppFormDefaults(EtamPjk3Suket $suket): array
    {
        $profil = $suket->profilPerusahaan;
        $jenisUsaha = $suket->nilaiLhpp('jenis_usaha');
        if ($jenisUsaha === '' && $profil?->jenis_perusahaan) {
            $jenisUsaha = function_exists('getFullCompanyType')
                ? (string) getFullCompanyType($profil->jenis_perusahaan)
                : (string) $profil->jenis_perusahaan;
        }

        return [
            'ahli_k3_kategori_id' => $suket->ahli_k3_kategori_id ?: $suket->kategori_id,
            'dasar_hukum' => $suket->nilaiLhpp('dasar_hukum'),
            'tempat_pengujian' => $suket->nilaiLhpp('tempat_pengujian') ?: (string) $suket->lokasi_alat,
            'nomor_surat_permohonan' => $suket->nilaiLhpp('nomor_surat_permohonan'),
            'nama_pengurus' => $suket->nilaiLhpp('nama_pengurus'),
            'jenis_usaha' => $jenisUsaha,
            'jumlah_pekerja' => $suket->nilaiLhpp('jumlah_pekerja'),
            'nomor_wlkp' => $suket->nilaiLhpp('nomor_wlkp'),
            'nomor_unit' => $suket->nilaiLhpp('nomor_unit'),
            'nomor_seri' => $suket->nilaiLhpp('nomor_seri'),
            'pabrik' => $suket->nilaiLhpp('pabrik'),
            'model' => $suket->nilaiLhpp('model'),
            'negara_pembuat' => $suket->nilaiLhpp('negara_pembuat'),
            'tahun_pasang' => $suket->nilaiLhpp('tahun_pasang'),
            'nomor_lhpp_pjk3' => $suket->nilaiLhpp('nomor_lhpp_pjk3'),
            'kesimpulan_keseluruhan' => $suket->nilaiLhpp('kesimpulan_keseluruhan') ?: $suket->rekapHasilPengujian(),
            'perangkat' => $this->perangkatFormDefaults($suket),
            'uji' => $this->ujiFormDefaults($suket),
        ];
    }

    /**
     * @param  array<int|string, mixed>  $perangkat
     * @param  array<int, mixed>  $uji
     * @return array<int, array<string, mixed>>
     */
    private function gabungkanUjiKePerangkat(array $perangkat, array $uji): array
    {
        foreach ($uji as $row) {
            if (! is_array($row)) {
                continue;
            }
            $index = $row['perangkat_index'] ?? null;
            if ($index === null || $index === '' || ! array_key_exists((int) $index, $perangkat)) {
                continue;
            }
            $perangkat[(int) $index]['uji'][] = $row;
        }

        return array_values(array_filter($perangkat, function ($row) {
            return is_array($row) && (int) ($row['jenis_id'] ?? 0) > 0;
        }));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function perangkatFormDefaults(EtamPjk3Suket $suket): array
    {
        if ($suket->perangkat->isNotEmpty()) {
            return $suket->perangkat->map(function ($row) {
                $uji = $row->uji->map(fn ($item) => [
                    'item' => $item->item,
                    'status' => $item->status,
                    'hasil' => $this->normalisasiHasilUji($item->hasil),
                ])->all();

                return [
                    'jenis_id' => $row->jenis_id,
                    'nama' => $row->nama,
                    'merk' => $row->merk,
                    'jumlah' => $row->jumlah,
                    'lokasi' => $row->lokasi,
                    'is_layak' => $row->is_layak,
                    'narasi_uji' => $row->narasi_uji,
                    'hasil_analisis' => $row->hasil_analisis,
                    'rekomendasi' => $row->rekomendasi,
                    'uji' => $uji !== [] ? $uji : [['item' => '', 'status' => '', 'hasil' => '']],
                ];
            })->all();
        }

        $legacy = $suket->nilaiLhpp('data_teknis', []);
        if (is_array($legacy) && $legacy !== []) {
            $ujiLegacy = $suket->nilaiLhpp('item_uji', []);

            return collect($legacy)->values()->map(function (array $row, int $i) use ($suket, $ujiLegacy) {
                $ujiRaw = $i === 0 && is_array($ujiLegacy) && $ujiLegacy !== []
                    ? $ujiLegacy
                    : [['item' => '', 'status' => '', 'hasil' => '']];
                $uji = collect($ujiRaw)->map(fn ($item) => [
                    'item' => is_array($item) ? ($item['item'] ?? '') : '',
                    'status' => is_array($item) ? ($item['status'] ?? '') : '',
                    'hasil' => $this->normalisasiHasilUji(is_array($item) ? ($item['hasil'] ?? '') : ''),
                ])->all();

                return [
                    'jenis_id' => $suket->jenis_id,
                    'nama' => $row['nama'] ?? '',
                    'merk' => $row['merk'] ?? '',
                    'jumlah' => $row['jumlah'] ?? '',
                    'lokasi' => $row['lokasi'] ?? '',
                    'is_layak' => $suket->is_layak,
                    'narasi_uji' => $i === 0 ? $suket->nilaiLhpp('narasi_uji') : '',
                    'hasil_analisis' => $i === 0 ? $suket->hasil_analisis : '',
                    'rekomendasi' => $i === 0 ? $suket->rekomendasi : '',
                    'uji' => $uji,
                ];
            })->all();
        }

        return [[
            'jenis_id' => $suket->jenis_id,
            'nama' => $suket->jenis?->nama ?: (string) $suket->nama_alat,
            'merk' => '',
            'jumlah' => $suket->jumlah_unit ? (string) $suket->jumlah_unit : '',
            'lokasi' => (string) $suket->lokasi_alat,
            'is_layak' => $suket->is_layak,
            'narasi_uji' => $suket->nilaiLhpp('narasi_uji'),
            'hasil_analisis' => $suket->hasil_analisis,
            'rekomendasi' => $suket->rekomendasi,
            'uji' => [],
        ]];
    }

    private function normalisasiHasilUji(mixed $hasil): string
    {
        $nilai = trim((string) $hasil);
        if ($nilai === '') {
            return '';
        }
        if (in_array($nilai, [EtamPjk3SuketUji::HASIL_LAYAK, EtamPjk3SuketUji::HASIL_TIDAK_LAYAK], true)) {
            return $nilai;
        }

        return match (strtolower($nilai)) {
            'layak', '1', 'memenuhi' => EtamPjk3SuketUji::HASIL_LAYAK,
            'tidak layak', 'tidak_layak', '0', 'tidak memenuhi', 'tidak_memenuhi' => EtamPjk3SuketUji::HASIL_TIDAK_LAYAK,
            default => '',
        };
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function ujiFormDefaults(EtamPjk3Suket $suket): array
    {
        $uji = [];
        foreach ($suket->perangkat as $i => $alat) {
            foreach ($alat->uji as $item) {
                $uji[] = [
                    'perangkat_index' => $i,
                    'item' => $item->item,
                    'status' => $item->status,
                    'hasil' => $item->hasil,
                ];
            }
        }

        $legacy = $suket->nilaiLhpp('item_uji', []);
        if ($uji === [] && is_array($legacy) && $legacy !== []) {
            foreach ($legacy as $row) {
                $uji[] = [
                    'perangkat_index' => 0,
                    'item' => $row['item'] ?? '',
                    'status' => $row['status'] ?? '',
                    'hasil' => $row['hasil'] ?? '',
                ];
            }
        }

        $perangkatCount = max(1, count($this->perangkatFormDefaults($suket)));
        $tercover = collect($uji)->pluck('perangkat_index')->map(fn ($v) => (int) $v)->unique();
        for ($i = 0; $i < $perangkatCount; $i++) {
            if (! $tercover->contains($i)) {
                $uji[] = [
                    'perangkat_index' => $i,
                    'item' => '',
                    'status' => '',
                    'hasil' => '',
                ];
            }
        }

        usort($uji, function (array $a, array $b): int {
            return ((int) ($a['perangkat_index'] ?? 0)) <=> ((int) ($b['perangkat_index'] ?? 0));
        });

        return $uji;
    }

    /**
     * @return array<string, mixed>
     */
    private function collectLhpp(Request $request, string $namaBidangAhli): array
    {
        return [
            'ahli_k3_bidang' => $namaBidangAhli,
            'dasar_hukum' => trim((string) $request->input('dasar_hukum')),
            'tempat_pengujian' => trim((string) $request->input('tempat_pengujian')),
            'nomor_surat_permohonan' => trim((string) $request->input('nomor_surat_permohonan')),
            'nama_pengurus' => trim((string) $request->input('nama_pengurus')),
            'jenis_usaha' => trim((string) $request->input('jenis_usaha')),
            'jumlah_pekerja' => $request->filled('jumlah_pekerja') ? (int) $request->input('jumlah_pekerja') : null,
            'nomor_wlkp' => trim((string) $request->input('nomor_wlkp')),
            'nomor_unit' => trim((string) $request->input('nomor_unit')),
            'nomor_seri' => trim((string) $request->input('nomor_seri')),
            'pabrik' => trim((string) $request->input('pabrik')),
            'model' => trim((string) $request->input('model')),
            'negara_pembuat' => trim((string) $request->input('negara_pembuat')),
            'tahun_pasang' => $request->filled('tahun_pasang') ? (int) $request->input('tahun_pasang') : null,
            'nomor_lhpp_pjk3' => trim((string) $request->input('nomor_lhpp_pjk3')),
        ];
    }

    private function cetakContext(string $id): EtamPjk3Suket
    {
        $suket = EtamPjk3Suket::with([
            'profilPjk3', 'profilPerusahaan', 'kategori', 'ahliK3Kategori', 'jenis',
            'pengawas', 'perangkat.jenis', 'perangkat.uji',
        ])->findOrFail($id);
        abort_unless((int) $suket->status >= EtamPjk3Suket::STATUS_DRAFT, 404);

        $userId = (int) Auth::id();
        $ok = $this->canAccessSuketAdmin()
            || $userId === (int) $suket->pjk3_penyedia_id
            || $userId === (int) $suket->perusahaan_id;
        abort_unless($ok, 403);

        return $suket;
    }

    private function findVisible(string $id): EtamPjk3Suket
    {
        $query = EtamPjk3Suket::query();
        if ($this->currentRoleName() === 'petugas-bidang') {
            $query->where('pengawas_id', Auth::id());
        }

        return $query->findOrFail($id);
    }

    private function pengajuanQuery(Request $request): Builder
    {
        $query = EtamPjk3Suket::query()
            ->with(['profilPjk3:id,user_id,name', 'profilPerusahaan:id,user_id,name', 'kategori:id,nama,kode']);

        if ($this->currentRoleName() === 'petugas-bidang') {
            $query->where('pengawas_id', Auth::id());
        }

        $this->applyPengajuanFilters($query, $request);

        return $query;
    }

    private function applyPengajuanFilters(Builder $query, Request $request): void
    {
        if ($request->filled('filter_status') && $request->input('filter_status') !== '') {
            $status = (int) $request->input('filter_status');
            if (array_key_exists($status, EtamPjk3Suket::statusAdminFilterLabels())) {
                $query->where('status', $status);
            }
        }

        if ($request->filled('tanggal_start')) {
            $query->whereDate('created_at', '>=', $request->input('tanggal_start'));
        }

        if ($request->filled('tanggal_end')) {
            $query->whereDate('created_at', '<=', $request->input('tanggal_end'));
        }
    }

    /**
     * @param  Collection<int, EtamPjk3Suket>  $rows
     */
    private function buildPengajuanExcelContent($rows): string
    {
        $statusLabels = EtamPjk3Suket::statusAdminFilterLabels();
        $hasilLabels = [1 => 'Layak', 0 => 'Tidak layak'];
        $csv = fopen('php://temp', 'r+');
        fwrite($csv, "\xEF\xBB\xBF");
        fputcsv($csv, [
            'No',
            'ID',
            'Tanggal Ajuan',
            'PJK3',
            'Perusahaan Diuji',
            'Kategori',
            'Status',
            'Hasil',
            'Nomor Suket',
            'Tanggal Pemeriksaan',
        ], ';');

        foreach ($rows as $index => $row) {
            fputcsv($csv, [
                $index + 1,
                $row->id,
                optional($row->created_at)->format('d-m-Y H:i') ?? '',
                $row->profilPjk3->name ?? '',
                $row->profilPerusahaan->name ?? '',
                $row->kategori->nama ?? '',
                $statusLabels[(int) $row->status] ?? ((string) $row->status),
                $row->is_layak === null ? '-' : ($hasilLabels[(int) $row->is_layak] ?? '-'),
                $row->nomor_suket ?? '',
                optional($row->tanggal_pemeriksaan)->format('d-m-Y') ?? '',
            ], ';');
        }

        rewind($csv);
        $content = stream_get_contents($csv) ?: '';
        fclose($csv);

        return $content;
    }

    private function statusTimeline(EtamPjk3Suket $row, bool $admin): string
    {
        return view('backend.pengawasan.pjk3.suket._timeline', [
            'suket' => $row,
            'admin' => $admin,
            'compact' => true,
        ])->render();
    }
}
