<?php

namespace App\Http\Controllers\BLK;

use App\Http\Controllers\Controller;
use App\Models\BLK\EtamBlkPelatihan;
use App\Models\BLK\EtamBlkPelatihanPeserta;
use App\Models\BLK\EtamBlkPelatihanPesertaPerusahaan;
use App\Models\Lamaran;
use App\Models\Progress;
use App\Models\UserPencari;
use App\Models\UserPenyedia;
use App\Services\Blk\BlkFormAnswerService;
use App\Services\Blk\BlkSertifikatKelulusanService;
use App\Services\Tte\TteQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\Facades\DataTables;
use ZipArchive;

class PesertaController extends Controller
{
    use ManagesBlkAccess;

    public function index(Request $request, string $pelatihanId)
    {
        if (! $this->canCreatePelatihan()) {
            abort(403);
        }

        $pelatihan = EtamBlkPelatihan::with(['wawancaraForm:id,nama', 'pretestForm:id,nama', 'cbtForm:id,nama'])->findOrFail($pelatihanId);
        if (! $this->canAccessBlk((int) $pelatihan->blk_id)) {
            abort(403);
        }

        if ($request->ajax()) {
            $cbtScores = app(BlkFormAnswerService::class)->cbtScoreLabels($pelatihan);

            if ((int) $pelatihan->pelatihan_untuk === EtamBlkPelatihan::UNTUK_PENYEDIA) {
                $datas = EtamBlkPelatihanPesertaPerusahaan::query()
                    ->where('blk_pelatihan_id', $pelatihan->id)
                    ->select('id', 'name', 'nib', 'email', 'hp', 'alamat', 'status_pendaftaran', 'hasil_wawancara', 'alasan_status');
                $this->applyStatusFilter($datas, $request);

                return DataTables::of($datas)
                    ->addIndexColumn()
                    ->addColumn('identitas', function (EtamBlkPelatihanPesertaPerusahaan $data) {
                        return $data->nib ?? '-';
                    })
                    ->addColumn('status_label', function (EtamBlkPelatihanPesertaPerusahaan $data) {
                        return $this->statusBadge((int) $data->status_pendaftaran);
                    })
                    ->addColumn('hasil_cbt', function (EtamBlkPelatihanPesertaPerusahaan $data) use ($cbtScores) {
                        return $cbtScores[(int) $data->id] ?? '-';
                    })
                    ->addColumn('hasil_wawancara_label', function (EtamBlkPelatihanPesertaPerusahaan $data) {
                        return EtamBlkPelatihanPeserta::hasilWawancaraBadge($data->hasil_wawancara);
                    })
                    ->addColumn('options', function (EtamBlkPelatihanPesertaPerusahaan $data) use ($pelatihan) {
                        return $this->pesertaOptionButtons($pelatihan, $data);
                    })
                    ->rawColumns(['status_label', 'hasil_wawancara_label', 'options'])
                    ->make(true);
            }

            $datas = EtamBlkPelatihanPeserta::query()
                ->where('blk_pelatihan_id', $pelatihan->id)
                ->select('id', 'name', 'ktp', 'email', 'hp', 'alamat', 'status_pendaftaran', 'hasil_wawancara', 'status_ttd', 'alasan_status', 'nomor_sertifikat');
            $this->applyStatusFilter($datas, $request);

            return DataTables::of($datas)
                ->addIndexColumn()
                ->addColumn('checkbox', function (EtamBlkPelatihanPeserta $data) {
                    if (! $this->canAjukanTtd($data)) {
                        return '';
                    }

                    return '<input type="checkbox" class="peserta-check" value="'.$data->id.'">';
                })
                ->addColumn('identitas', function (EtamBlkPelatihanPeserta $data) {
                    return $data->ktp ?? '-';
                })
                ->addColumn('status_label', function (EtamBlkPelatihanPeserta $data) {
                    return $this->statusBadge((int) $data->status_pendaftaran);
                })
                ->addColumn('hasil_cbt', function (EtamBlkPelatihanPeserta $data) use ($cbtScores) {
                    return $cbtScores[(int) $data->id] ?? '-';
                })
                ->addColumn('hasil_wawancara_label', function (EtamBlkPelatihanPeserta $data) {
                    return EtamBlkPelatihanPeserta::hasilWawancaraBadge($data->hasil_wawancara);
                })
                ->addColumn('status_ttd_label', function (EtamBlkPelatihanPeserta $data) use ($pelatihan) {
                    $html = EtamBlkPelatihanPeserta::statusTtdBadge((int) $data->status_ttd);
                    $tombolUnduh = $data->tombolUnduhBerkas('blk.pelatihan.peserta.unduh', [
                        'id' => $pelatihan->id,
                        'pesertaId' => $data->id,
                    ]);
                    if ($tombolUnduh !== '') {
                        $html .= '<div class="mt-1">'.$tombolUnduh.'</div>';
                    }

                    return $html;
                })
                ->addColumn('options', function (EtamBlkPelatihanPeserta $data) use ($pelatihan) {
                    return $this->pesertaOptionButtons($pelatihan, $data);
                })
                ->rawColumns(['checkbox', 'status_label', 'hasil_wawancara_label', 'status_ttd_label', 'options'])
                ->make(true);
        }

        $statusLabels = EtamBlkPelatihanPeserta::statusLabels();
        $isPencari = (int) $pelatihan->pelatihan_untuk === EtamBlkPelatihan::UNTUK_PENCARI;

        return view('backend.blk.pelatihan.peserta', compact('pelatihan', 'statusLabels', 'isPencari'));
    }

