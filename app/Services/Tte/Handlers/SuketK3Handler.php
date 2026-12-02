<?php

namespace App\Services\Tte\Handlers;

use App\Models\EtamStruktur;
use App\Models\EtamTte;
use App\Models\Pengawasan\Pjk3\EtamPjk3Suket;
use App\Models\Pengawasan\Pjk3\EtamPjk3SuketRiwayat;
use App\Models\User;
use App\Services\Pengawasan\SuketDokumenTteService;
use App\Services\Pengawasan\SuketRiwayatService;
use App\Services\Tte\TteModuleHandler;
use App\Services\Tte\TteQueue;
use Illuminate\Support\Str;

class SuketK3Handler implements TteModuleHandler
{
    public function __construct(
        private TteQueue $queue,
        private SuketDokumenTteService $dokumen,
        private SuketRiwayatService $riwayat,
    ) {}

    public function modul(): string
    {
        return 'suket_k3';
    }

    public function modelClass(): string
    {
        return EtamPjk3Suket::class;
    }

    public function judul(EtamTte $tte): string
    {
        if ($tte->judul) {
            return $tte->judul;
        }

        $suket = EtamPjk3Suket::query()->with('profilPerusahaan')->find($tte->id_refrensi);
        $nama = $suket?->profilPerusahaan?->name ?? '#'.$tte->id_refrensi;

        return EtamPjk3Suket::isKodeDokumenSuket($this->kodeDokumen($tte))
            ? 'Suket Layak K3 — '.$nama
            : 'LHA K3 — '.$nama;
    }

    public function nilaiStatusSukses(EtamTte $tte): mixed
    {
        $suket = EtamPjk3Suket::query()->find($tte->id_refrensi);
        $current = (int) ($suket?->status ?? EtamPjk3Suket::STATUS_DRAFT);

        if ($this->adalahTteKadis($tte)) {
            if ($this->kadisSelesai((int) $tte->id_refrensi)) {
                return EtamPjk3Suket::STATUS_TTD_KADIS;
            }

            return max($current, EtamPjk3Suket::STATUS_ACC_KABID);
        }

        if ($this->pengawasSelesai((int) $tte->id_refrensi)) {
            return EtamPjk3Suket::STATUS_TTD_PENGAWAS;
        }

        return max($current, EtamPjk3Suket::STATUS_DRAFT);
    }

    public function setelahBerhasil(EtamTte $tte): void
    {
        $suket = EtamPjk3Suket::query()->with(['pengawas', 'profilPerusahaan'])->find($tte->id_refrensi);
        if (! $suket) {
            return;
        }

        if ($this->adalahTteKadis($tte)) {
            if (! $this->kadisSelesai($suket->id)) {
                return;
            }

            $dari = (int) $suket->status;
            $suket->ttd_kadis_at = now();
            $suket->updated_by = $tte->user_id_tte;
            $suket->status = EtamPjk3Suket::STATUS_TTD_KADIS;
            $suket->save();

            $this->riwayat->catat(
                $suket,
                EtamPjk3SuketRiwayat::AKSI_TTE_KADIS,
                $dari,
                EtamPjk3Suket::STATUS_TTD_KADIS,
                'Suket berhasil ditandatangani Kepala Dinas',
                $tte->user_id_tte ? (int) $tte->user_id_tte : null,
            );

            return;
        }

        if ($this->kodeDokumen($tte) === EtamPjk3Suket::TTE_DOK_LHPP) {
            $suket->ttd_pengawas_at = $suket->ttd_pengawas_at ?: now();
            $suket->updated_by = $tte->user_id_tte;
            $suket->save();
        }

        if (! $this->pengawasSelesai($suket->id)) {
            return;
        }

        $dari = (int) $suket->status;
        if ($dari < EtamPjk3Suket::STATUS_TTD_PENGAWAS) {
            $suket->status = EtamPjk3Suket::STATUS_TTD_PENGAWAS;
            $suket->ttd_pengawas_at = $suket->ttd_pengawas_at ?: now();
            $suket->updated_by = $tte->user_id_tte;
            $suket->save();
        }

        $this->riwayat->catat(
            $suket,
            EtamPjk3SuketRiwayat::AKSI_TTE_PENGAWAS,
            $dari,
            EtamPjk3Suket::STATUS_TTD_PENGAWAS,
            'LHA dan Suket berhasil ditandatangani pengawas. Menunggu admin mengajukan ke Kasi.',
            $tte->user_id_tte ? (int) $tte->user_id_tte : null,
        );
    }

