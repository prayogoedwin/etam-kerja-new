<?php

namespace App\Services\Pengawasan;

use App\Models\Pengawasan\K3\EtamPengawasanK3Jenis;
use App\Models\Pengawasan\K3\EtamPengawasanK3Kategori;
use App\Models\Pengawasan\Pjk3\EtamPjk3Suket;
use App\Models\Pengawasan\Pjk3\EtamPjk3SuketPerangkat;
use App\Models\Pengawasan\Pjk3\EtamPjk3SuketUji;
use App\Models\User;
use App\Models\UserPenyedia;
use App\Services\Tte\TteVerifikasi;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;

class SuketSampleDokumen
{
    public function buatSuket(): EtamPjk3Suket
    {
        $suket = new EtamPjk3Suket([
            'id' => 0,
            'nomor_suket' => '01.001/SUKET-K3/2026',
            'status' => EtamPjk3Suket::STATUS_DRAFT,
            'is_layak' => 1,
            'nama_alat' => 'Bejana Tekan',
            'lokasi_alat' => 'Workshop Produksi',
            'tanggal_pemeriksaan' => now()->startOfDay(),
            'hasil_analisis' => 'Berdasarkan hasil pemeriksaan dan pengujian menunjukkan hasil LAYAK persyaratan Keselamatan dan Kesehatan Kerja.',
            'rekomendasi' => "1. Melakukan perawatan berkala sesuai jadwal pabrik.\n2. Memasang rambu K3 di area pengujian.",
            'lhpp' => [
                'dasar_hukum' => "1. Undang-Undang Nomor 1 Tahun 1970 tentang Keselamatan Kerja;\n2. Peraturan Menteri Ketenagakerjaan terkait Norma K3.",
                'tempat_pengujian' => 'Workshop Produksi PT Contoh Energi Nusantara',
                'nama_pengurus' => 'Budi Santoso',
                'jenis_usaha' => 'Pertambangan dan Pengolahan',
                'jumlah_pekerja' => 248,
                'nomor_wlkp' => 'WLKP-6472-2026-001',
                'nomor_unit' => 'BT-01/UNIT-A',
                'nomor_seri' => 'SN-BT-998877',
                'pabrik' => 'PT Fabricator Indo',
                'model' => 'FX-500',
                'negara_pembuat' => 'Indonesia',
                'tahun_pasang' => 2022,
                'nomor_lhpp_pjk3' => 'LHPP-PJK3-001/2026',
                'narasi_uji' => 'Hasil pengujian visual, ketebalan, dan hidrostatik memenuhi persyaratan teknis yang berlaku.',
                'data_teknis' => [
                    [
                        'nama' => 'Bejana Tekan Utama',
                        'merk' => 'Fabricator',
                        'jumlah' => '1 unit',
                        'lokasi' => 'Area Produksi A',
                    ],
                ],
                'item_uji' => [
                    [
                        'item' => 'Pemeriksaan visual las',
                        'status' => 'memenuhi',
                        'hasil' => 'Tidak ditemukan cacat kritis',
                    ],
                    [
                        'item' => 'Uji hidrostatik',
                        'status' => 'memenuhi',
                        'hasil' => 'Tekanan uji 1,5 x WP — lulus',
                    ],
                ],
            ],
        ]);

        $suket->exists = false;

        $perusahaan = new UserPenyedia([
            'name' => 'PT Contoh Energi Nusantara',
            'alamat' => 'Jl. Soekarno Hatta No. 10, Samarinda, Kalimantan Timur',
            'nib' => '1234567890123',
        ]);
        $pjk3 = new UserPenyedia([
            'name' => 'PT Prima K3 Kalimantan',
            'alamat' => 'Jl. Yos Sudarso No. 5, Balikpapan',
        ]);
        $kategori = new EtamPengawasanK3Kategori(['nama' => 'Pesawat Uap dan Bejana Tekan']);
        $jenis = new EtamPengawasanK3Jenis(['nama' => 'Bejana Tekan']);
        $pengawas = new User(['name' => 'Andi Pengawas K3']);
        $pengawas->setRelation('admin', (object) ['jabatan' => 'Pengawas Ketenagakerjaan Ahli Pertama']);

        $alat = new EtamPjk3SuketPerangkat([
            'nama' => 'Bejana Tekan Utama',
            'merk' => 'Fabricator',
            'jumlah' => '1 unit',
            'lokasi' => 'Area Produksi A',
        ]);
        $alat->setRelation('jenis', $jenis);
        $alat->setRelation('uji', new Collection([
            new EtamPjk3SuketUji([
                'item' => 'Pemeriksaan visual las',
                'status' => EtamPjk3SuketUji::STATUS_MEMENUHI,
                'hasil' => 'Tidak ditemukan cacat kritis',
            ]),
            new EtamPjk3SuketUji([
                'item' => 'Uji hidrostatik',
                'status' => EtamPjk3SuketUji::STATUS_MEMENUHI,
                'hasil' => 'Tekanan uji 1,5 x WP — lulus',
            ]),
        ]));

        $suket->setRelation('profilPerusahaan', $perusahaan);
        $suket->setRelation('profilPjk3', $pjk3);
        $suket->setRelation('kategori', $kategori);
        $suket->setRelation('ahliK3Kategori', $kategori);
        $suket->setRelation('jenis', $jenis);
        $suket->setRelation('pengawas', $pengawas);
        $suket->setRelation('perangkat', new Collection([$alat]));

        return $suket;
    }

