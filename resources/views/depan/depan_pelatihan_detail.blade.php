@include('components.header')

@php
    $bukaDaftar = $pelatihan->isOpenForRegistration();
    $tipe = \App\Models\BLK\EtamBlkPelatihan::tipeLabels()[(int) $pelatihan->tipe_pelatihan] ?? '-';
    $pembiayaan = \App\Models\BLK\EtamBlkPelatihan::pembiayaanLabels()[(int) $pelatihan->sumber_pembiayaan] ?? '-';
    $posterUrl = null;
    if (filled($pelatihan->poster) && \Illuminate\Support\Facades\Storage::disk('public')->exists($pelatihan->poster)) {
        $posterUrl = asset('storage/'.$pelatihan->poster);
    }
@endphp

<div class="breadcrumb-area bg-theme shadow dark text-center text-light">
    <div class="breadcrum-shape"></div>
    <div class="container">
        <div class="row">
            <div class="col-lg-12 col-md-12">
                <h1>Pelatihan</h1>
                <ul class="breadcrumb">
                    <li><a href="{{ url('/') }}"><i class="fas fa-home"></i> Beranda</a></li>
                    <li><a href="{{ route('depan.pelatihan') }}">Pelatihan</a></li>
                    <li>Detail</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="services-details-area overflow-hidden default-padding">
    <div class="container">
        <div class="services-details-items">
            <div class="row">
                <div class="col-xl-12 col-lg-12 services-sidebar">
                    <div class="single-widget services-list-widget">
                        <h4 class="widget-title">{{ $pelatihan->nama_pelatihan }}</h4>
                        <div class="content">
                            @if ($posterUrl)
                                <div class="pelatihan-poster-detail mb-4">
                                    <img src="{{ $posterUrl }}" alt="Poster {{ $pelatihan->nama_pelatihan }}">
                                </div>
                            @endif
                            <div class="table-responsive">
                                <table class="table">
                                    <tr>
                                        <th width="30%">Lembaga BLK</th>
                                        <td>{{ $pelatihan->blk->nama_lembaga ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Kabupaten / Kota</th>
                                        <td>{{ $pelatihan->blk->kabkota->name ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Tipe Pelatihan</th>
                                        <td>{{ $tipe }}</td>
                                    </tr>
                                    <tr>
                                        <th>Sumber Pembiayaan</th>
                                        <td>{{ $pembiayaan }}</td>
                                    </tr>
                                    <tr>
                                        <th>Pendaftaran</th>
                                        <td>
                                            {{ optional($pelatihan->tanggal_pendaftaran)->format('d-m-Y') ?? '-' }}
                                            s/d
                                            {{ optional($pelatihan->tanggal_pendaftaran_selesai)->format('d-m-Y') ?? '-' }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Pelaksanaan</th>
                                        <td>
                                            {{ optional($pelatihan->tanggal_pelaksanaan)->format('d-m-Y') ?? '-' }}
                                            s/d
                                            {{ optional($pelatihan->tanggal_pelaksanaan_selesai)->format('d-m-Y') ?? '-' }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Lokasi</th>
                                        <td>{{ $pelatihan->info_lokasi ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Deskripsi</th>
                                        <td>{{ $pelatihan->deskripsi ?: '-' }}</td>
                                    </tr>
                                </table>
                            </div>

                            @if ($pelatihan->syarat->count())
                                <h5 class="mt-4">Persyaratan</h5>
                                <ul>
                                    @foreach ($pelatihan->syarat as $item)
                                        <li>{{ $item->persyaratan }}</li>
                                    @endforeach
                                </ul>
                            @endif

                            @if ($pelatihan->fasilitas->count())
                                <h5 class="mt-3">Fasilitas</h5>
                                <ul>
                                    @foreach ($pelatihan->fasilitas as $item)
                                        <li>{{ $item->fasilitas }}</li>
                                    @endforeach
                                </ul>
                            @endif

                            @if ($pelatihan->kompetensiInti->count())
                                <h5 class="mt-3">Unit Kompetensi Inti</h5>
                                <ul>
                                    @foreach ($pelatihan->kompetensiInti as $item)
                                        <li>{{ $item->nama }} ({{ $item->kodeLabel() }})</li>
                                    @endforeach
                                </ul>
                            @endif

                            @if ($pelatihan->kompetensiPenunjang->count())
                                <h5 class="mt-3">Unit Kompetensi Penunjang</h5>
                                <ul>
                                    @foreach ($pelatihan->kompetensiPenunjang as $item)
                                        <li>{{ $item->nama }} ({{ $item->kodeLabel() }})</li>
                                    @endforeach
                                </ul>
                            @endif

                            <div class="detail-action-group mt-4">
                                <a href="{{ route('depan.pelatihan') }}" class="btn detail-action-btn detail-action-btn--outline">Kembali</a>
                                @if ($bukaDaftar)
                                    <a href="{{ route('depan.pelatihan.daftar', ['id' => encode_url($pelatihan->id)]) }}"
                                        class="btn detail-action-btn">Daftar</a>
                                @else
                                    <button type="button" class="btn btn-secondary" disabled>Pendaftaran Ditutup</button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@include('components.footer')