    public function setelahGagal(EtamTte $tte): void
    {
        //
    }

    public function siapkanBerkasDs(EtamTte $tte): void
    {
        if ($this->adalahTteKadis($tte)) {
            return;
        }

        $suket = EtamPjk3Suket::query()->find($tte->id_refrensi);
        if (! $suket) {
            return;
        }

        $path = $this->dokumen->simpanDokumenTte($suket, $this->kodeDokumen($tte), false);
        if ($tte->path_file_before !== $path) {
            $tte->path_file_before = $path;
            $tte->save();
        }
    }

    public function ajukanPengawas(EtamPjk3Suket $suket): void
    {
        $suket->loadMissing(['pengawas', 'profilPerusahaan', 'perangkat.jenis']);
        $pengawas = $suket->pengawas;
        $idPengawas = $pengawas?->id ?: $suket->pengawas_id;
        $kodeStruktur = $pengawas?->kode_struktur ? (string) $pengawas->kode_struktur : null;
        $nama = $suket->profilPerusahaan->name ?? $suket->nama_alat;

        $daftarKode = [EtamPjk3Suket::TTE_DOK_LHPP];
        if ($suket->perangkat->isNotEmpty()) {
            foreach ($suket->perangkat as $alat) {
                $daftarKode[] = EtamPjk3Suket::kodeDokumenSuket((int) $alat->id);
            }
        } else {
            $daftarKode[] = EtamPjk3Suket::TTE_DOK_SUKET;
        }

        foreach ($daftarKode as $kode) {
            $judul = EtamPjk3Suket::isKodeDokumenSuket($kode)
                ? 'Suket Layak K3 — '.$nama.$this->judulSuffixPerangkat($suket, $kode)
                : 'LHA K3 — '.$nama;

            $tte = $this->queue->ajukan([
                'nama_modul' => $this->modul(),
                'nama_table' => $suket->getTable(),
                'id_refrensi' => $suket->id,
                'kolom_status_refrensi' => 'status',
                'id_struktur' => $kodeStruktur,
                'user_id_tujuan' => $idPengawas,
                'kode_dokumen' => $kode,
                'token_verifikasi' => Str::lower(Str::random(40)),
                'judul' => $judul,
            ]);
            $path = $this->dokumen->simpanDokumenTte($suket, $kode, false);
            if ($tte->path_file_before !== $path) {
                $tte->path_file_before = $path;
                $tte->save();
            }
        }
    }

    public function ajukanKadisSetelahAccKabid(EtamPjk3Suket $suket): void
    {
        $suket->loadMissing(['profilPerusahaan', 'perangkat.jenis']);
        $nama = $suket->profilPerusahaan->name ?? $suket->nama_alat;

        $kodeList = $suket->perangkat->isNotEmpty()
            ? $suket->perangkat->map(fn ($alat) => EtamPjk3Suket::kodeDokumenSuket((int) $alat->id))->all()
            : [EtamPjk3Suket::TTE_DOK_SUKET];

        foreach ($kodeList as $kode) {
            $pathAfter = EtamTte::query()
                ->where('nama_modul', $this->modul())
                ->where('id_refrensi', $suket->id)
                ->where('kode_dokumen', $kode)
                ->where('status', EtamTte::STATUS_BERHASIL)
                ->where(function ($q) {
                    $q->whereNull('id_struktur')
                        ->orWhere('id_struktur', '!=', EtamStruktur::KODE_DINAS);
                })
                ->orderByDesc('id')
                ->value('path_file_after');

            if (! is_string($pathAfter) || $pathAfter === '') {
                $pathAfter = $this->dokumen->simpanDokumenTte($suket, $kode, false);
            }

            $this->queue->ajukan([
                'nama_modul' => $this->modul(),
                'nama_table' => $suket->getTable(),
                'id_refrensi' => $suket->id,
                'kolom_status_refrensi' => 'status',
                'id_struktur' => EtamStruktur::KODE_DINAS,
                'user_id_tujuan' => User::idKepalaDinas(),
                'kode_dokumen' => $kode,
                'path_file_before' => $pathAfter,
                'token_verifikasi' => Str::lower(Str::random(40)),
                'judul' => 'Suket Layak K3 — '.$nama.$this->judulSuffixPerangkat($suket, $kode),
            ]);
        }
    }

