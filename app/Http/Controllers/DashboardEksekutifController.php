<?php

namespace App\Http\Controllers;

use App\Models\BLK\EtamBlk;
use App\Models\BLK\EtamBlkPelatihanPeserta;
use App\Models\BLK\EtamBlkPelatihanPesertaPerusahaan;
use App\Models\HI\PP\EtamHiPpAjuan;
use App\Models\Lowongan;
use App\Models\Pengawasan\Pjk3\EtamPjk3Ajuan;
use App\Models\Pengawasan\Pjk3\EtamPjk3Suket;
use App\Models\UserBkk;
use App\Models\UserIntegrasi;
use App\Models\UserPencari;
use App\Models\UserPenyedia;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardEksekutifController extends Controller
{
    /**
     * Display executive dashboard
     */
    public function index()
    {
        $data = [
            'pencari' => $this->getPencariStats(),
            'ex_tambang' => $this->getExTambangStats(),
            'pencari_diterima' => $this->getPencariDiterimaStats(),
            'penyedia' => $this->getPenyediaStats(),
            'lowongan' => $this->getLowonganStats(),
            'pendidikan' => $this->getTopPendidikan(),
            'jurusan' => $this->getTopJurusan(),
            'bkk' => $this->getBkkStats(),
            'sektor' => $this->getTopSektor(),
            'sektor_perusahaan' => $this->getTopSektorPerusahaan(),
            'blk_pelatihan' => $this->getBlkPelatihanStats(),
            'blk_peserta' => $this->getBlkPesertaStats(),
            'pp' => $this->getPpStats(),
            'pjk3' => $this->getPjk3Stats(),
            'suket' => $this->getSuketStats(),
            'top_integrasi' => $this->getTopIntegrasi(),
            'generated_at' => now()->format('d M Y H:i:s'),
        ];

        return view('dashboard-eksekutif', $data);
    }

    /**
     * Top 5 user integrasi by volume pencari + perusahaan + lowongan.
     *
     * @return Collection<int, object{id:int,username:string,keterangan:?string,pencari:int,perusahaan:int,lowongan:int,total:int}>
     */
    private function getTopIntegrasi(): Collection
    {
        $users = UserIntegrasi::query()
            ->whereNull('deleted_at')
            ->get(['id', 'username', 'kode_integrasi', 'nama_instansi', 'keterangan']);

        if ($users->isEmpty()) {
            return collect();
        }

        $ids = $users->pluck('id');

        $pencariCounts = DB::table('users_pencari')
            ->whereNull('deleted_at')
            ->whereIn('id_integration', $ids)
            ->select('id_integration', DB::raw('COUNT(*) as total'))
            ->groupBy('id_integration')
            ->pluck('total', 'id_integration');

        $perusahaanCounts = DB::table('users_penyedia')
            ->whereNull('deleted_at')
            ->whereIn('id_integration', $ids)
            ->select('id_integration', DB::raw('COUNT(*) as total'))
            ->groupBy('id_integration')
            ->pluck('total', 'id_integration');

        $lowonganCounts = collect();
        if (Schema::hasColumn('etam_lowongan', 'id_integration')) {
            $lowonganCounts = DB::table('etam_lowongan as l')
                ->leftJoin('users_penyedia as p', function ($join) {
                    $join->on('p.user_id', '=', 'l.posted_by')
                        ->whereNull('p.deleted_at');
                })
                ->whereNull('l.deleted_at')
                ->where(function ($q) use ($ids) {
                    $q->whereIn('l.id_integration', $ids)
                        ->orWhereIn('p.id_integration', $ids);
                })
                ->selectRaw('COALESCE(l.id_integration, p.id_integration) as id_integration, COUNT(DISTINCT l.id) as total')
                ->groupByRaw('COALESCE(l.id_integration, p.id_integration)')
                ->pluck('total', 'id_integration');
        } else {
            $lowonganCounts = DB::table('etam_lowongan as l')
                ->join('users_penyedia as p', 'p.user_id', '=', 'l.posted_by')
                ->whereNull('l.deleted_at')
                ->whereNull('p.deleted_at')
                ->whereIn('p.id_integration', $ids)
                ->select('p.id_integration', DB::raw('COUNT(DISTINCT l.id) as total'))
                ->groupBy('p.id_integration')
                ->pluck('total', 'id_integration');
        }

        return $users
            ->map(function ($user) use ($pencariCounts, $perusahaanCounts, $lowonganCounts) {
                $pencari = (int) ($pencariCounts[$user->id] ?? 0);
                $perusahaan = (int) ($perusahaanCounts[$user->id] ?? 0);
                $lowongan = (int) ($lowonganCounts[$user->id] ?? 0);

                return (object) [
                    'id' => (int) $user->id,
                    'username' => $user->username,
                    'kode_integrasi' => $user->kode_integrasi,
                    'nama_instansi' => $user->nama_instansi,
                    'keterangan' => $user->keterangan,
                    'pencari' => $pencari,
                    'perusahaan' => $perusahaan,
                    'lowongan' => $lowongan,
                    'total' => $pencari + $perusahaan + $lowongan,
                ];
            })
            ->filter(fn ($row) => $row->total > 0)
            ->sortByDesc('total')
            ->take(5)
            ->values();
    }

    /**
     * Get pencari kerja statistics (yang belum diterima)
     */
    private function getPencariStats()
    {
        $baseQuery = UserPencari::whereNull('deleted_at')
            ->where('is_diterima', 0);

        $total = (clone $baseQuery)->count();

        $genderStats = (clone $baseQuery)
            ->select('gender', DB::raw('COUNT(*) as total'))
            ->groupBy('gender')
            ->pluck('total', 'gender')
            ->toArray();

        $lakiLaki = $genderStats['L'] ?? $genderStats['Laki-laki'] ?? $genderStats['1'] ?? 0;
        $perempuan = $genderStats['P'] ?? $genderStats['Perempuan'] ?? $genderStats['2'] ?? 0;

        $disabilitasTotal = (clone $baseQuery)
            ->where('disabilitas', 1)
            ->count();

        $nonDisabilitasTotal = (clone $baseQuery)
            ->where(function ($query) {
                $query->whereNull('disabilitas')
                    ->orWhere('disabilitas', '!=', 1);
            })
            ->count();

        $disabilitasByGender = (clone $baseQuery)
            ->where('disabilitas', 1)
            ->select('gender', DB::raw('COUNT(*) as total'))
            ->groupBy('gender')
            ->pluck('total', 'gender')
            ->toArray();

        $disabilitasLakiLaki = $disabilitasByGender['L'] ?? $disabilitasByGender['Laki-laki'] ?? $disabilitasByGender['1'] ?? 0;
        $disabilitasPerempuan = $disabilitasByGender['P'] ?? $disabilitasByGender['Perempuan'] ?? $disabilitasByGender['2'] ?? 0;

        $topKota = (clone $baseQuery)
            ->join('etam_kabkota', 'users_pencari.id_kota', '=', 'etam_kabkota.id')
            ->select('etam_kabkota.name as nama', DB::raw('COUNT(*) as total'))
            ->groupBy('etam_kabkota.id', 'etam_kabkota.name')
            ->orderByDesc('total')
            ->limit(3)
            ->get();

        return [
            'total' => $total,
            'laki_laki' => $lakiLaki,
            'perempuan' => $perempuan,
            'disabilitas_total' => $disabilitasTotal,
            'non_disabilitas_total' => $nonDisabilitasTotal,
            'disabilitas_laki_laki' => $disabilitasLakiLaki,
            'disabilitas_perempuan' => $disabilitasPerempuan,
            'top_kota' => $topKota,
        ];
    }

    /**
     * Get pencari kerja ex-tambang statistics
     */
    private function getExTambangStats()
    {
        $baseQuery = UserPencari::whereNull('deleted_at')
            ->where('is_diterima', 0)
            ->where('ex_tambang', '1');

        $total = (clone $baseQuery)->count();

        $genderStats = (clone $baseQuery)
            ->select('gender', DB::raw('COUNT(*) as total'))
            ->groupBy('gender')
            ->pluck('total', 'gender')
            ->toArray();

        $lakiLaki = $genderStats['L'] ?? $genderStats['Laki-laki'] ?? $genderStats['1'] ?? 0;
        $perempuan = $genderStats['P'] ?? $genderStats['Perempuan'] ?? $genderStats['2'] ?? 0;

        return [
            'total' => $total,
            'laki_laki' => $lakiLaki,
            'perempuan' => $perempuan,
        ];
    }

    /**
     * Get pencari yang sudah diterima kerja
     */
    private function getPencariDiterimaStats()
    {
        // Total pencari yang sudah diterima (is_diterima = 1)
        $totalDiterima = UserPencari::whereNull('deleted_at')
            ->where('is_diterima', 1)
            ->count();

        // Total yang ditempatkan via aplikasi (lamaran dengan progres_id = 3)
        $totalDitempatkan = DB::table('etam_lamaran')
            ->whereNull('etam_lamaran.deleted_at')
            ->where('etam_lamaran.progres_id', 3)
            ->count();

        return [
            'total_diterima' => $totalDiterima,
            'total_ditempatkan' => $totalDitempatkan,
        ];
    }

    /**
     * Get penyedia/perusahaan statistics
     */
    private function getPenyediaStats()
    {
        $baseQuery = UserPenyedia::whereNull('deleted_at');

        $total = (clone $baseQuery)->count();

        // Top 10 kota
        $topKota = (clone $baseQuery)
            ->join('etam_kabkota', 'users_penyedia.id_kota', '=', 'etam_kabkota.id')
            ->select('etam_kabkota.name as nama', DB::raw('COUNT(*) as total'))
            ->groupBy('etam_kabkota.id', 'etam_kabkota.name')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        return [
            'total' => $total,
            'top_kota' => $topKota,
        ];
    }

    /**
     * Get lowongan statistics
     */
    private function getLowonganStats()
    {
        $today = Carbon::now()->format('Y-m-d');

        $baseQuery = Lowongan::whereNull('deleted_at')
            ->where('status_id', 1)
            ->where('tanggal_end', '>=', $today);

        $total = (clone $baseQuery)->count();

        $kebutuhan = (clone $baseQuery)
            ->select(
                DB::raw('COALESCE(SUM(jumlah_pria), 0) as total_pria'),
                DB::raw('COALESCE(SUM(jumlah_wanita), 0) as total_wanita')
            )
            ->first();

        // Top 5 kota lowongan
        $topKota = (clone $baseQuery)
            ->join('etam_kabkota', 'etam_lowongan.kabkota_id', '=', 'etam_kabkota.id')
            ->select('etam_kabkota.name as nama', DB::raw('COUNT(*) as total'))
            ->groupBy('etam_kabkota.id', 'etam_kabkota.name')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        // Lamaran dalam proses
        $lamaranProses = DB::table('etam_lamaran')
            ->whereNull('etam_lamaran.deleted_at')
            ->whereIn('etam_lamaran.progres_id', [1, 2, 4])
            ->join('etam_lowongan', 'etam_lamaran.lowongan_id', '=', 'etam_lowongan.id')
            ->whereNull('etam_lowongan.deleted_at')
            ->where('etam_lowongan.status_id', 1)
            ->where('etam_lowongan.tanggal_end', '>=', $today)
            ->count();

        // Detail lamaran per status
        $lamaranDetail = DB::table('etam_lamaran')
            ->whereNull('etam_lamaran.deleted_at')
            ->join('etam_lowongan', 'etam_lamaran.lowongan_id', '=', 'etam_lowongan.id')
            ->whereNull('etam_lowongan.deleted_at')
            ->where('etam_lowongan.status_id', 1)
            ->where('etam_lowongan.tanggal_end', '>=', $today)
            ->join('etam_progres', 'etam_lamaran.progres_id', '=', 'etam_progres.id')
            ->select('etam_progres.name as status', 'etam_progres.kode', DB::raw('COUNT(*) as total'))
            ->groupBy('etam_progres.id', 'etam_progres.name', 'etam_progres.kode')
            ->orderBy('etam_progres.kode')
            ->get();

        return [
            'total' => $total,
            'kebutuhan_pria' => $kebutuhan->total_pria ?? 0,
            'kebutuhan_wanita' => $kebutuhan->total_wanita ?? 0,
            'top_kota' => $topKota,
            'lamaran_proses' => $lamaranProses,
            'lamaran_detail' => $lamaranDetail,
        ];
    }

    /**
     * Get top 5 pendidikan
     */
    private function getTopPendidikan()
    {
        return UserPencari::whereNull('users_pencari.deleted_at')
            ->where('users_pencari.is_diterima', 0)
            ->whereNotNull('users_pencari.id_pendidikan')
            ->join('etam_pendidikan', 'users_pencari.id_pendidikan', '=', 'etam_pendidikan.id')
            ->select('etam_pendidikan.name as nama', DB::raw('COUNT(*) as total'))
            ->groupBy('etam_pendidikan.id', 'etam_pendidikan.name')
            ->orderByDesc('total')
            ->limit(5)
            ->get();
    }

    /**
     * Get top 5 jurusan
     */
    private function getTopJurusan()
    {
        return UserPencari::whereNull('users_pencari.deleted_at')
            ->where('users_pencari.is_diterima', 0)
            ->whereNotNull('users_pencari.id_jurusan')
            ->join('etam_jurusan', 'users_pencari.id_jurusan', '=', 'etam_jurusan.id')
            ->select('etam_jurusan.nama', DB::raw('COUNT(*) as total'))
            ->groupBy('etam_jurusan.id', 'etam_jurusan.nama')
            ->orderByDesc('total')
            ->limit(5)
            ->get();
    }

    /**
     * Get BKK statistics for province dashboard.
     */
    private function getBkkStats()
    {
        $baseQuery = UserBkk::whereNull('deleted_at');

        $total = (clone $baseQuery)->count();

        $topKabkota = (clone $baseQuery)
            ->join('etam_kabkota', 'users_bkk.id_kota', '=', 'etam_kabkota.id')
            ->select('etam_kabkota.name as nama', DB::raw('COUNT(*) as total'))
            ->groupBy('etam_kabkota.id', 'etam_kabkota.name')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        return [
            'total' => $total,
            'top_kabkota' => $topKabkota,
        ];
    }

    /**
     * Get top 5 sektor lowongan
     */
    private function getTopSektor()
    {
        $today = Carbon::now()->format('Y-m-d');

        return Lowongan::whereNull('etam_lowongan.deleted_at')
            ->where('etam_lowongan.status_id', 1)
            ->where('etam_lowongan.tanggal_end', '>=', $today)
            ->whereNotNull('etam_lowongan.sektor_id')
            ->join('etam_sektor', 'etam_lowongan.sektor_id', '=', 'etam_sektor.id')
            ->select('etam_sektor.name as nama', DB::raw('COUNT(*) as total'))
            ->groupBy('etam_sektor.id', 'etam_sektor.name')
            ->orderByDesc('total')
            ->limit(5)
            ->get();
    }

    /**
     * Get top 5 sektor perusahaan
     */
    private function getTopSektorPerusahaan()
    {
        return UserPenyedia::whereNull('users_penyedia.deleted_at')
            ->whereNotNull('users_penyedia.id_sektor')
            ->join('etam_sektor', 'users_penyedia.id_sektor', '=', 'etam_sektor.id')
            ->select('etam_sektor.name as nama', DB::raw('COUNT(*) as total'))
            ->groupBy('etam_sektor.id', 'etam_sektor.name')
            ->orderByDesc('total')
            ->limit(5)
            ->get();
    }

    /**
     * Jumlah pelatihan per lembaga BLK.
     *
     * @return array{total: int, per_blk: Collection<int, object>}
     */
    private function getBlkPelatihanStats(): array
    {
        $perBlk = EtamBlk::query()
            ->whereNull('etam_blk.deleted_at')
            ->leftJoin('etam_blk_pelatihan', function ($join) {
                $join->on('etam_blk.id', '=', 'etam_blk_pelatihan.blk_id')
                    ->whereNull('etam_blk_pelatihan.deleted_at');
            })
            ->select(
                'etam_blk.id',
                'etam_blk.nama_lembaga as nama',
                DB::raw('COUNT(etam_blk_pelatihan.id) as total')
            )
            ->groupBy('etam_blk.id', 'etam_blk.nama_lembaga')
            ->orderBy('etam_blk.nama_lembaga')
            ->get();

        return [
            'total' => (int) $perBlk->sum('total'),
            'per_blk' => $perBlk,
        ];
    }

    /**
     * Ringkasan pendaftar pelatihan BLK (pencari + perusahaan).
     *
     * @return array{pendaftar: int, diterima: int, lulus: int}
     */
    private function getBlkPesertaStats(): array
    {
        $hitung = function (string $model) {
            /** @var class-string<Model> $model */
            $base = $model::query()->whereNull('deleted_at');

            return [
                'pendaftar' => (clone $base)->count(),
                'diterima' => (clone $base)->where('status_pendaftaran', EtamBlkPelatihanPeserta::STATUS_DITERIMA)->count(),
                'lulus' => (clone $base)->where('status_pendaftaran', EtamBlkPelatihanPeserta::STATUS_LULUS)->count(),
            ];
        };

        $pencari = $hitung(EtamBlkPelatihanPeserta::class);
        $perusahaan = $hitung(EtamBlkPelatihanPesertaPerusahaan::class);

        return [
            'pendaftar' => $pencari['pendaftar'] + $perusahaan['pendaftar'],
            'diterima' => $pencari['diterima'] + $perusahaan['diterima'],
            'lulus' => $pencari['lulus'] + $perusahaan['lulus'],
        ];
    }

    /**
     * Ringkasan pengajuan Peraturan Perusahaan.
     *
     * @return array{total: int, proses: int, terbit_sk: int}
     */
    private function getPpStats(): array
    {
        $base = EtamHiPpAjuan::query()->whereNull('deleted_at');
        $total = (clone $base)->count();
        $terbitSk = (clone $base)
            ->where('verifikasi_admin', 8)
            ->where('verifikasi_kasi', 8)
            ->count();

        return [
            'total' => $total,
            'proses' => max(0, $total - $terbitSk),
            'terbit_sk' => $terbitSk,
        ];
    }

    /**
     * Ringkasan PJK3 terverifikasi (ACC) — aktif vs nonaktif menurut masa berlaku.
     *
     * @return array{total: int, aktif: int, nonaktif: int}
     */
    private function getPjk3Stats(): array
    {
        $latestIds = EtamPjk3Ajuan::query()
            ->whereNull('deleted_at')
            ->where('status_verifikasi', EtamPjk3Ajuan::STATUS_ACC)
            ->select(DB::raw('MAX(id) as id'))
            ->groupBy('penyedia_id')
            ->pluck('id');

        $ajuan = EtamPjk3Ajuan::query()
            ->whereIn('id', $latestIds)
            ->get(['id', 'masa_berlaku', 'status_verifikasi']);

        $aktif = $ajuan->filter(fn (EtamPjk3Ajuan $row) => ! $row->isExpired())->count();
        $total = $ajuan->count();

        return [
            'total' => $total,
            'aktif' => $aktif,
            'nonaktif' => max(0, $total - $aktif),
        ];
    }

    /**
     * Ringkasan ajuan SUKET K3.
     *
     * @return array{total: int, proses: int, layak: int, tidak_layak: int}
     */
    private function getSuketStats(): array
    {
        $base = EtamPjk3Suket::query()->whereNull('deleted_at');
        $total = (clone $base)->count();
        $proses = (clone $base)
            ->where('status', '<', EtamPjk3Suket::STATUS_TTD_KADIS)
            ->count();
        $layak = (clone $base)
            ->where('status', EtamPjk3Suket::STATUS_TTD_KADIS)
            ->where('is_layak', 1)
            ->count();
        $tidakLayak = (clone $base)
            ->where('status', EtamPjk3Suket::STATUS_TTD_KADIS)
            ->where('is_layak', 0)
            ->count();

        return [
            'total' => $total,
            'proses' => $proses,
            'layak' => $layak,
            'tidak_layak' => $tidakLayak,
        ];
    }
}
