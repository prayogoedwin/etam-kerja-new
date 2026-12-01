@extends('backend.template.backend')

@section('content')

    <body class="box-layout container background-green">
        <div class="pcoded-main-container">
            <div class="pcoded-content">
                <div class="page-header">
                    <div class="page-block">
                        <div class="row align-items-center">
                            <div class="col-md-12">
                                <div class="page-header-title">
                                    <h5 class="m-b-10">Dashboard</h5>
                                </div>
                                <ul class="breadcrumb">
                                    <li class="breadcrumb-item"><a href="#"><i class="feather icon-home"></i></a></li>
                                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mb-2">
                    <h6 class="text-muted text-uppercase mb-2" style="letter-spacing:.04em;font-size:12px;">Ringkasan Layanan</h6>
                    <div class="row">
                        @include('backend.dashboard._layanan-stats-cards')
                    </div>
                </div>

                <div class="mb-2">
                    <h6 class="text-muted text-uppercase mb-2" style="letter-spacing:.04em;font-size:12px;">Operasional Hari Ini</h6>
                    <div class="row">
                        <div class="col-6 col-md-4 mb-3">
                            <div class="card dash-stat-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h4 class="text-c-yellow mb-1">{{ $lowonganPending }}</h4>
                                            <h6 class="text-muted m-b-0">Lowongan</h6>
                                        </div>
                                        <i class="feather icon-bar-chart-2 f-28"></i>
                                    </div>
                                    <div class="dash-stat-sub">Menunggu ACC admin</div>
                                </div>
                                <div class="card-footer bg-c-yellow">
                                    <p class="text-white m-b-0">Lowongan Belum Di ACC</p>
                                </div>
                            </div>
                        </div>

                        <div class="col-6 col-md-4 mb-3">
                            <div class="card dash-stat-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h4 class="text-c-green mb-1">{{ $lamaranBelumProses }}</h4>
                                            <h6 class="text-muted m-b-0">Lamaran</h6>
                                        </div>
                                        <i class="feather icon-file-text f-28"></i>
                                    </div>
                                    <div class="dash-stat-sub">Belum ditanggapi perusahaan</div>
                                </div>
                                <div class="card-footer bg-c-green">
                                    <p class="text-white m-b-0">Lamaran Belum Di Proses</p>
                                </div>
                            </div>
                        </div>

                        <div class="col-6 col-md-4 mb-3">
                            <div class="card dash-stat-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h4 class="text-c-red mb-1">{{ $ak1 }}</h4>
                                            <h6 class="text-muted m-b-0">AK1</h6>
                                        </div>
                                        <i class="feather icon-printer f-28"></i>
                                    </div>
                                    <div class="dash-stat-sub">Cetakan hari ini</div>
                                </div>
                                <div class="card-footer bg-c-red">
                                    <p class="text-white m-b-0">AK1 Cetak Hari Ini</p>
                                </div>
                            </div>
                        </div>

                        <div class="col-6 col-md-4 mb-3">
                            <div class="card dash-stat-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h4 class="text-c-yellow mb-1">{{ $pencariKerja }}</h4>
                                            <h6 class="text-muted m-b-0">Pencari Kerja Baru</h6>
                                        </div>
                                        <i class="feather icon-users f-28"></i>
                                    </div>
                                    <div class="dash-stat-sub">Registrasi hari ini</div>
                                </div>
                                <div class="card-footer bg-c-yellow">
                                    <p class="text-white m-b-0">Pencari Kerja Baru Hari Ini</p>
                                </div>
                            </div>
                        </div>

                        <div class="col-6 col-md-4 mb-3">
                            <div class="card dash-stat-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h4 class="text-c-green mb-1">{{ $penyedia }}</h4>
                                            <h6 class="text-muted m-b-0">Perusahaan Baru</h6>
                                        </div>
                                        <i class="feather icon-briefcase f-28"></i>
                                    </div>
                                    <div class="dash-stat-sub">Registrasi hari ini</div>
                                </div>
                                <div class="card-footer bg-c-green">
                                    <p class="text-white m-b-0">Perusahaan Baru Hari Ini</p>
                                </div>
                            </div>
                        </div>

                        <div class="col-6 col-md-4 mb-3">
                            <div class="card dash-stat-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h4 class="text-c-red mb-1">{{ $bkk }}</h4>
                                            <h6 class="text-muted m-b-0">BKK Baru</h6>
                                        </div>
                                        <i class="feather icon-home f-28"></i>
                                    </div>
                                    <div class="dash-stat-sub">Registrasi hari ini</div>
                                </div>
                                <div class="card-footer bg-c-red">
                                    <p class="text-white m-b-0">BKK Baru Hari Ini</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                @php
                    $url_role = encode_url('pencari-kerja');
                    $encExtbg = short_encode_url('1');
                    $allurl = '/depan/daftar?rl=' . $url_role . '&ex_tbg=' . $encExtbg;
                @endphp
                <div class="card">
                    <div class="card-body d-flex align-items-center justify-content-between flex-wrap">
                        <span>URL Register Pencari Kerja Ex Tambang</span>
                        <a href="javascript:void(0)" class="btn btn-sm btn-primary"
                            onclick="copyToClipboard('{{ url($allurl) }}', this)">
                            <i class="feather icon-clipboard"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </body>
@endsection

@push('js')
    <script>
        function copyToClipboard(text, el) {
            navigator.clipboard.writeText(text)
                .then(() => {
                    const originalIcon = el.innerHTML;
                    const originalClass = el.className;

                    el.innerHTML = '<i class="feather icon-check"></i>';
                    el.classList.remove('btn-primary', 'btn-warning');
                    el.classList.add('btn-success');

                    setTimeout(() => {
                        el.innerHTML = originalIcon;
                        el.className = originalClass;
                    }, 1500);
                })
                .catch(() => {
                    alert('Gagal menyalin URL');
                });
        }
    </script>
@endpush