    private function pengawasSelesai(int $suketId): bool
    {
        $suket = EtamPjk3Suket::query()->with('perangkat')->find($suketId);
        if (! $suket) {
            return false;
        }

        $berhasil = EtamTte::query()
            ->where('nama_modul', $this->modul())
            ->where('id_refrensi', $suketId)
            ->where('status', EtamTte::STATUS_BERHASIL)
            ->where(function ($q) {
                $q->whereNull('id_struktur')
                    ->orWhere('id_struktur', '!=', EtamStruktur::KODE_DINAS);
            })
            ->pluck('kode_dokumen');

        if (! $berhasil->contains(EtamPjk3Suket::TTE_DOK_LHPP)) {
            return false;
        }

        if ($suket->perangkat->isEmpty()) {
            return $berhasil->contains(EtamPjk3Suket::TTE_DOK_SUKET);
        }

        foreach ($suket->perangkat as $alat) {
            if (! $berhasil->contains(EtamPjk3Suket::kodeDokumenSuket((int) $alat->id))) {
                return false;
            }
        }

        return true;
    }

    private function kadisSelesai(int $suketId): bool
    {
        $suket = EtamPjk3Suket::query()->with('perangkat')->find($suketId);
        if (! $suket) {
            return false;
        }

        $query = EtamTte::query()
            ->where('nama_modul', $this->modul())
            ->where('id_refrensi', $suketId)
            ->where('status', EtamTte::STATUS_BERHASIL)
            ->where('id_struktur', EtamStruktur::KODE_DINAS);

        if ($suket->perangkat->isEmpty()) {
            return (clone $query)->where('kode_dokumen', EtamPjk3Suket::TTE_DOK_SUKET)->exists();
        }

        foreach ($suket->perangkat as $alat) {
            $ada = (clone $query)
                ->where('kode_dokumen', EtamPjk3Suket::kodeDokumenSuket((int) $alat->id))
                ->exists();
            if (! $ada) {
                return false;
            }
        }

        return true;
    }

    public function urlDetail(EtamTte $tte): ?string
    {
        $id = (int) $tte->id_refrensi;
        if ($id < 1 || ! EtamPjk3Suket::query()->whereKey($id)->exists()) {
            return null;
        }

        return route('pengawasan.suket.admin.show', $id);
    }

    private function adalahTteKadis(EtamTte $tte): bool
    {
        return (string) $tte->id_struktur === EtamStruktur::KODE_DINAS;
    }

    private function kodeDokumen(EtamTte $tte): string
    {
        if ($tte->kode_dokumen) {
            return $tte->kode_dokumen;
        }

        return $this->adalahTteKadis($tte)
            ? EtamPjk3Suket::TTE_DOK_SUKET
            : EtamPjk3Suket::TTE_DOK_LHPP;
    }

    private function judulSuffixPerangkat(EtamPjk3Suket $suket, string $kode): string
    {
        $perangkatId = EtamPjk3Suket::perangkatIdDariKodeDokumen($kode);
        if (! $perangkatId) {
            return '';
        }

        $alat = $suket->perangkat->firstWhere('id', $perangkatId);
        if (! $alat) {
            return '';
        }

        $nama = trim((string) ($alat->nama ?: ($alat->jenis->nama ?? '')));

        return $nama !== '' ? ' ('.$nama.')' : '';
    }
}
