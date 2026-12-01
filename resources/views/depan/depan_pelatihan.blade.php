@include('components.header')

<div class="breadcrumb-area bg-theme shadow dark text-center text-light">
    <div class="breadcrum-shape"></div>
    <div class="container">
        <div class="row">
            <div class="col-lg-12 col-md-12">
                <h1>Pelatihan</h1>
                <ul class="breadcrumb">
                    <li><a href="{{ url('/') }}"><i class="fas fa-home"></i> Beranda</a></li>
                    <li>Pelatihan</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="blog-area blog-grid default-padding">
    <div class="container">
        <div class="esitmate-form2">
            <form action="{{ route('depan.pelatihan') }}" method="GET">
                <div class="row">
                    <div class="col-lg-3">
                        <div class="form-group">
                            <label for="nama_pelatihan">Nama Pelatihan</label>
                            <input class="form-control" id="nama_pelatihan" name="nama_pelatihan"
                                value="{{ request('nama_pelatihan') }}"
                                placeholder="Cari nama pelatihan" type="text">
                        </div>
                    </div>

                    <div class="col-lg-3">
                        <div class="form-group">
                            <label for="kabkota_id">Kabupaten / Kota</label>
                            <select id="kabkota_id" name="kabkota_id" class="form-control">
                                <option value="">-- Semua Kab/Kota --</option>
                                @foreach (getKabkota() as $id => $lokasi)
                                    <option value="{{ $id }}" @selected((string) request('kabkota_id') === (string) $id)>
                                        {{ $lokasi->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="col-lg-3">
                        <div class="form-group">
                            <label for="blk_id">Pelatihan milik BLK</label>
                            <select id="blk_id" name="blk_id" class="form-control">
                                <option value="">-- Semua BLK --</option>
                                @foreach ($daftarBlk as $blk)
                                    <option value="{{ $blk->id }}" @selected((string) request('blk_id') === (string) $blk->id)>
                                        {{ $blk->nama_lembaga }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="col-lg-3">
                        <button type="submit" class="btn btn-success mt-4">
                            Cari Pelatihan
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <div class="blog-item-box">
            <div class="row" style="padding-top:50px">
                @forelse ($pelatihan as $item)
                    <div class="col-xl-4 col-md-6 single-item mb-4">
                        <div class="loker-card-modern pelatihan-card">
                            <div class="pelatihan-poster-mask">
                                @php
                                    $posterList = null;
                                    if (filled($item->poster) && \Illuminate\Support\Facades\Storage::disk('public')->exists($item->poster)) {
                                        $posterList = asset('storage/'.$item->poster);
                                    }
                                @endphp
                                <img src="{{ $posterList ?: asset('assets/etam_fe/images/default/logo-perusahaan.png') }}"
                                    alt="{{ $item->nama_pelatihan }}"
                                    loading="lazy"
                                    onerror="this.onerror=null; this.src='{{ asset('assets/etam_fe/images/default/logo-perusahaan.png') }}';">
                            </div>

                            <h3 class="loker-title-modern">
                                <a href="{{ route('depan.pelatihan.show', ['id' => encode_url($item->id)]) }}"
                                    style="color: inherit; text-decoration: none;">
                                    {{ $item->nama_pelatihan }}
                                </a>
                            </h3>

                            <span class="loker-company-modern">
                                {{ $item->blk->nama_lembaga ?? 'BLK' }}
                            </span>

                            <span class="loker-badge">
                                {{ $item->blk->kabkota->name ?? 'Provinsi' }}
                            </span>

                            <div class="loker-meta-modern">
                                <span class="loker-expired-modern">
                                    <i class="fas fa-clock"></i>
                                    Daftar s/d
                                    {{ optional($item->tanggal_pendaftaran_selesai)->format('d M Y') ?? '-' }}
                                </span>
                                <a href="{{ route('depan.pelatihan.show', ['id' => encode_url($item->id)]) }}"
                                    class="loker-link-modern">
                                    <span class="loker-badge">Lihat Detail <i class="fas fa-arrow-right"></i></span>
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div style="text-align: center; padding: 60px 20px;">
                            <i class="fas fa-search" style="font-size: 48px; color: #cbd5e0; margin-bottom: 16px;"></i>
                            <p style="color: #718096; font-size: 16px;">Tidak ada pelatihan yang sesuai dengan pencarian.
                            </p>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>

        <div class="row">
            <div class="col-md-12 pagi-area text-center">
                <nav aria-label="navigation">
                    <ul class="pagination">
                        @if ($pelatihan->onFirstPage())
                            <li class="page-item disabled">
                                <a class="page-link" href="#" tabindex="-1" aria-disabled="true"><i
                                        class="fas fa-angle-double-left"></i></a>
                            </li>
                        @else
                            <li class="page-item">
                                <a class="page-link" href="{{ $pelatihan->previousPageUrl() }}" rel="prev"><i
                                        class="fas fa-angle-double-left"></i></a>
                            </li>
                        @endif

                        @foreach ($pelatihan->getUrlRange(1, max(1, $pelatihan->lastPage())) as $page => $url)
                            <li class="page-item {{ $page == $pelatihan->currentPage() ? 'active' : '' }}">
                                <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                            </li>
                        @endforeach

                        @if ($pelatihan->hasMorePages())
                            <li class="page-item">
                                <a class="page-link" href="{{ $pelatihan->nextPageUrl() }}" rel="next"><i
                                        class="fas fa-angle-double-right"></i></a>
                            </li>
                        @else
                            <li class="page-item disabled">
                                <a class="page-link" href="#" tabindex="-1" aria-disabled="true"><i
                                        class="fas fa-angle-double-right"></i></a>
                            </li>
                        @endif
                    </ul>
                </nav>
            </div>
        </div>
    </div>
</div>

@include('components.footer')
