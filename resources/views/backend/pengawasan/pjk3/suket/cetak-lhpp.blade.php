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
    $hasil = (int) $suket->is_layak === 1 ? 'LAYAK' : 'TIDAK LAYAK';
    $perangkat = $suket->perangkat;
    $teknis = $perangkat->isNotEmpty() ? $perangkat : $suket->nilaiLhpp('data_teknis', []);
    $ujiJson = $suket->nilaiLhpp('item_uji', []);
    $rekap = $suket->nilaiLhpp('kesimpulan_keseluruhan') ?: $suket->rekapHasilPengujian();
    $tanggalPeriksa = optional($suket->tanggal_pemeriksaan)->translatedFormat('d F Y') ?? '-';
    $tempat = $suket->nilaiLhpp('tempat_pengujian') ?: ($suket->lokasi_alat ?: '-');
    $bidangAhli = $suket->namaBidangAhliK3() ?: '-';
    $pengawas = $suket->pengawas;
    $jabatanPengawas = $pengawas?->admin?->jabatan;
    $tanggalTtd = optional($suket->ttd_pengawas_at ?? $suket->tanggal_pemeriksaan)->translatedFormat('d F Y')
        ?? now()->translatedFormat('d F Y');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>LHA {{ $suket->nomor_suket }}</title>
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

    <p class="yth">
        <span class="label">Yth:</span><br>
        Kepala Dinas Tenaga Kerja dan Transmigrasi Prov. Kalimantan Timur
    </p>

    <div class="judul-dok">LAPORAN HASIL ANALISA</div>

    <p>Berdasarkan Pengujian Norma Keselamatan dan Kesehatan Kerja di Perusahaan yang
        dilakukan oleh Ahli K3 {{ $bidangAhli }} Perusahaan Jasa Keselamatan dan
        Kesehatan Kerja (PJK3) {{ $pjk3->name ?? '-' }} pada tanggal {{ $tanggalPeriksa }},
        dengan ini kami laporkan hasil Pengujian sebagai berikut:</p>

    <p class="bagian">1. Dasar Pelaksanaan</p>
    <table class="data">
        <tr>
            <td class="label">a. Nomor Surat Permohonan</td>
            <td class="sep">:</td>
            <td>{{ $suket->nilaiLhpp('nomor_surat_permohonan') ?: '-' }}</td>
        </tr>
    </table>
    <div>{!! nl2br(e($suket->nilaiLhpp('dasar_hukum') ?: '-')) !!}</div>

    <p class="bagian">2. Waktu dan Tempat</p>
    <table class="data">
        <tr>
            <td class="label">a. Tanggal pelaksanaan</td>
            <td class="sep">:</td>
            <td>{{ $tanggalPeriksa }}</td>
        </tr>
        <tr>
            <td class="label">b. Tempat pengujian</td>
            <td class="sep">:</td>
            <td>{{ $tempat }}@if ($perusahaan?->name)<br>{{ $perusahaan->name }}@endif</td>
        </tr>
    </table>

    <p class="bagian">3. Data Perusahaan</p>
    <table class="data">
        <tr>
            <td class="label">a. Nama perusahaan</td>
            <td class="sep">:</td>
            <td>{{ $perusahaan->name ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">b. Alamat perusahaan</td>
            <td class="sep">:</td>
            <td>{{ $perusahaan->alamat ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">c. Nama pengurus</td>
            <td class="sep">:</td>
            <td>{{ $suket->nilaiLhpp('nama_pengurus') ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">d. Jenis usaha</td>
            <td class="sep">:</td>
            <td>{{ $suket->nilaiLhpp('jenis_usaha') ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">e. Jumlah pekerja</td>
            <td class="sep">:</td>
            <td>{{ $suket->nilaiLhpp('jumlah_pekerja') !== '' && $suket->nilaiLhpp('jumlah_pekerja') !== null ? $suket->nilaiLhpp('jumlah_pekerja') : '-' }}</td>
        </tr>
        <tr>
            <td class="label">f. WLKP</td>
            <td class="sep">:</td>
            <td>{{ $suket->nilaiLhpp('nomor_wlkp') ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">g. NIB</td>
            <td class="sep">:</td>
            <td>{{ $perusahaan->nib ?? '-' }}</td>
        </tr>
    </table>

    <p class="bagian">4. Data Objek Pengujian</p>
    <table class="data">
        <tr>
            <td class="label">a. Objek K3</td>
            <td class="sep">:</td>
            <td>{{ $suket->kategori->nama ?? ($suket->nama_alat ?: '-') }}</td>
        </tr>
        <tr>
            <td class="label">b. Jenis objek K3</td>
            <td class="sep">:</td>
            <td>{{ $suket->jenis->nama ?? ($suket->nama_alat ?: '-') }}</td>
        </tr>
        <tr>
            <td class="label">c. Nomor Unit</td>
            <td class="sep">:</td>
            <td>{{ $suket->nilaiLhpp('nomor_unit') ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">d. Nomor Seri</td>
            <td class="sep">:</td>
            <td>{{ $suket->nilaiLhpp('nomor_seri') ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">e. Pabrik Pembuat</td>
            <td class="sep">:</td>
            <td>{{ $suket->nilaiLhpp('pabrik') ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">f. Model</td>
            <td class="sep">:</td>
            <td>{{ $suket->nilaiLhpp('model') ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">g. Negara Asal Pembuat</td>
            <td class="sep">:</td>
            <td>{{ $suket->nilaiLhpp('negara_pembuat') ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">h. Tahun Pemasangan</td>
            <td class="sep">:</td>
            <td>{{ $suket->nilaiLhpp('tahun_pasang') ?: '-' }}</td>
        </tr>
    </table>

    <p class="bagian">5. Data Teknis Objek Pengujian</p>
    @if ($perangkat->isNotEmpty())
        <table class="data">
            @foreach ($perangkat as $i => $row)
                <tr>
                    <td class="label" valign="top">{{ $i < 26 ? chr(97 + $i) : $i + 1 }}. {{ $row->nama ?: ($row->jenis->nama ?? '-') }}</td>
                    <td class="sep">:</td>
                    <td>
                        Merk : {{ $row->merk ?: '-' }}<br>
                        Jumlah : {{ $row->jumlah ?: '-' }}<br>
                        Lokasi : {{ $row->lokasi ?: '-' }}
                    </td>
                </tr>
            @endforeach
        </table>
    @elseif (is_array($teknis) && count($teknis))
        <table class="data">
            @foreach ($teknis as $i => $row)
                <tr>
                    <td class="label" valign="top">{{ $i < 26 ? chr(97 + $i) : $i + 1 }}. {{ $row['nama'] ?? '-' }}</td>
                    <td class="sep">:</td>
                    <td>
                        Merk : {{ $row['merk'] ?? '-' }}<br>
                        Jumlah : {{ $row['jumlah'] ?? '-' }}<br>
                        Lokasi : {{ $row['lokasi'] ?? '-' }}
                    </td>
                </tr>
            @endforeach
        </table>
    @else
        <p>-</p>
    @endif

    <p class="bagian">6. Analisis</p>
    <p>Berdasarkan laporan hasil pengujian {{ $pjk3->name ?? '-' }} Nomor: {{ $suket->nilaiLhpp('nomor_lhpp_pjk3') ?: '-' }},
        didapatkan hasil pengujian sebagai berikut:</p>

    @if ($perangkat->isNotEmpty())
        @foreach ($perangkat as $alat)
            <p><strong>{{ $loop->iteration }}. {{ $alat->nama ?: ($alat->jenis->nama ?? 'Objek') }}
                    ({{ $alat->hasilLabel() }})</strong></p>
            <table class="grid">
                <thead>
                    <tr>
                        <th>Pemeriksaan/Pengujian</th>
                        <th>Status</th>
                        <th>Hasil</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($alat->uji as $row)
                        <tr>
                            <td>{{ $row->item ?: ($alat->nama ?: '-') }}</td>
                            <td>{{ $row->statusLabel() }}</td>
                            <td>{{ $row->hasilLabel() }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td>{{ $alat->nama }}</td>
                            <td colspan="2">-</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mb-2">{!! nl2br(e($alat->narasi_uji ?: '-')) !!}</div>
        @endforeach
    @elseif (is_array($ujiJson) && count($ujiJson))
        <table class="grid">
            <thead>
                <tr>
                    <th>Pemeriksaan/Pengujian</th>
                    <th>Status</th>
                    <th>Hasil</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($ujiJson as $row)
                    <tr>
                        <td>{{ $row['item'] ?? '-' }}</td>
                        <td>{{ ($row['status'] ?? '') === 'memenuhi' ? 'Memenuhi' : (($row['status'] ?? '') === 'tidak_memenuhi' ? 'Tidak memenuhi' : '-') }}</td>
                        <td>
                            @php
                                $hasilRow = $row['hasil'] ?? '';
                                echo match ($hasilRow) {
                                    'layak' => 'Layak',
                                    'tidak_layak' => 'Tidak layak',
                                    default => ($hasilRow !== '' ? $hasilRow : '-'),
                                };
                            @endphp
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div>{!! nl2br(e($suket->nilaiLhpp('narasi_uji') ?: '-')) !!}</div>
    @endif

    <p class="bagian">7. Kesimpulan dan Saran</p>
    @if ($perangkat->isNotEmpty())
        @foreach ($perangkat as $alat)
            <p><strong>{{ $loop->iteration }}. {{ $alat->nama ?: ($alat->jenis->nama ?? 'Objek') }}</strong></p>
            <p>a. Kesimpulan: {{ $alat->hasil_analisis ?: '-' }}</p>
            <p>b. Saran: {{ $alat->rekomendasi ?: '-' }}</p>
        @endforeach
    @else
        <p><strong>a. Kesimpulan</strong></p>
        <p>- {{ $suket->hasil_analisis ?: ('Berdasarkan hasil pemeriksaan dan pengujian menunjukkan hasil '.$hasil.' persyaratan Keselamatan dan Kesehatan Kerja.') }}</p>
        <p><strong>b. Saran</strong></p>
        <div>- {!! nl2br(e($suket->rekomendasi ?: '-')) !!}</div>
    @endif

    <p class="bagian">8. Kesimpulan Keseluruhan</p>
    <p><strong>{{ $rekap }}</strong></p>

    <div class="ttd-block">
        <p class="ttd-tanggal">Samarinda, {{ $tanggalTtd }}</p>
        <table class="ttd-wrap ttd-wrap-single">
            <tr>
                <td class="ttd-jabatan">
                    <p>Pengawas<br>Ketenagakerjaan</p>
                </td>
            </tr>
            <tr>
                <td class="ttd-qr-cell">
                    <div class="ttd-space">
                        @if (! $untukDs && $suket->ttd_pengawas_at)
                            <p><em>Telah ditandatangani secara elektronik</em><br>
                                {{ optional($suket->ttd_pengawas_at)->format('d-m-Y H:i') }}</p>
                        @elseif ($untukDs)
                            @include('backend.tte._qr-ttd')
                        @endif
                    </div>
                </td>
            </tr>
            <tr>
                <td class="ttd-nama-cell">
                    <p class="ttd-nama">{{ $pengawas->name ?? '................................' }}</p>
                    @if ($jabatanPengawas)
                        <p class="ttd-meta">{{ $jabatanPengawas }}</p>
                    @endif
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
