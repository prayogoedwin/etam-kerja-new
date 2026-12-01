<?php

namespace App\Http\Controllers;

use App\Models\BLK\EtamBlk;
use App\Models\BLK\EtamBlkPelatihan;
use App\Models\BLK\EtamBlkPelatihanPeserta;
use App\Models\BLK\EtamBlkPelatihanPesertaPerusahaan;
use App\Models\BLK\UserBlk;
use App\Models\EtamAk1;
use App\Models\HI\PP\EtamHiPpAjuan;
use App\Models\Kecamatan;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\Pengawasan\Pjk3\EtamPjk3Suket;
use App\Models\UserBkk;
use App\Models\UserPencari;
use App\Models\UserPenyedia;
use App\Services\Dashboard\LayananProvinsiStatsService;
use App\Services\Pengawasan\SuketSampleDokumen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class BackController extends Controller
{
    public function __construct(private LayananProvinsiStatsService $layananStats) {}

    //
    public function index()
    {
        // dd(Auth::user()->toArray());
        // dd(Auth::user()->roles[0]['name']);
        // dd(Auth::user()->kode_struktur);

        // Kepala Bidang HI (Seksi Syarat Kerja PP & PKB).
        if (Auth::user()->roles[0]['name'] === 'kepala-bidang'
            && (string) Auth::user()->kode_struktur === '4') {
            $base = EtamHiPpAjuan::query()
                ->where(function ($query) {
                    $query->where(function ($pending) {
                        $pending->where('verifikasi_admin', 1)->where('verifikasi_kasi', 1);
                    })->orWhere(function ($completed) {
                        $completed->where('verifikasi_admin', 8)->where('verifikasi_kasi', 8);
                    });
                })
                ->whereIn('verifikasi_kabid', [0, 1, 2, 8]);

            $stats = [
                'total' => (clone $base)->count(),
                'menunggu' => (clone $base)->where('verifikasi_kabid', 0)->count(),
                'acc' => (clone $base)->where('verifikasi_kabid', 1)->count(),
                'revisi' => (clone $base)->where('verifikasi_kabid', 2)->count(),
                'selesai' => (clone $base)->where('verifikasi_kabid', 8)->count(),
            ];
            $terbaru = (clone $base)
                ->with(['jenisAjuan:id,nama', 'perusahaan.penyedia'])
                ->orderByDesc('id')
                ->limit(5)
                ->get();

            return view('backend.dashboard.index_kepalabidanghi', compact('stats', 'terbaru'));
        }

        $lowonganHariIni = Lowongan::where('status_id', 1)->whereDate('created_at', now())->count();
        $lowonganAktif = Lowongan::where('status_id', 1)->whereNull('deleted_at')->count();
        $lamaran = Lamaran::where('pencari_id', Auth::user()->id)->count();

        $lowonganPending = Lowongan::where('status_id', 0);
        $lamaranBelumProses = Lamaran::where('progres_id', 4);
        $ak1 = EtamAk1::where('tanggal_cetak', now());
        $pencariKerja = UserPencari::where('created_at', now());
        $penyedia = UserPenyedia::where('created_at', now());
        $bkk = UserBkk::where('created_at', now());

        if (Auth::user()->roles[0]['name'] == 'super-admin' || Auth::user()->roles[0]['name'] == 'admin-provinsi') {
            $lowonganPending = $lowonganPending->count();
            $lamaranBelumProses = $lamaranBelumProses->count();
            $ak1 = $ak1->count();
            $pencariKerja = $pencariKerja->count();
            $penyedia = $penyedia->count();
            $bkk = $bkk->count();
            $layanan = $this->layananStats->ringkasan();

            return view('backend.dashboard.index', compact('lowonganPending', 'lamaranBelumProses', 'ak1', 'pencariKerja', 'penyedia', 'bkk', 'layanan'));
        }

        if (Auth::user()->roles[0]['name'] == 'pencari-kerja') {
            return view('backend.dashboard.index_pencari', compact('lowonganHariIni', 'lowonganAktif', 'lamaran'));
        }

        if (Auth::user()->roles[0]['name'] == 'penyedia-kerja') {
            $lowonganIds = Lowongan::where('posted_by', Auth::user()->id)->pluck('id');
            $jumlah_lamaran = Lamaran::whereIn('lowongan_id', $lowonganIds)->count();

            return view('backend.dashboard.index_penyedia', compact('lowonganHariIni', 'lowonganAktif', 'jumlah_lamaran'));
        }

        if (Auth::user()->roles[0]['name'] == 'admin-kabkota' || Auth::user()->roles[0]['name'] == 'admin-kabkota-officer') {
            $lowonganPending = $lowonganPending->where('kabkota_id', Auth::user()->admin->kabkota_id)->count();
            $lamaranBelumProses = $lamaranBelumProses->where('kabkota_penempatan_id', Auth::user()->admin->kabkota_id)->count();
            $pencariKerja = $pencariKerja->where('id_kota', Auth::user()->admin->kabkota_id)->count();
            $penyedia = $penyedia->where('id_kota', Auth::user()->admin->kabkota_id)->count();
            $bkk = $bkk->where('id_kota', Auth::user()->admin->kabkota_id)->count();

            return view('backend.dashboard.index_kabkota', compact('lowonganPending', 'lamaranBelumProses', 'pencariKerja', 'penyedia', 'bkk'));
        }

        if (Auth::user()->roles[0]['name'] == 'admin-bkk') {
            return view('backend.dashboard.index_bkk');
        }

        if (Auth::user()->roles[0]['name'] == 'admin-blk') {
            $profile = UserBlk::where('user_id', Auth::id())->first();
            $pelatihanQuery = EtamBlkPelatihan::query();
            if ($profile && (int) $profile->tipe_akun !== UserBlk::TIPE_ALL) {
                if (in_array((int) $profile->tipe_akun, [UserBlk::TIPE_ADMIN_BLK, UserBlk::TIPE_OFFICER], true)) {
                    $pelatihanQuery->where('blk_id', $profile->blk_id);
                }
            }
            $jumlahPelatihan = (clone $pelatihanQuery)->count();
            $pelatihanIds = (clone $pelatihanQuery)->pluck('id');
            $jumlahPeserta = EtamBlkPelatihanPeserta::whereIn('blk_pelatihan_id', $pelatihanIds)->count();
            $jumlahPesertaPerusahaan = EtamBlkPelatihanPesertaPerusahaan::whereIn('blk_pelatihan_id', $pelatihanIds)->count();

            return view('backend.dashboard.index_blk', compact('jumlahPelatihan', 'jumlahPeserta', 'jumlahPesertaPerusahaan'));
        }

        if (in_array(Auth::user()->roles[0]['name'], ['kepala-balai', 'admin-balai', 'petugas-balai'], true)) {
            $blkIds = EtamBlk::query()
                ->where('kode_struktur', Auth::user()->kode_struktur)
                ->pluck('id');
            $pelatihanQuery = EtamBlkPelatihan::query()->whereIn('blk_id', $blkIds);
            $jumlahPelatihan = (clone $pelatihanQuery)->count();
            $pelatihanIds = (clone $pelatihanQuery)->pluck('id');
            $jumlahPeserta = EtamBlkPelatihanPeserta::whereIn('blk_pelatihan_id', $pelatihanIds)->count();
            $jumlahPesertaPerusahaan = EtamBlkPelatihanPesertaPerusahaan::whereIn('blk_pelatihan_id', $pelatihanIds)->count();

            return view('backend.dashboard.index_blk', compact('jumlahPelatihan', 'jumlahPeserta', 'jumlahPesertaPerusahaan'));
        }

        // admin bidang HI (Seksi Syarat Kerja PP & PKB)
        if (Auth::user()->roles[0]['name'] == 'admin-bidang' && Auth::user()->kode_struktur == '41') {
            $stats = [
                'total' => EtamHiPpAjuan::count(),
                'menunggu' => EtamHiPpAjuan::where('verifikasi_admin', 0)->count(),
                'acc' => EtamHiPpAjuan::where('verifikasi_admin', 1)->count(),
                'revisi' => EtamHiPpAjuan::where('verifikasi_admin', 2)->count(),
                'bulan_ini' => EtamHiPpAjuan::whereMonth('created_at', now()->month)
                    ->whereYear('created_at', now()->year)
                    ->count(),
            ];

            $terbaru = EtamHiPpAjuan::with(['jenisAjuan:id,nama'])
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get();

            return view('backend.dashboard.index_bidanghi', compact('stats', 'terbaru'));
        }

        // kasi bidang HI (Seksi Syarat Kerja PP & PKB)
        if (Auth::user()->roles[0]['name'] == 'kepala-seksi' && Auth::user()->kode_struktur == '41') {

            $stats = [
                'total' => EtamHiPpAjuan::where('verifikasi_admin', 1)->count(),
                'menunggu' => EtamHiPpAjuan::where('verifikasi_admin', 1)
                    ->where('verifikasi_kasi', 0)->count(),
                'acc' => EtamHiPpAjuan::where('verifikasi_kasi', 1)->count(),
                'revisi' => EtamHiPpAjuan::where('verifikasi_kasi', 2)->count(),
                'bulan_ini' => EtamHiPpAjuan::where('verifikasi_admin', 1)
                    ->whereMonth('created_at', now()->month)
                    ->whereYear('created_at', now()->year)
                    ->count(),
            ];

            $terbaru = EtamHiPpAjuan::with(['jenisAjuan:id,nama'])
                ->where('verifikasi_admin', 1)
                ->orderBy('verifikasi_admin_at', 'desc')
                ->limit(5)
                ->get();

            return view('backend.dashboard.index_bidanghikasi', compact('stats', 'terbaru'));
        }

        // admin bidang K3 / Norma Kerja
        if (Auth::user()->roles[0]['name'] == 'admin-bidang'
            && in_array((string) Auth::user()->kode_struktur, ['21', '22'], true)) {
            $layanan = $this->layananStats->ringkasan();

            return view('backend.dashboard.index_bidangk3', compact('layanan'));
        }

        // petugas (pengawas) bidang K3 (Seksi K3)
        if (Auth::user()->roles[0]['name'] == 'petugas-bidang' && Auth::user()->kode_struktur == '21') {
            return view('backend.dashboard.index_bidangk3pengawas');
        }

        // Admin / Kepala Bidang Pembinaan dan Pengawasan
        if (in_array(Auth::user()->roles[0]['name'], ['admin-bidang', 'kepala-bidang'], true)
            && (string) Auth::user()->kode_struktur === '2') {
            $layanan = $this->layananStats->ringkasan();

            return view('backend.dashboard.index_kepalabidangk3', compact('layanan'));
        }

        // Kasi K3 / Norma Kerja
        if (Auth::user()->roles[0]['name'] == 'kepala-seksi'
            && in_array((string) Auth::user()->kode_struktur, ['21', '22'], true)) {
            $layanan = $this->layananStats->ringkasan();

            return view('backend.dashboard.index_bidangk3kasi', compact('layanan'));
        }

        $layanan = $this->layananStats->ringkasan();

        return view('backend.dashboard.index_bidangk3', compact('layanan'));
    }

    public function sample()
    {
        return view('backend.sample.index');
    }

    public function sampleSuketDraft(string $dok, SuketSampleDokumen $sample)
    {
        $kode = $this->sampleSuketKode($dok);

        return response($sample->renderDraftHtml($kode), 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    public function sampleSuketDsPdf(string $dok, SuketSampleDokumen $sample)
    {
        $kode = $this->sampleSuketKode($dok);
        $pdf = $sample->buatPdfDs($kode);
        $nama = $kode === EtamPjk3Suket::TTE_DOK_SUKET
            ? 'sample-ds-suket.pdf'
            : 'sample-ds-lha.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$nama.'"',
        ]);
    }

    private function sampleSuketKode(string $dok): string
    {
        $dok = strtolower(trim($dok));
        if (in_array($dok, ['lha', 'lhpp'], true)) {
            return EtamPjk3Suket::TTE_DOK_LHPP;
        }
        if ($dok === 'suket') {
            return EtamPjk3Suket::TTE_DOK_SUKET;
        }

        abort(404);
    }

    public function settingBanner()
    {
        return view('backend.setting.banner.index');
    }

    public function ubahPassword(Request $request)
    {
        // dd($request->all());
        $user = auth()->user();

        $validator = Validator::make($request->all(), [
            'current_password' => 'required',
            'new_password' => 'required|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 0, 'message' => $validator->errors()->first()]);
        }

        if (! Hash::check($request->current_password, $user->password)) {
            return response()->json(['status' => 0, 'message' => 'Password saat ini salah.']);
        }

        $user->update(['password' => Hash::make($request->new_password)]);

        return response()->json(['status' => 1, 'message' => 'Password berhasil diubah.']);
    }

    public function getKecamatan(Request $request)
    {
        $kabkotaId = $request->query('kabkota_id');

        if (! $kabkotaId) {
            return response()->json(['message' => 'kabkota_id is required'], 400);
        }

        try {
            // Ambil kecamatan berdasarkan kabkota_id
            $kecamatanList = Kecamatan::where('regency_id', $kabkotaId)
                ->select('id', 'name') // Hanya ambil field yang diperlukan
                ->get();

            return response()->json(['data' => $kecamatanList], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Internal Server Error'], 500);
        }
    }
}
