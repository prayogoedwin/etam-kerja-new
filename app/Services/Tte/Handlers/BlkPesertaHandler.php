<?php

namespace App\Services\Tte\Handlers;

use App\Models\BLK\EtamBlkPelatihanPeserta;
use App\Models\EtamStruktur;
use App\Models\EtamTte;
use App\Models\User;
use App\Services\Blk\BlkSertifikatKelulusanService;
use App\Services\Tte\TteModuleHandler;
use App\Services\Tte\TteQueue;
use Illuminate\Support\Str;

class BlkPesertaHandler implements TteModuleHandler
{
    public function __construct(
        private TteQueue $queue,
        private BlkSertifikatKelulusanService $sertifikat,
    ) {}

    public function modul(): string
    {
        return 'blk';
    }

    public function modelClass(): string
    {
        return EtamBlkPelatihanPeserta::class;
    }

    public function judul(EtamTte $tte): string
    {
        if ($tte->judul) {
            return $tte->judul;
        }

        $peserta = EtamBlkPelatihanPeserta::find($tte->id_refrensi);
        $nama = $peserta->name ?? '#'.$tte->id_refrensi;

        return $this->kodeDokumen($tte) === EtamBlkPelatihanPeserta::TTE_DOK_SERTIFIKAT
            ? 'Sertifikat Kelulusan — '.$nama
            : 'Daftar Unit Kompetensi — '.$nama;
    }

    public function nilaiStatusSukses(EtamTte $tte): mixed
    {
        return $this->kodeDokumen($tte) === EtamBlkPelatihanPeserta::TTE_DOK_SERTIFIKAT
            ? EtamBlkPelatihanPeserta::TTD_TTD_DINAS
            : EtamBlkPelatihanPeserta::TTD_TTD_UPTD;
    }

    /**
     * Implementasi BLK dari hook umum TteModuleHandler::setelahBerhasil().
     * Engine memanggil ini untuk setiap modul; di sini BLK simpan berkas TTE
     * lalu mengantri sertifikat Kepala Dinas setelah kompetensi ditandatangani.
     */
    public function setelahBerhasil(EtamTte $tte): void
    {
        $peserta = EtamBlkPelatihanPeserta::query()->with('pelatihan.blk')->find($tte->id_refrensi);
        if (! $peserta) {
            return;
        }

        $kode = $this->kodeDokumen($tte);

        if ($kode === EtamBlkPelatihanPeserta::TTE_DOK_SERTIFIKAT) {
            $peserta->ttd_dinas_at = now();
            $peserta->updated_by = $tte->user_id_tte;
            $peserta->save();

            return;
        }

        $peserta->ttd_uptd_at = now();
        $peserta->updated_by = $tte->user_id_tte;
        $peserta->save();

        $tteSertifikat = $this->queue->ajukan([
            'nama_modul' => $this->modul(),
            'nama_table' => $peserta->getTable(),
            'id_refrensi' => $peserta->id,
            'kolom_status_refrensi' => 'status_ttd',
            'id_struktur' => EtamStruktur::KODE_DINAS,
            'user_id_tujuan' => User::idKepalaDinas(),
            'kode_dokumen' => EtamBlkPelatihanPeserta::TTE_DOK_SERTIFIKAT,
            'token_verifikasi' => Str::lower(Str::random(40)),
            'judul' => 'Sertifikat Kelulusan — '.$peserta->name,
        ]);
        $pathSertifikat = $this->sertifikat->simpanDokumenTte(
            $peserta,
            EtamBlkPelatihanPeserta::TTE_DOK_SERTIFIKAT,
            false
        );
        if ($tteSertifikat->path_file_before !== $pathSertifikat) {
            $tteSertifikat->path_file_before = $pathSertifikat;
            $tteSertifikat->save();
        }
    }

    public function setelahGagal(EtamTte $tte): void
    {
        //
    }

    public function siapkanBerkasDs(EtamTte $tte): void
    {
        $peserta = EtamBlkPelatihanPeserta::query()->with('pelatihan.blk')->find($tte->id_refrensi);
        if (! $peserta) {
            return;
        }

        $this->sertifikat->pdfUntukDs($peserta, $this->kodeDokumen($tte));
    }

    public function urlDetail(EtamTte $tte): ?string
    {
        $peserta = EtamBlkPelatihanPeserta::query()->find($tte->id_refrensi);
        if (! $peserta || ! $peserta->blk_pelatihan_id) {
            return null;
        }

        return route('blk.pelatihan.peserta.show', [
            $peserta->blk_pelatihan_id,
            $peserta->id,
        ]);
    }

    private function kodeDokumen(EtamTte $tte): string
    {
        if ($tte->kode_dokumen) {
            return $tte->kode_dokumen;
        }

        if ($tte->id_struktur && $tte->id_struktur !== EtamStruktur::KODE_DINAS) {
            return EtamBlkPelatihanPeserta::TTE_DOK_KOMPETENSI;
        }

        return EtamBlkPelatihanPeserta::TTE_DOK_SERTIFIKAT;
    }
}
