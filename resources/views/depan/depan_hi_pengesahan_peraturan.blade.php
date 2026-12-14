@include('components.header')

<style>
    .service-pagination {
        display: flex !important;
        justify-content: center;
        align-items: center;
        flex-wrap: wrap;
        margin: 0 !important;
    }

    .service-pagination li {
        display: block !important;
        margin: 2px !important;
    }

    .service-pagination li a,
    .service-pagination li span {
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        min-width: 38px;
        height: 38px;
        padding: 6px 10px !important;
        margin: 0 !important;
        border-radius: 4px !important;
        line-height: 1 !important;
    }

    .service-pagination li i {
        margin: 0 3px;
    }

    .service-pagination li.active .page-link {
        color: #fff;
    }

    .pagination-info {
        margin-top: 8px;
        color: #6c757d;
        font-size: 14px;
    }
</style>

<div class="breadcrumb-area bg-theme shadow dark text-center text-light">
    <div class="breadcrum-shape"></div>
    <div class="container">
        <div class="row">
            <div class="col-lg-12 col-md-12">
                <h1>HI Pengesahan Peraturan</h1>
                <ul class="breadcrumb">
                    <li><a href="{{ url('/') }}"><i class="fas fa-home"></i> Beranda</a></li>
                    <li>Layanan</li>
                    <li>HI Pengesahan Peraturan</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="services-details-area overflow-hidden default-padding">
    <div class="container">
        <div class="row">
            <div class="col-12">
                <div class="single-widget services-list-widget">
                    <h4 class="widget-title">Daftar HI Pengesahan Peraturan Perusahaan</h4>

                    <form action="{{ route('depan.hi-pengesahan-peraturan') }}" method="GET" class="mb-4">
                        <div class="row">
                            <div class="col-lg-6">
                                <label for="nomor" class="form-label">Nomor Pengajuan / Nomor SK</label>
                                <input type="text" id="nomor" name="nomor" class="form-control"
                                    value="{{ request('nomor') }}" placeholder="Cari nomor pengajuan atau nomor SK">
                            </div>
                            <div class="col-lg-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-success btn-sm">Cari Data</button>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 50px">No</th>
                                    <th>Tanggal</th>
                                    <th>Perusahaan</th>
                                    <th>Jenis Ajuan</th>
                                    <th>Nomor Pengajuan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($ajuan as $item)
                                    @php
                                        $namaPerusahaan = $item->perusahaan->penyedia->name
                                            ?? $item->perusahaan->name
                                            ?? '-';
                                    @endphp
                                    <tr>
                                        <td class="text-center">{{ $ajuan->firstItem() + $loop->index }}</td>
                                        <td>{{ optional($item->tanggal)->format('d-m-Y') ?? '-' }}</td>
                                        <td>{{ $namaPerusahaan }}</td>
                                        <td>{{ $item->jenisAjuan->nama ?? '-' }}</td>
                                        <td>{{ $item->nomor ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center">Tidak ada data HI pengesahan peraturan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="text-center mt-4">
                        <nav aria-label="Pagination HI Pengesahan Peraturan">
                            <ul class="pagination service-pagination">
                                @if ($ajuan->onFirstPage())
                                    <li class="page-item disabled"><span class="page-link"><i class="fas fa-angle-left"></i> Previous</span></li>
                                @else
                                    <li class="page-item"><a class="page-link" href="{{ $ajuan->previousPageUrl() }}" rel="prev"><i class="fas fa-angle-left"></i> Previous</a></li>
                                @endif

                                @foreach ($ajuan->getUrlRange(1, $ajuan->lastPage()) as $page => $url)
                                    <li class="page-item {{ $page === $ajuan->currentPage() ? 'active' : '' }}">
                                        <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                                    </li>
                                @endforeach

                                @if ($ajuan->hasMorePages())
                                    <li class="page-item"><a class="page-link" href="{{ $ajuan->nextPageUrl() }}" rel="next">Next <i class="fas fa-angle-right"></i></a></li>
                                @else
                                    <li class="page-item disabled"><span class="page-link">Next <i class="fas fa-angle-right"></i></span></li>
                                @endif
                            </ul>
                        </nav>
                        <div class="pagination-info">Showing {{ $ajuan->firstItem() }} to {{ $ajuan->lastItem() }} of {{ $ajuan->total() }} results</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@include('components.footer')