    public function exportExcel(Request $request, string $pelatihanId): StreamedResponse
    {
        if (! $this->canCreatePelatihan()) {
            abort(403);
        }

        $pelatihan = EtamBlkPelatihan::findOrFail($pelatihanId);
        if (! $this->canAccessBlk((int) $pelatihan->blk_id)) {
            abort(403);
        }

        $isPencari = (int) $pelatihan->pelatihan_untuk === EtamBlkPelatihan::UNTUK_PENCARI;
        $rows = $this->pesertaExportRows($pelatihan, $request);
        $filename = $this->pesertaExportBasename($pelatihan, $request).'.xls';
        $excelContent = $this->buildPesertaExcelContent($rows, $isPencari, $pelatihan);

        return response()->streamDownload(function () use ($excelContent) {
            echo $excelContent;
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    public function exportZip(Request $request, string $pelatihanId, BlkSertifikatKelulusanService $sertifikatService): BinaryFileResponse
    {
        if (! $this->canCreatePelatihan()) {
            abort(403);
        }

        $pelatihan = EtamBlkPelatihan::findOrFail($pelatihanId);
        if (! $this->canAccessBlk((int) $pelatihan->blk_id)) {
            abort(403);
        }

        abort_unless((int) $pelatihan->pelatihan_untuk === EtamBlkPelatihan::UNTUK_PENCARI, 404);
        abort_unless(class_exists(ZipArchive::class), 500, 'Ekstensi ZipArchive tidak tersedia.');

        /** @var Collection<int, EtamBlkPelatihanPeserta> $rows */
        $rows = $this->pesertaExportRows($pelatihan, $request);
        $excelContent = $this->buildPesertaExcelContent($rows, true, $pelatihan);
        $basename = $this->pesertaExportBasename($pelatihan, $request);

        $tmp = tempnam(sys_get_temp_dir(), 'blkpesertazip');
        $zip = new ZipArchive;
        abort_unless($zip->open($tmp, ZipArchive::OVERWRITE) === true, 500, 'Gagal membuat ZIP.');

        $zip->addFromString('data-peserta.xls', $excelContent);

        $disk = Storage::disk('local');
        $missing = [];

        foreach ($rows as $row) {
            $folder = 'files/'.$row->id.'-'.Str::slug((string) ($row->name ?: 'peserta'));
            $dokumen = [
                EtamBlkPelatihanPeserta::TTE_DOK_SERTIFIKAT => 'sertifikat',
                EtamBlkPelatihanPeserta::TTE_DOK_KOMPETENSI => 'kompetensi',
            ];

            foreach ($dokumen as $kode => $label) {
                $path = $sertifikatService->pathBerkasTte($row, $kode, true);
                if ($path === null) {
                    if ((int) $row->status_pendaftaran === EtamBlkPelatihanPeserta::STATUS_LULUS) {
                        $missing[] = $row->name.' ('.$label.')';
                    }

                    continue;
                }

                $namaBerkas = $sertifikatService->namaBerkasUnduh($row, $kode, $path);
                $zip->addFile($disk->path($path), $folder.'/'.$label.'_'.$namaBerkas);
            }
        }

        if ($missing !== []) {
            $zip->addFromString(
                'berkas-belum-tersedia.txt',
                "Berkas SK/kompetensi belum tersedia untuk:\n- ".implode("\n- ", $missing)."\n"
            );
        }

        $zip->close();

        return response()->download($tmp, $basename.'.zip', [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    public function updateStatus(Request $request, string $pelatihanId, string $pesertaId)
    {
        if (! $this->canCreatePelatihan()) {
            abort(403);
        }

        $pelatihan = EtamBlkPelatihan::findOrFail($pelatihanId);
        if (! $this->canAccessBlk((int) $pelatihan->blk_id)) {
            abort(403);
        }

        $validator = Validator::make($request->all(), [
            'status_pendaftaran' => 'required|in:0,1,2,3,4,5,6',
            'alasan_status' => 'nullable|string',
            'nomor_sertifikat' => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
                'message' => $validator->errors()->first(),
            ]);
        }

        if ((int) $pelatihan->pelatihan_untuk === EtamBlkPelatihan::UNTUK_PENYEDIA) {
            $peserta = EtamBlkPelatihanPesertaPerusahaan::where('blk_pelatihan_id', $pelatihan->id)->findOrFail($pesertaId);
        } else {
            $peserta = EtamBlkPelatihanPeserta::where('blk_pelatihan_id', $pelatihan->id)->findOrFail($pesertaId);
        }

        $newStatus = (int) $request->status_pendaftaran;
        if ($peserta instanceof EtamBlkPelatihanPeserta && $newStatus === EtamBlkPelatihanPeserta::STATUS_LULUS) {
            $nomorValidator = Validator::make($request->all(), [
                'nomor_sertifikat' => [
                    'required',
                    'string',
                    'max:100',
                    Rule::unique('etam_blk_pelatihan_peserta', 'nomor_sertifikat')
                        ->ignore($peserta->id)
                        ->whereNull('deleted_at'),
                ],
            ]);
            if ($nomorValidator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $nomorValidator->errors(),
                    'message' => $nomorValidator->errors()->first(),
                ]);
            }
        }

        $payload = [
            'status_pendaftaran' => $request->status_pendaftaran,
            'alasan_status' => $request->alasan_status,
            'updated_by' => Auth::id(),
        ];
        if ($peserta instanceof EtamBlkPelatihanPeserta && $newStatus === EtamBlkPelatihanPeserta::STATUS_LULUS) {
            $payload['nomor_sertifikat'] = trim((string) $request->nomor_sertifikat);
        }

        $enqueueTte = false;
        $batalkanTte = false;
        if ($peserta instanceof EtamBlkPelatihanPeserta) {
            $currentTtd = (int) $peserta->status_ttd;
            if ($newStatus === EtamBlkPelatihanPeserta::STATUS_LULUS && $currentTtd === EtamBlkPelatihanPeserta::TTD_MENUNGGU) {
                $payload['status_ttd'] = EtamBlkPelatihanPeserta::TTD_DIAJUKAN_UPTD;
                $enqueueTte = true;
            } elseif ($newStatus !== EtamBlkPelatihanPeserta::STATUS_LULUS && $currentTtd <= EtamBlkPelatihanPeserta::TTD_DIAJUKAN_UPTD) {
                $payload['status_ttd'] = EtamBlkPelatihanPeserta::TTD_MENUNGGU;
                $batalkanTte = true;
            }
        }

        $peserta->update($payload);

        if ($peserta instanceof EtamBlkPelatihanPeserta) {
            if ($enqueueTte) {
                app(TteQueue::class)->ajukanBlkUptd($peserta->fresh(['pelatihan.blk']));
            }
            if ($batalkanTte) {
                app(TteQueue::class)->batalkanMenunggu('blk', $peserta->getTable(), $peserta->id);
            }
        }

        return response()->json(['success' => true, 'message' => 'Status peserta berhasil diupdate']);
    }

    public function ajukanTtd(string $pelatihanId, string $pesertaId)
    {
        if (! $this->canCreatePelatihan()) {
            abort(403);
        }

        $pelatihan = EtamBlkPelatihan::findOrFail($pelatihanId);
        if (! $this->canAccessBlk((int) $pelatihan->blk_id)) {
            abort(403);
        }

        if ((int) $pelatihan->pelatihan_untuk === EtamBlkPelatihan::UNTUK_PENYEDIA) {
            abort(404);
        }

        $peserta = EtamBlkPelatihanPeserta::where('blk_pelatihan_id', $pelatihan->id)->findOrFail($pesertaId);
        if ((int) $peserta->status_pendaftaran !== EtamBlkPelatihanPeserta::STATUS_LULUS) {
            return response()->json(['success' => false, 'message' => 'Hanya peserta lulus yang dapat diajukan TTD']);
        }

        if ((int) $peserta->status_ttd !== EtamBlkPelatihanPeserta::TTD_MENUNGGU) {
            return response()->json(['success' => false, 'message' => 'Peserta sudah diajukan atau sudah ditandatangani']);
        }

        $peserta->update([
            'status_ttd' => EtamBlkPelatihanPeserta::TTD_DIAJUKAN_UPTD,
            'updated_by' => Auth::id(),
        ]);

        app(TteQueue::class)->ajukanBlkUptd($peserta->fresh(['pelatihan.blk']));

        return response()->json(['success' => true, 'message' => 'Peserta diajukan ke Kepala UPTD']);
    }

    public function ajukanTtdMassal(Request $request, string $pelatihanId)
    {
        if (! $this->canCreatePelatihan()) {
            abort(403);
        }

        $pelatihan = EtamBlkPelatihan::findOrFail($pelatihanId);
        if (! $this->canAccessBlk((int) $pelatihan->blk_id)) {
            abort(403);
        }

        if ((int) $pelatihan->pelatihan_untuk === EtamBlkPelatihan::UNTUK_PENYEDIA) {
            abort(404);
        }

        $query = EtamBlkPelatihanPeserta::query()
            ->where('blk_pelatihan_id', $pelatihan->id)
            ->where('status_pendaftaran', EtamBlkPelatihanPeserta::STATUS_LULUS)
            ->where('status_ttd', EtamBlkPelatihanPeserta::TTD_MENUNGGU);

        if (! $request->boolean('pilih_semua')) {
            $ids = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('peserta_ids', [])))));
            if ($ids === []) {
                return response()->json(['success' => false, 'message' => 'Pilih minimal satu peserta untuk diajukan TTD']);
            }
            $query->whereIn('id', $ids);
        }

