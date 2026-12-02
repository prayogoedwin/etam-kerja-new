<?php

namespace App\Services\Pengawasan;

use App\Models\EtamStruktur;
use App\Models\EtamTte;
use App\Models\Pengawasan\Pjk3\EtamPjk3Suket;
use App\Models\User;
use App\Services\Tte\TteVerifikasi;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class SuketDokumenTteService
{
    public const BSRE_TEKS = "Dokumen ini telah ditandatangani secara elektronik menggunakan sertifikat elektronik\nyang diterbitkan oleh Balai Sertifikasi Elektronik (BSrE), Badan Siber dan Sandi Negara (BSSN).";

    public function pathDokumenTte(int $suketId, string $kodeDokumen, bool $sudahTte = false, ?Carbon $waktu = null): string
    {
        $waktu ??= now();
        if (EtamPjk3Suket::isKodeDokumenSuket($kodeDokumen)) {
            $suffix = EtamPjk3Suket::perangkatIdDariKodeDokumen($kodeDokumen);
            $nama = $suffix
                ? 'suket_tte_'.$suketId.'_'.$suffix.'.pdf'
                : 'suket_tte_'.$suketId.'.pdf';
        } else {
            $nama = 'lhpp_tte_'.$suketId.'.pdf';
        }

        return sprintf(
            'tte/%s/suket_k3/%s/%s/%s',
            $sudahTte ? 'after' : 'before',
            $waktu->format('Y'),
            $waktu->format('m'),
            $nama
        );
    }

    public function simpanDokumenTte(EtamPjk3Suket $suket, string $kodeDokumen, bool $sudahTte = false): string
    {
        $path = $this->pathDokumenTte($suket->id, $kodeDokumen, $sudahTte);
        Storage::disk('local')->put($path, $this->buatPdfDokumen($suket, $kodeDokumen));

        return $path;
    }

    /**
     * PDF yang dikirim / akan dikirim ke DS: pakai berkas antrian bila ada, else generate ulang.
     */
    public function pdfUntukDs(EtamPjk3Suket $suket, string $kodeDokumen): string
    {
        $path = $this->pathFileBefore($suket, $kodeDokumen);
        if ($path) {
            return (string) Storage::disk('local')->get($path);
        }

        $pdf = $this->buatPdfDokumen($suket, $kodeDokumen);

        $tte = EtamTte::query()
            ->where('nama_modul', 'suket_k3')
            ->where('id_refrensi', $suket->id)
            ->where('kode_dokumen', $kodeDokumen)
            ->where('status', EtamTte::STATUS_MENUNGGU)
            ->orderByDesc('id')
            ->first();

        if ($tte) {
            $simpan = $tte->path_file_before ?: $this->pathDokumenTte($suket->id, $kodeDokumen, false);
            Storage::disk('local')->put($simpan, $pdf);
            if ($tte->path_file_before !== $simpan) {
                $tte->path_file_before = $simpan;
                $tte->save();
            }
        }

        return $pdf;
    }

    public function pathFileBefore(EtamPjk3Suket $suket, string $kodeDokumen): ?string
    {
        $rows = EtamTte::query()
            ->where('nama_modul', 'suket_k3')
            ->where('id_refrensi', $suket->id)
            ->where('kode_dokumen', $kodeDokumen)
            ->whereNotNull('path_file_before')
            ->where('path_file_before', '!=', '')
            ->orderByDesc('id')
            ->get(['path_file_before']);

        foreach ($rows as $row) {
            $path = $row->path_file_before;
            if (is_string($path) && $path !== '' && Storage::disk('local')->exists($path)) {
                return $path;
            }
        }

        return null;
    }

    public function buatPdfDokumen(EtamPjk3Suket $suket, string $kodeDokumen): string
    {
        $suket->loadMissing([
            'profilPjk3', 'profilPerusahaan', 'kategori', 'ahliK3Kategori', 'jenis',
            'pengawas.admin', 'perangkat.jenis', 'perangkat.uji',
        ]);
        $view = EtamPjk3Suket::isKodeDokumenSuket($kodeDokumen)
            ? 'backend.pengawasan.pjk3.suket.cetak-suket'
            : 'backend.pengawasan.pjk3.suket.cetak-lhpp';

        $qr = app(TteVerifikasi::class)->untukDokumen('suket_k3', (int) $suket->id, $kodeDokumen);
        $kadis = $this->kepalaDinas();
        $slotTte = 'pengawas';
        $tteMenunggu = EtamTte::query()
            ->where('nama_modul', 'suket_k3')
            ->where('id_refrensi', $suket->id)
            ->where('kode_dokumen', $kodeDokumen)
            ->where('status', EtamTte::STATUS_MENUNGGU)
            ->orderByDesc('id')
            ->first();
        if ($tteMenunggu && (string) $tteMenunggu->id_struktur === EtamStruktur::KODE_DINAS) {
            $slotTte = 'kadis';
        }

        $fokusPerangkat = null;
        $perangkatId = EtamPjk3Suket::perangkatIdDariKodeDokumen($kodeDokumen);
        if ($perangkatId) {
            $fokusPerangkat = $suket->perangkat->firstWhere('id', $perangkatId);
        }

        $html = view($view, [
            'suket' => $suket,
            'fokusPerangkat' => $fokusPerangkat,
            'untukDs' => true,
            'tampilDraft' => false,
            'logoBsre' => $this->dataUriLogoBsre(),
            'logoKaltim' => $this->dataUriLogoKaltim(),
            'bsreTeks' => self::BSRE_TEKS,
            'urlVerifikasi' => $qr['url'],
            'qrVerifikasi' => $qr['qr'],
            'kadis' => $kadis,
            'slotTte' => $slotTte,
        ])->render();

        return Pdf::loadHTML($html)
            ->setPaper('a4', 'portrait')
            ->setOption('defaultMediaType', 'print')
            ->setOption('dpi', 96)
            ->setOption('isRemoteEnabled', false)
            ->setOption('isHtml5ParserEnabled', true)
            ->output();
    }

    private function kepalaDinas(): ?User
    {
        $id = User::idKepalaDinas();
        if (! $id) {
            return null;
        }

        return User::query()->with('admin')->find($id);
    }

    private function dataUriLogoKaltim(): string
    {
        $path = public_path('assets/etam_fe/images/logo/logo_kaltim.png');
        if (! is_file($path)) {
            return asset('assets/etam_fe/images/logo/logo_kaltim.png');
        }

        $mime = mime_content_type($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($path));
    }

    public function pathBerkasTte(EtamPjk3Suket $suket, string $kodeDokumen): ?string
    {
        $rows = EtamTte::query()
            ->where('nama_modul', 'suket_k3')
            ->where('id_refrensi', $suket->id)
            ->where('kode_dokumen', $kodeDokumen)
            ->where('status', EtamTte::STATUS_BERHASIL)
            ->whereNotNull('path_file_after')
            ->orderByDesc('id')
            ->get(['path_file_after']);

        foreach ($rows as $row) {
            $path = $row->path_file_after;
            if (is_string($path) && $path !== '' && Storage::disk('local')->exists($path)) {
                return $path;
            }
        }

        return null;
    }

    private function dataUriLogoBsre(): string
    {
        $path = public_path('assets/etam_be/images/logo/logo_bsre.png');
        if (! is_file($path)) {
            return asset('assets/etam_be/images/logo/logo_bsre.png');
        }

        $mime = mime_content_type($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($path));
    }
}
