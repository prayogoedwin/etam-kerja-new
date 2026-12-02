@php
    $perusahaan = $suket->profilPerusahaan;
    $pjk3 = $suket->profilPjk3;
    $untukDs = $untukDs ?? false;
    $tampilDraft = $untukDs ? false : (bool) ($tampilDraft ?? $suket->isDraft());
    $tampilFooter = $untukDs || ! $tampilDraft;
    $logoBsre = $logoBsre ?? null;
    $bsreTeks = $bsreTeks ?? '';
    $urlVerifikasi = $urlVerifikasi ?? null;
    $qrVerifikasi = $qrVerifikasi ?? null;
    $slotTte = $slotTte ?? 'pengawas';
    $fokusPerangkat = $fokusPerangkat ?? null;
    $layak = $fokusPerangkat
        ? (int) $fokusPerangkat->is_layak === 1
        : (int) $suket->is_layak === 1;
    $perangkat = $fokusPerangkat
        ? collect([$fokusPerangkat])
        : $suket->perangkat;
    $teknis = $suket->nilaiLhpp('data_teknis', []);
    $tanggalPeriksa = optional($suket->tanggal_pemeriksaan)->translatedFormat('d F Y') ?? '-';
    $objekK3 = $suket->kategori->nama ?? ($suket->nama_alat ?: 'objek K3');
    $jenisObjek = $fokusPerangkat
        ? ($fokusPerangkat->jenis->nama ?? ($fokusPerangkat->nama ?: '-'))
        : ($suket->jenis->nama ?? ($suket->nama_alat ?: '-'));
    $nomorLha = $suket->nilaiLhpp('nomor_lhpp_pjk3') ?: ($suket->nomor_suket ?? '-');
    $nomorSuket = $suket->nomor_suket ?? '-';
    if ($fokusPerangkat && $suket->perangkat->count() > 1) {
        $nomorSuket = $nomorSuket.'-'.$fokusPerangkat->urutan;
    }
    $pengawas = $suket->pengawas;
    $kadis = $kadis ?? null;
    $jabatanPengawas = $pengawas?->admin?->jabatan;
    $jabatanKadis = $kadis?->admin?->jabatan;
    $tanggalTtd = optional($suket->ttd_kadis_at ?? $suket->ttd_pengawas_at ?? $suket->tanggal_pemeriksaan)->translatedFormat('d F Y')
        ?? now()->translatedFormat('d F Y');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Suket {{ $suket->nomor_suket }}</title>
    @include('backend.pengawasan.pjk3.suket._cetak-k3-style')