        $pesertaList = $query->get();
        $count = $pesertaList->count();
        if ($count === 0) {
            return response()->json(['success' => false, 'message' => 'Tidak ada peserta lulus yang menunggu pengajuan TTD']);
        }

        $queue = app(TteQueue::class);
        foreach ($pesertaList as $peserta) {
            $peserta->update([
                'status_ttd' => EtamBlkPelatihanPeserta::TTD_DIAJUKAN_UPTD,
                'updated_by' => Auth::id(),
            ]);
            $queue->ajukanBlkUptd($peserta->fresh(['pelatihan.blk']));
        }

        return response()->json([
            'success' => true,
            'message' => $count.' peserta diajukan ke Kepala UPTD',
            'count' => $count,
        ]);
    }

    public function show(string $pelatihanId, string $pesertaId)
    {
        if (! $this->canCreatePelatihan()) {
            abort(403);
        }

        $pelatihan = EtamBlkPelatihan::with('blk:id,nama_lembaga')->findOrFail($pelatihanId);
        if (! $this->canAccessBlk((int) $pelatihan->blk_id)) {
            abort(403);
        }

        $isPerusahaan = (int) $pelatihan->pelatihan_untuk === EtamBlkPelatihan::UNTUK_PENYEDIA;
        if ($isPerusahaan) {
            $peserta = EtamBlkPelatihanPesertaPerusahaan::where('blk_pelatihan_id', $pelatihan->id)->findOrFail($pesertaId);
            $profil = $peserta->perusahaan_id
                ? UserPenyedia::with(['user', 'provinsi', 'kabkota', 'kecamatan', 'sektor'])->find($peserta->perusahaan_id)
                : null;
            $riwayat = $this->riwayatPenyedia($peserta);
            $riwayatLamaran = collect();
        } else {
            $peserta = EtamBlkPelatihanPeserta::where('blk_pelatihan_id', $pelatihan->id)->findOrFail($pesertaId);
            $profil = $peserta->pencari_id
                ? UserPencari::with(['user', 'provinsi', 'kabkota', 'kecamatan', 'pendidikan', 'jurusan', 'agama'])->find($peserta->pencari_id)
                : null;
            $riwayat = $this->riwayatPencari($peserta);
            $riwayatLamaran = $this->riwayatLamaran($profil?->user_id);
        }

        $maritalName = null;
        if (! $isPerusahaan) {
            $kodeMarital = $peserta->id_status_perkawinan ?: ($profil->id_status_perkawinan ?? null);
            $maritalName = $kodeMarital
                ? DB::table('etam_marital')->where('id', $kodeMarital)->value('name')
                : null;
        }

        $progresLamaran = Progress::query()
            ->where('modul', 'lamaran')
            ->pluck('name', 'kode')
            ->all();

        return view('backend.blk.pelatihan.peserta-profil', compact(
            'pelatihan',
            'peserta',
            'profil',
            'riwayat',
            'riwayatLamaran',
            'progresLamaran',
            'isPerusahaan',
            'maritalName'
        ));
    }

    public function sertifikat(string $pelatihanId, string $pesertaId, BlkSertifikatKelulusanService $sertifikatService, ?string $halaman = null)
    {
        if (! $this->canCreatePelatihan() && ! $this->isKepalaDinas()) {
            abort(403);
        }

        $halaman = $halaman ?: EtamBlkPelatihanPeserta::TTE_DOK_SERTIFIKAT;
        if (! in_array($halaman, [EtamBlkPelatihanPeserta::TTE_DOK_SERTIFIKAT, EtamBlkPelatihanPeserta::TTE_DOK_KOMPETENSI], true)) {
            abort(404);
        }

        $pelatihan = EtamBlkPelatihan::with(['blk', 'kompetensiInti', 'kompetensiPenunjang'])->findOrFail($pelatihanId);
        if (! $this->canAccessBlk((int) $pelatihan->blk_id)) {
            abort(403);
        }

        if ((int) $pelatihan->pelatihan_untuk === EtamBlkPelatihan::UNTUK_PENYEDIA) {
            abort(404);
        }

        $peserta = EtamBlkPelatihanPeserta::where('blk_pelatihan_id', $pelatihan->id)->findOrFail($pesertaId);
        if ((int) $peserta->status_pendaftaran !== EtamBlkPelatihanPeserta::STATUS_LULUS) {
            return redirect()
                ->route('blk.pelatihan.peserta.show', [$pelatihan->id, $peserta->id])
                ->with('error', 'Sertifikat hanya tersedia untuk peserta yang lulus');
        }

        $sertifikat = $sertifikatService->build($pelatihan, $peserta);

        return view('backend.blk.pelatihan.sertifikat', compact('pelatihan', 'peserta', 'sertifikat', 'halaman'));
    }

    public function unduhBerkasTte(string $pelatihanId, string $pesertaId, string $halaman, BlkSertifikatKelulusanService $sertifikatService)
    {
        $pelatihan = EtamBlkPelatihan::findOrFail($pelatihanId);
        if (! $this->canAccessBlk((int) $pelatihan->blk_id)) {
            abort(403);
        }

        $peserta = EtamBlkPelatihanPeserta::where('blk_pelatihan_id', $pelatihan->id)->findOrFail($pesertaId);
        if (! $peserta->bisaUnduhBerkasTte()) {
            abort(404);
        }

        return $sertifikatService->unduhPdf($peserta, $halaman);
    }

    public function previewDs(string $pelatihanId, string $pesertaId, string $halaman, BlkSertifikatKelulusanService $sertifikatService)
    {
        if (! $this->isSuperAdmin()) {
            abort(403);
        }

        $halaman = $halaman ?: EtamBlkPelatihanPeserta::TTE_DOK_SERTIFIKAT;
        if (! in_array($halaman, [EtamBlkPelatihanPeserta::TTE_DOK_SERTIFIKAT, EtamBlkPelatihanPeserta::TTE_DOK_KOMPETENSI], true)) {
            abort(404);
        }

        $pelatihan = EtamBlkPelatihan::with(['blk', 'kompetensiInti', 'kompetensiPenunjang'])->findOrFail($pelatihanId);
        if (! $this->canAccessBlk((int) $pelatihan->blk_id)) {
            abort(403);
        }

        if ((int) $pelatihan->pelatihan_untuk === EtamBlkPelatihan::UNTUK_PENYEDIA) {
            abort(404);
        }

        $peserta = EtamBlkPelatihanPeserta::where('blk_pelatihan_id', $pelatihan->id)->findOrFail($pesertaId);
        if ((int) $peserta->status_pendaftaran !== EtamBlkPelatihanPeserta::STATUS_LULUS) {
            return redirect()
                ->route('blk.pelatihan.peserta.show', [$pelatihan->id, $peserta->id])
                ->with('error', 'Sertifikat hanya tersedia untuk peserta yang lulus');
        }

        $pdf = $sertifikatService->pdfUntukDs($peserta, $halaman);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="preview-ds-'.$halaman.'-'.$peserta->id.'.pdf"',
        ]);
    }

    public function formDaftar(string $id)
    {
        $pelatihan = EtamBlkPelatihan::with(['blk', 'syarat', 'fasilitas', 'kompetensiInti', 'kompetensiPenunjang'])->findOrFail($id);
        $role = $this->currentRoleName();

        if ($role === 'pencari-kerja' && (int) $pelatihan->pelatihan_untuk !== EtamBlkPelatihan::UNTUK_PENCARI) {
            abort(403);
        }
        if ($role === 'penyedia-kerja' && (int) $pelatihan->pelatihan_untuk !== EtamBlkPelatihan::UNTUK_PENYEDIA) {
            abort(403);
        }

        $already = $this->existingRegistration($pelatihan);
        $pretestSubmitted = false;
        $cbtSubmitted = false;
        if ($already) {
            $keys = app(BlkFormAnswerService::class)->participantKeys($pelatihan, (int) $already->id);
            if ($pelatihan->pretest_form_id) {
                $pretestSubmitted = app(BlkFormAnswerService::class)->isSubmitted($pelatihan, 'pretest', $keys);
            }
            if ($pelatihan->cbt_form_id) {
                $cbtSubmitted = app(BlkFormAnswerService::class)->isSubmitted($pelatihan, 'cbt', $keys);
            }
        }

        return view('backend.blk.pelatihan.daftar', compact('pelatihan', 'already', 'role', 'pretestSubmitted', 'cbtSubmitted'));
    }

    public function daftar(Request $request, string $id)
    {
        $pelatihan = EtamBlkPelatihan::findOrFail($id);
        $role = $this->currentRoleName();

        if (! $pelatihan->isOpenForRegistration()) {
            return redirect()->back()->with('error', 'Pendaftaran pelatihan ini sedang ditutup');
        }

        if ($this->existingRegistration($pelatihan)) {
            return redirect()->back()->with('error', 'Anda sudah terdaftar pada pelatihan ini');
        }

        if ($role === 'pencari-kerja') {
            return $this->daftarPencari($pelatihan);
        }

        if ($role === 'penyedia-kerja') {
            return $this->daftarPenyedia($pelatihan);
        }

        abort(403);
    }

    private function daftarPencari(EtamBlkPelatihan $pelatihan)
    {
        if ((int) $pelatihan->pelatihan_untuk !== EtamBlkPelatihan::UNTUK_PENCARI) {
            abort(403);
        }

        $pencari = UserPencari::where('user_id', Auth::id())->first();
        if (! $pencari) {
            return redirect()->back()->with('error', 'Profil pencari kerja belum lengkap');
        }

        $user = Auth::user();

        EtamBlkPelatihanPeserta::create([
            'blk_pelatihan_id' => $pelatihan->id,
            'pencari_id' => $pencari->id,
            'status_pendaftaran' => EtamBlkPelatihanPeserta::STATUS_MENUNGGU,
            'name' => $pencari->name ?? $user->name,
            'ktp' => $pencari->ktp,
            'email' => $user->email,
            'hp' => $user->whatsapp,
            'tempat_lahir' => $pencari->tempat_lahir,
            'tanggal_lahir' => $pencari->tanggal_lahir,
            'gender' => $pencari->gender,
            'id_provinsi' => $pencari->id_provinsi,
            'id_kota' => $pencari->id_kota,
            'id_kecamatan' => $pencari->id_kecamatan,
            'alamat' => $pencari->alamat,
            'id_pendidikan' => $pencari->id_pendidikan,
            'id_jurusan' => $pencari->id_jurusan,
            'id_status_perkawinan' => $pencari->id_status_perkawinan,
            'sumber_informasi' => 100,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ]);

        return $this->redirectAfterDaftar($pelatihan);
    }

    private function daftarPenyedia(EtamBlkPelatihan $pelatihan)
    {
        if ((int) $pelatihan->pelatihan_untuk !== EtamBlkPelatihan::UNTUK_PENYEDIA) {
            abort(403);
        }

        $penyedia = UserPenyedia::where('user_id', Auth::id())->first();
        if (! $penyedia) {
            return redirect()->back()->with('error', 'Profil pemberi kerja belum lengkap');
        }

        $user = Auth::user();

        EtamBlkPelatihanPesertaPerusahaan::create([
            'blk_pelatihan_id' => $pelatihan->id,
            'perusahaan_id' => $penyedia->id,
            'status_pendaftaran' => EtamBlkPelatihanPeserta::STATUS_MENUNGGU,
            'name' => $penyedia->name ?? $user->name,
            'nib' => $penyedia->nib,
            'email' => $user->email,
            'hp' => $user->whatsapp,
            'id_provinsi' => $penyedia->id_provinsi,
            'id_kota' => $penyedia->id_kota,
            'id_kecamatan' => $penyedia->id_kecamatan,
            'alamat' => $penyedia->alamat,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ]);

        return $this->redirectAfterDaftar($pelatihan);
    }

    private function redirectAfterDaftar(EtamBlkPelatihan $pelatihan)
    {
        if ($pelatihan->pretest_form_id) {
            return redirect()
                ->route('blk.pelatihan.pretest', $pelatihan->id)
                ->with('success', 'Pendaftaran berhasil. Silakan isi pretest.');
        }

        return redirect()->route('blk.pelatihan.index')->with('success', 'Pendaftaran pelatihan berhasil dikirim');
    }

    private function existingRegistration(EtamBlkPelatihan $pelatihan): mixed
    {
        $role = $this->currentRoleName();

        if ($role === 'pencari-kerja') {
            $pencari = UserPencari::where('user_id', Auth::id())->first();
            if (! $pencari) {
                return null;
            }

            return EtamBlkPelatihanPeserta::where('blk_pelatihan_id', $pelatihan->id)
                ->where('pencari_id', $pencari->id)
                ->first();
        }

        if ($role === 'penyedia-kerja') {
            $penyedia = UserPenyedia::where('user_id', Auth::id())->first();
            if (! $penyedia) {
                return null;
            }

            return EtamBlkPelatihanPesertaPerusahaan::where('blk_pelatihan_id', $pelatihan->id)
                ->where('perusahaan_id', $penyedia->id)
                ->first();
        }

        return null;
    }

    /**
     * @return Collection<int, EtamBlkPelatihanPeserta>
     */
    private function riwayatPencari(EtamBlkPelatihanPeserta $peserta)
    {
        $query = EtamBlkPelatihanPeserta::query()->with(['pelatihan.blk:id,nama_lembaga']);

        if ($peserta->pencari_id) {
            $query->where('pencari_id', $peserta->pencari_id);
        } elseif ($peserta->ktp) {
            $query->where('ktp', $peserta->ktp);
        } else {
            $query->where('id', $peserta->id);
        }

        return $query->orderByDesc('created_at')->get();
    }

    /**
     * @return Collection<int, EtamBlkPelatihanPesertaPerusahaan>
     */
    private function riwayatPenyedia(EtamBlkPelatihanPesertaPerusahaan $peserta)
    {
        $query = EtamBlkPelatihanPesertaPerusahaan::query()->with(['pelatihan.blk:id,nama_lembaga']);

        if ($peserta->perusahaan_id) {
            $query->where('perusahaan_id', $peserta->perusahaan_id);
        } elseif ($peserta->nib) {
            $query->where('nib', $peserta->nib);
        } else {
            $query->where('id', $peserta->id);
        }

        return $query->orderByDesc('created_at')->get();
    }

    /**
     * @return Collection<int, Lamaran>
     */
    private function riwayatLamaran(?int $userId)
    {
        if (! $userId) {
            return collect();
        }

        return Lamaran::query()
            ->with(['lowongan.userPenyedia:id,user_id,name'])
            ->where('pencari_id', $userId)
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * @return array<int|string, string>
     */
    public static function tipeLowonganLabels(): array
    {
        return [
            0 => 'Umum',
            1 => 'Job Fair',
            2 => 'BKK',
            3 => 'Magang Mandiri',
            4 => 'Magang Pemerintah',
        ];
    }

    /**
     * @return Collection<int, EtamBlkPelatihanPeserta|EtamBlkPelatihanPesertaPerusahaan>
     */
    private function pesertaExportRows(EtamBlkPelatihan $pelatihan, Request $request): Collection
    {
        $isPencari = (int) $pelatihan->pelatihan_untuk === EtamBlkPelatihan::UNTUK_PENCARI;
        $query = $isPencari
            ? EtamBlkPelatihanPeserta::query()->where('blk_pelatihan_id', $pelatihan->id)
            : EtamBlkPelatihanPesertaPerusahaan::query()->where('blk_pelatihan_id', $pelatihan->id);
        $this->applyStatusFilter($query, $request);

        return $query->orderBy('name')->get();
    }

    private function pesertaExportBasename(EtamBlkPelatihan $pelatihan, Request $request): string
    {
        $statusFilter = $request->filled('filter_status') && $request->input('filter_status') !== ''
            ? (EtamBlkPelatihanPeserta::statusLabels()[(int) $request->input('filter_status')] ?? 'filter')
            : 'semua';
        $slug = preg_replace('/[^a-z0-9]+/i', '-', strtolower((string) $pelatihan->nama_pelatihan)) ?: 'pelatihan';

        return 'peserta-'.$slug.'-'.$statusFilter.'-'.now()->format('Ymd-His');
    }

    /**
     * @param  Collection<int, EtamBlkPelatihanPeserta|EtamBlkPelatihanPesertaPerusahaan>  $rows
     */
    private function buildPesertaExcelContent(Collection $rows, bool $isPencari, EtamBlkPelatihan $pelatihan): string
    {
        $identitasHeader = $isPencari ? 'NIK' : 'NIB';
        $hasilLabels = EtamBlkPelatihanPeserta::hasilWawancaraLabels();
        $statusLabels = EtamBlkPelatihanPeserta::statusLabels();
        $cbtScores = app(BlkFormAnswerService::class)->cbtScoreLabels($pelatihan);

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");

        $header = ['No', 'Nama', $identitasHeader, 'Email', 'HP', 'Status', 'Hasil CBT', 'Hasil Wawancara'];
        if ($isPencari) {
            $header[] = 'Status TTD';
            $header[] = 'Nomor Sertifikat';
        }
        $header[] = 'Alasan Status';
        fputcsv($handle, $header, ';');

        foreach ($rows as $index => $row) {
            $line = [
                $index + 1,
                $row->name ?? '',
                $isPencari ? ($row->ktp ?? '') : ($row->nib ?? ''),
                $row->email ?? '',
                $row->hp ?? '',
                $statusLabels[(int) $row->status_pendaftaran] ?? '',
                $cbtScores[(int) $row->id] ?? '-',
                $hasilLabels[$row->hasil_wawancara] ?? ($row->hasil_wawancara ? (string) $row->hasil_wawancara : ''),
            ];
            if ($isPencari) {
                $line[] = EtamBlkPelatihanPeserta::statusTtdLabels()[(int) $row->status_ttd] ?? '';
                $line[] = $row->nomor_sertifikat ?? '';
            }
            $line[] = $row->alasan_status ?? '';
            fputcsv($handle, $line, ';');
        }

        rewind($handle);
        $content = stream_get_contents($handle) ?: '';
        fclose($handle);

        return $content;
    }

    private function applyStatusFilter(Builder $query, Request $request): void
    {
        if (! $request->filled('filter_status') || $request->input('filter_status') === '') {
            return;
        }

        if (! array_key_exists((int) $request->input('filter_status'), EtamBlkPelatihanPeserta::statusLabels())) {
            return;
        }

        $query->where('status_pendaftaran', (int) $request->input('filter_status'));
    }

    private function canAjukanTtd(EtamBlkPelatihanPeserta $peserta): bool
    {
        return (int) $peserta->status_pendaftaran === EtamBlkPelatihanPeserta::STATUS_LULUS
            && (int) $peserta->status_ttd === EtamBlkPelatihanPeserta::TTD_MENUNGGU;
    }

    private function statusBadge(int $status): string
    {
        $map = [
            0 => 'warning',
            1 => 'info',
            2 => 'success',
            3 => 'danger',
            4 => 'secondary',
            5 => 'primary',
            6 => 'dark',
        ];
        $label = EtamBlkPelatihanPeserta::statusLabels()[$status] ?? '-';
        $color = $map[$status] ?? 'secondary';

        return '<span class="badge bg-'.$color.'">'.$label.'</span>';
    }

    private function pesertaOptionButtons(EtamBlkPelatihan $pelatihan, EtamBlkPelatihanPeserta|EtamBlkPelatihanPesertaPerusahaan $data): string
    {
        $html = '<div class="d-flex flex-wrap gap-1" style="white-space:normal">';
        $html .= '<a href="'.route('blk.pelatihan.peserta.show', [$pelatihan->id, $data->id]).'" class="btn btn-secondary btn-sm">Profil</a>';
        $nomor = $data instanceof EtamBlkPelatihanPeserta ? (string) ($data->nomor_sertifikat ?? '') : '';
        $html .= '<button type="button" class="btn btn-warning btn-sm btn-status-peserta"'
            .' data-id="'.$data->id.'"'
            .' data-status="'.(int) $data->status_pendaftaran.'"'
            .' data-alasan="'.e((string) ($data->alasan_status ?? '')).'"'
            .' data-nomor="'.e($nomor).'">Status</button>';

        if ($pelatihan->wawancara_form_id) {
            $html .= '<a href="'.route('blk.pelatihan.peserta.wawancara', [$pelatihan->id, $data->id]).'" class="btn btn-success btn-sm">Isi Wawancara</a>';
        }

        if ($pelatihan->pretest_form_id) {
            $html .= '<a href="'.route('blk.pelatihan.peserta.pretest', [$pelatihan->id, $data->id]).'" class="btn btn-info btn-sm">Lihat Pretest</a>';
        }

        if ($pelatihan->cbt_form_id) {
            $html .= '<a href="'.route('blk.pelatihan.peserta.cbt', [$pelatihan->id, $data->id]).'" class="btn btn-dark btn-sm">Lihat CBT</a>';
        }

        if ((int) $pelatihan->pelatihan_untuk === EtamBlkPelatihan::UNTUK_PENCARI
            && (int) $data->status_pendaftaran === EtamBlkPelatihanPeserta::STATUS_LULUS) {
            $html .= '<a href="'.route('blk.pelatihan.peserta.sertifikat', [$pelatihan->id, $data->id, 'sertifikat']).'" class="btn btn-primary btn-sm" target="_blank">Sertifikat</a>';
            $html .= '<a href="'.route('blk.pelatihan.peserta.sertifikat', [$pelatihan->id, $data->id, 'kompetensi']).'" class="btn btn-outline-primary btn-sm" target="_blank">Unit Kompetensi</a>';
            if ($this->isSuperAdmin()) {
                $html .= '<span class="d-block w-100"></span>';
                $html .= '<a href="'.route('blk.pelatihan.peserta.preview-ds', [$pelatihan->id, $data->id, 'sertifikat']).'" class="btn btn-dark btn-sm" target="_blank" title="PDF yang dikirim ke DS">Preview DS Sertifikat</a>';
                $html .= '<a href="'.route('blk.pelatihan.peserta.preview-ds', [$pelatihan->id, $data->id, 'kompetensi']).'" class="btn btn-dark btn-sm" target="_blank" title="PDF yang dikirim ke DS">Preview DS Kompetensi</a>';
            }
            if ((int) $data->status_ttd === EtamBlkPelatihanPeserta::TTD_MENUNGGU) {
                $html .= '<button type="button" class="btn btn-outline-primary btn-sm" onclick="ajukanTtd('.$data->id.')">Ajukan TTD</button>';
            }
        }

        $html .= '</div>';

        return $html;
    }
}
