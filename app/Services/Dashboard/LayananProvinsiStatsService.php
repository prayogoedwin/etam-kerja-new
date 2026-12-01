<?php

namespace App\Services\Dashboard;

use App\Models\BLK\EtamBlkPelatihan;
use App\Models\BLK\EtamBlkPelatihanPeserta;
use App\Models\BLK\EtamBlkPelatihanPesertaPerusahaan;
use App\Models\EtamTte;
use App\Models\HI\PP\EtamHiPpAjuan;
use App\Models\Pengawasan\Pjk3\EtamPjk3Ajuan;
use App\Models\Pengawasan\Pjk3\EtamPjk3Suket;
use Illuminate\Support\Facades\DB;

class LayananProvinsiStatsService
{
    /**
     * @return array{
     *   pp: array{total: int, ttd_kadis: int},
     *   pjk3: array{total: int},
     *   suket: array{total: int, layak_ttd_kadis: int},
     *   pelatihan: array{total: int, pendaftar: int, diterima: int, lulus: int}
     * }
     */
    public function ringkasan(): array
    {
        return [
            'pp' => $this->ppStats(),
            'pjk3' => $this->pjk3Stats(),
            'suket' => $this->suketStats(),
            'pelatihan' => $this->pelatihanStats(),
        ];
    }

    /**
     * @return array{total: int, ttd_kadis: int}
     */
    public function ppStats(): array
    {
        $base = EtamHiPpAjuan::query()->whereNull('deleted_at');
        $total = (clone $base)->count();

        $selesaiSk = (clone $base)
            ->where('verifikasi_admin', 8)
            ->where('verifikasi_kasi', 8)
            ->count();

        $ttdBerhasil = (int) EtamTte::query()
            ->where('nama_modul', 'hi_pp')
            ->where('nama_table', 'etam_hi_pp_ajuan')
            ->where('status', EtamTte::STATUS_BERHASIL)
            ->whereNotNull('path_file_after')
            ->where('path_file_after', '!=', '')
            ->distinct()
            ->count('id_refrensi');

        return [
            'total' => $total,
            'ttd_kadis' => max($selesaiSk, $ttdBerhasil),
        ];
    }

    /**
     * @return array{total: int}
     */
    public function pjk3Stats(): array
    {
        $latestIds = EtamPjk3Ajuan::query()
            ->whereNull('deleted_at')
            ->where('status_verifikasi', EtamPjk3Ajuan::STATUS_ACC)
            ->select(DB::raw('MAX(id) as id'))
            ->groupBy('penyedia_id')
            ->pluck('id');

        return [
            'total' => $latestIds->count(),
        ];
    }

    /**
     * @return array{total: int, layak_ttd_kadis: int}
     */
    public function suketStats(): array
    {
        $base = EtamPjk3Suket::query()->whereNull('deleted_at');

        return [
            'total' => (clone $base)->count(),
            'layak_ttd_kadis' => (clone $base)
                ->where('status', EtamPjk3Suket::STATUS_TTD_KADIS)
                ->where('is_layak', 1)
                ->count(),
        ];
    }

    /**
     * @return array{total: int, pendaftar: int, diterima: int, lulus: int}
     */
    public function pelatihanStats(): array
    {
        $total = EtamBlkPelatihan::query()->whereNull('deleted_at')->count();

        $hitung = function (string $model): array {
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
            'total' => $total,
            'pendaftar' => $pencari['pendaftar'] + $perusahaan['pendaftar'],
            'diterima' => $pencari['diterima'] + $perusahaan['diterima'],
            'lulus' => $pencari['lulus'] + $perusahaan['lulus'],
        ];
    }
}