</head>
<body>
    @if ($tampilFooter && $logoBsre)
        <div class="bsre-footer-wrap">
            @include('backend.blk.pelatihan._bsre-footer', ['sertifikat' => [
                'logo_bsre' => $logoBsre,
                'bsre_teks' => $bsreTeks,
            ]])
        </div>
    @endif
    @if ($tampilDraft)
        <div class="watermark">DRAFT</div>
    @endif
    @unless ($untukDs)
        <p class="no-print"><button onclick="window.print()">Cetak</button></p>
    @endunless

    @include('backend.pengawasan.pjk3.suket._cetak-k3-kop')

    <div class="judul-dok" style="text-decoration: underline;">SURAT KETERANGAN</div>
    <p class="nomor">Nomor : {{ $nomorSuket }}</p>

    <p>Berdasarkan laporan hasil pengujian Norma Keselamatan dan Kesehatan Kerja yang dilakukan
        oleh Perusahaan PJK3 {{ $pjk3->name ?? '-' }}, pada tanggal {{ $tanggalPeriksa }}
        terhadap {{ $objekK3 }} diterangkan bahwa:</p>

    <p class="bagian">A. Data Umum Objek Pengujian</p>
    <table class="data">
        <tr>
            <td class="label">1. Jenis Objek K3</td>
            <td class="sep">:</td>
            <td>{{ $jenisObjek }}</td>
        </tr>
        <tr>
            <td class="label">2. Nama Perusahaan</td>
            <td class="sep">:</td>
            <td>{{ $perusahaan->name ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">3. Alamat</td>
            <td class="sep">:</td>
            <td>{{ $perusahaan->alamat ?? '-' }}</td>
        </tr>
    </table>

    <p class="bagian">B. Data Teknis Objek Pengujian</p>
    @if ($perangkat->isNotEmpty())
        <table class="data">
            @foreach ($perangkat as $i => $row)
                <tr>
                    <td class="label">{{ $i + 1 }}. {{ $row->nama ?: ($row->jenis->nama ?? '-') }}</td>
                    <td class="sep">:</td>
                    <td>
                        {{ $row->merk ?: '-' }}
                        @if ($row->jumlah)
                            / {{ $row->jumlah }}
                        @endif
                        @if ($row->lokasi)
                            — {{ $row->lokasi }}
                        @endif
                    </td>
                </tr>
            @endforeach
        </table>
    @elseif (is_array($teknis) && count($teknis))
        <table class="data">
            @foreach ($teknis as $i => $row)
                <tr>
                    <td class="label">{{ $i + 1 }}. {{ $row['nama'] ?? '-' }}</td>
                    <td class="sep">:</td>
                    <td>
                        {{ $row['merk'] ?? '-' }}
                        @if (! empty($row['jumlah']))
                            / {{ $row['jumlah'] }}
                        @endif
                        @if (! empty($row['lokasi']))
                            — {{ $row['lokasi'] }}
                        @endif
                    </td>
                </tr>
            @endforeach
        </table>
    @else
        <table class="data">
            <tr>
                <td class="label">1. Objek / alat</td>
                <td class="sep">:</td>
                <td>{{ $suket->nama_alat ?: '-' }}</td>
            </tr>
            <tr>
                <td class="label">2. Kapasitas / jumlah</td>
                <td class="sep">:</td>
                <td>{{ $suket->kapasitas_alat ?: '-' }} / {{ $suket->jumlah_unit }} unit</td>
            </tr>
        </table>
    @endif

    <p class="bagian">C. Hasil Pengujian</p>
    <p>Hasil pengujian Norma Keselamatan dan Kesehatan Kerja terhadap objek {{ $jenisObjek }}
        dalam laporan hasil analisa No.: <strong>{{ $nomorLha }}</strong>
        yang diperiksa oleh Pengawas Ketenagakerjaan <strong>{{ $pengawas->name ?? '-' }}</strong>
        (secara rinci terlampir)</p>

    <p class="bagian">D. Hasil Evaluasi</p>
    <div class="hasil">
        @if ($layak)
            MEMENUHI<br>PERSYARATAN KESELAMATAN DAN KESEHATAN KERJA
        @else
            TIDAK MEMENUHI<br>PERSYARATAN KESELAMATAN DAN KESEHATAN KERJA
        @endif
    </div>

    <p>Demikian Surat Keterangan ini dibuat dengan sebenarnya agar dapat digunakan sebagaimana
        mestinya dan berlaku sepanjang objek pengujian K3 tidak dilakukan perubahan dan/atau sampai
        dilakukan pengujian selanjutnya sesuai dengan ketentuan peraturan perundang-undangan.</p>

    <div class="ttd-block">
        <p class="ttd-tanggal">Samarinda, {{ $tanggalTtd }}</p>
        <table class="ttd-wrap">
            <tr>
                <td class="ttd-jabatan">
                    <p>Menyetujui,<br>Kepala Dinas</p>
                </td>
                <td class="ttd-jabatan">
                    <p>Pengawas<br>Ketenagakerjaan</p>
                </td>
            </tr>
            <tr>
                <td class="ttd-qr-cell">
                    <div class="ttd-space">
                        @if (! $untukDs && $suket->ttd_kadis_at)
                            <p><em>Telah ditandatangani secara elektronik</em><br>
                                {{ optional($suket->ttd_kadis_at)->format('d-m-Y H:i') }}</p>
                        @elseif ($untukDs && $slotTte === 'kadis')
                            @include('backend.tte._qr-ttd')
                        @endif
                    </div>
                </td>
                <td class="ttd-qr-cell">
                    <div class="ttd-space">
                        @if (! $untukDs && $suket->ttd_pengawas_at)
                            <p><em>Telah ditandatangani secara elektronik</em><br>
                                {{ optional($suket->ttd_pengawas_at)->format('d-m-Y H:i') }}</p>
                        @elseif ($untukDs && $slotTte === 'pengawas')
                            @include('backend.tte._qr-ttd')
                        @endif
                    </div>
                </td>
            </tr>
            <tr>
                <td class="ttd-nama-cell">
                    <p class="ttd-nama">{{ $kadis->name ?? 'Kepala Dinas Tenaga Kerja dan Transmigrasi' }}</p>
                    @if ($jabatanKadis)
                        <p class="ttd-meta">{{ $jabatanKadis }}</p>
                    @endif
                </td>
                <td class="ttd-nama-cell">
                    <p class="ttd-nama">{{ $pengawas->name ?? '................................' }}</p>
                    @if ($jabatanPengawas)
                        <p class="ttd-meta">{{ $jabatanPengawas }}</p>
                    @endif
                </td>
            </tr>
        </table>
        <div class="tembusan">
            <p>Tembusan:</p>
            <ol>
                <li>Direktur Jenderal Binwasnaker dan K3</li>
            </ol>
        </div>
    </div>
</body>
</html>
