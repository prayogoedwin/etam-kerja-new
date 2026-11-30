<?php

namespace App\Http\Controllers\HI\PP;

use App\Http\Controllers\Controller;
use App\Models\EtamTte;
use App\Models\HI\PP\EtamHiPpAjuan;
use App\Models\HI\PP\EtamHiPpLog;
use App\Models\HI\PP\EtamHiPpSyaratdokumen;
use App\Services\HI\PP\PpLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class KabidBidangPpController extends Controller
{
    private function authorizeBidang(): void
    {
        $user = auth()->user();
        $role = $user->roles[0]['name'] ?? null;

        abort_unless(
            in_array($role, ['super-admin', 'admin-provinsi'], true)
                || ($role === 'kepala-bidang' && (string) $user->kode_struktur === '4'),
            403
        );
    }

    private function eligibleAjuan()
    {
        return EtamHiPpAjuan::where(function ($query) {
            $query->where(function ($pending) {
                $pending->where('verifikasi_admin', 1)
                    ->where('verifikasi_kasi', 1);
            })->orWhere(function ($completed) {
                $completed->where('verifikasi_admin', 8)
                    ->where('verifikasi_kasi', 8)
                    ->whereNotNull('dok_final_konsep_pp')
                    ->where('dok_final_konsep_pp', '!=', '');
            });
        })
            ->whereIn('verifikasi_kabid', [0, 1, 2, 8]);
    }

    public function index()
    {
        $this->authorizeBidang();

        $ajuans = $this->eligibleAjuan()
            ->with(['jenisAjuan:id,nama', 'perusahaan.penyedia'])
            ->orderByDesc('id')
            ->paginate(20);

        return view('backend.hi.pp.kabid.index', compact('ajuans'));
    }

    public function detail($id)
    {
        $this->authorizeBidang();

        $ajuan = $this->eligibleAjuan()
            ->with(['jenisAjuan:id,nama', 'perusahaan.penyedia', 'syaratDokumen', 'logs.user'])
            ->findOrFail($id);
        $syaratDokumen = EtamHiPpSyaratdokumen::where('id', '!=', 8)->orderBy('id')->get();
        $uploadedDokumen = $ajuan->syaratDokumen->pluck('path_dokumen', 'syaratdokumen_id');
        $tteSk = EtamTte::query()
            ->where('nama_modul', 'hi_pp')
            ->where('nama_table', 'etam_hi_pp_ajuan')
            ->where('id_refrensi', $ajuan->id)
            ->where('kode_dokumen', 'suket_hi_pp')
            ->whereNotNull('path_file_before')
            ->where('path_file_before', '!=', '')
            ->orderByDesc('id')
            ->first();
        $hasSkPreview = $tteSk && Storage::disk('local')->exists($tteSk->path_file_before);
        $isSelesai = (int) $ajuan->verifikasi_admin === 8
            && (int) $ajuan->verifikasi_kasi === 8
            && filled($ajuan->dok_final_konsep_pp);

        return view('backend.hi.pp.kabid.detail', compact(
            'ajuan', 'syaratDokumen', 'uploadedDokumen', 'hasSkPreview', 'isSelesai'
        ));
    }

    public function previewSk($id)
    {
        $this->authorizeBidang();
        $ajuan = $this->eligibleAjuan()->findOrFail($id);
        $tte = EtamTte::query()
            ->where('nama_modul', 'hi_pp')
            ->where('nama_table', 'etam_hi_pp_ajuan')
            ->where('id_refrensi', $ajuan->id)
            ->where('kode_dokumen', 'suket_hi_pp')
            ->whereNotNull('path_file_before')
            ->where('path_file_before', '!=', '')
            ->orderByDesc('id')
            ->firstOrFail();

        abort_unless(Storage::disk('local')->exists($tte->path_file_before), 404);

        return response(Storage::disk('local')->get($tte->path_file_before), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.basename($tte->path_file_before).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function formVerifikasi($id)
    {
        $this->authorizeBidang();

        $ajuan = $this->eligibleAjuan()->where('verifikasi_kabid', 0)
            ->with('jenisAjuan:id,nama')->findOrFail($id);

        return view('backend.hi.pp.kabid.verifikasi', compact('ajuan'));
    }

    public function submitVerifikasi(Request $request, $id)
    {
        $this->authorizeBidang();

        if (is_string($request->input('keterangan'))) {
            $request->merge(['keterangan' => trim($request->input('keterangan'))]);
        }

        $data = $request->validate([
            'type' => 'required|in:acc,revisi',
            'keterangan' => 'required_if:type,revisi|nullable|string|max:10000',
        ], [
            'type.required' => 'Pilih keputusan verifikasi.',
            'type.in' => 'Keputusan verifikasi tidak valid.',
            'keterangan.required_if' => 'Catatan wajib diisi jika mengembalikan ajuan ke Kasi.',
        ]);

        DB::transaction(function () use ($id, $data) {
            $ajuan = EtamHiPpAjuan::whereKey($id)->lockForUpdate()->firstOrFail();

            abort_unless(
                (int) $ajuan->verifikasi_admin === 1
                    && (int) $ajuan->verifikasi_kasi === 1
                    && $ajuan->verifikasi_kabid !== null
                    && (int) $ajuan->verifikasi_kabid === 0,
                409,
                'Status ajuan telah berubah atau tidak dapat diverifikasi oleh Kabid.'
            );

            $isRevisi = $data['type'] === 'revisi';
            $catatan = $isRevisi ? $data['keterangan'] : null;
            $ajuan->update([
                'verifikasi_kabid' => $isRevisi ? 2 : 1,
                'verifikasi_kabid_by' => auth()->id(),
                'verifikasi_kabid_at' => now(),
                'keterangan_revisi_kabid' => $catatan,
            ]);

            PpLogService::log(
                $ajuan->id,
                $isRevisi ? EtamHiPpLog::ACTION_KABID_REVISI : EtamHiPpLog::ACTION_KABID_ACC,
                $isRevisi ? 'Kepala Bidang mengembalikan pengajuan ke Kepala Seksi' : 'Kepala Bidang menyetujui pengajuan',
                $isRevisi ? ['keterangan' => $catatan] : []
            );
        });

        return redirect()->route('hi.pp.kabid.index')->with(
            'success',
            $data['type'] === 'acc' ? 'Pengajuan berhasil disetujui Kabid.' : 'Pengajuan dikembalikan ke Kasi.'
        );
    }
}