    public function renderDraftHtml(string $kodeDokumen): string
    {
        $suket = $this->buatSuket();
        $view = EtamPjk3Suket::isKodeDokumenSuket($kodeDokumen)
            ? 'backend.pengawasan.pjk3.suket.cetak-suket'
            : 'backend.pengawasan.pjk3.suket.cetak-lhpp';

        return view($view, [
            'suket' => $suket,
            'untukDs' => false,
            'tampilDraft' => true,
            'logoBsre' => asset('assets/etam_be/images/logo/logo_bsre.png'),
            'logoKaltim' => asset('assets/etam_fe/images/logo/logo_kaltim.png'),
            'bsreTeks' => SuketDokumenTteService::BSRE_TEKS,
            'kadis' => $this->sampleKadis(),
            'slotTte' => 'pengawas',
        ])->render();
    }

    public function buatPdfDs(string $kodeDokumen): string
    {
        $suket = $this->buatSuket();
        $view = EtamPjk3Suket::isKodeDokumenSuket($kodeDokumen)
            ? 'backend.pengawasan.pjk3.suket.cetak-suket'
            : 'backend.pengawasan.pjk3.suket.cetak-lhpp';

        $html = view($view, [
            'suket' => $suket,
            'untukDs' => true,
            'tampilDraft' => false,
            'logoBsre' => $this->dataUri(public_path('assets/etam_be/images/logo/logo_bsre.png')),
            'logoKaltim' => $this->dataUri(public_path('assets/etam_fe/images/logo/logo_kaltim.png')),
            'bsreTeks' => SuketDokumenTteService::BSRE_TEKS,
            'urlVerifikasi' => url('verifikasi/tte/suket_k3/sample-token-preview'),
            'qrVerifikasi' => app(TteVerifikasi::class)
                ->qrDataUri(url('verifikasi/tte/suket_k3/sample-token-preview'), 140),
            'kadis' => $this->sampleKadis(),
            'slotTte' => 'keduanya',
        ])->render();

        return Pdf::loadHTML($html)
            ->setPaper('a4', 'portrait')
            ->setOption('defaultMediaType', 'print')
            ->setOption('dpi', 96)
            ->setOption('isRemoteEnabled', false)
            ->setOption('isHtml5ParserEnabled', true)
            ->output();
    }

    private function sampleKadis(): User
    {
        $kadis = new User(['name' => 'Drs. Contoh Kepala Dinas']);
        $kadis->setRelation('admin', (object) ['jabatan' => 'Kepala Dinas Tenaga Kerja dan Transmigrasi']);

        return $kadis;
    }

    private function dataUri(string $path): string
    {
        if (! is_file($path)) {
            return '';
        }

        $mime = mime_content_type($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($path));
    }
}
