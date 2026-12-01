@php
    $layanan = $layanan ?? [
        'pp' => ['total' => 0, 'ttd_kadis' => 0],
        'pjk3' => ['total' => 0],
        'suket' => ['total' => 0, 'layak_ttd_kadis' => 0],
        'pelatihan' => ['total' => 0, 'pendaftar' => 0, 'diterima' => 0, 'lulus' => 0],
    ];
@endphp

<style>
    .dash-stat-card {
        height: 100%;
        margin-bottom: 0;
        display: flex;
        flex-direction: column;
    }
    .dash-stat-card .card-body {
        flex: 1 1 auto;
        min-height: 108px;
    }
    .dash-stat-card .card-footer {
        margin-top: auto;
    }
    .dash-stat-sub {
        margin-top: 10px;
        font-size: 12px;
        line-height: 1.45;
        color: #6c757d;
        min-height: 34px;
    }
</style>

<div class="col-6 col-md-3 mb-3">
    <div class="card dash-stat-card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h4 class="text-c-blue mb-1">{{ number_format($layanan['pp']['total']) }}</h4>
                    <h6 class="text-muted m-b-0">Ajuan PP</h6>
                </div>
                <i class="feather icon-file-text f-28"></i>
            </div>
            <div class="dash-stat-sub">
                Sudah TTD Kadis: <strong>{{ number_format($layanan['pp']['ttd_kadis']) }}</strong>
            </div>
        </div>
        <div class="card-footer bg-c-blue">
            <p class="text-white m-b-0">Peraturan Perusahaan</p>
        </div>
    </div>
</div>

<div class="col-6 col-md-3 mb-3">
    <div class="card dash-stat-card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h4 class="text-c-green mb-1">{{ number_format($layanan['pjk3']['total']) }}</h4>
                    <h6 class="text-muted m-b-0">Perusahaan PJK3</h6>
                </div>
                <i class="feather icon-briefcase f-28"></i>
            </div>
            <div class="dash-stat-sub">
                Status: terverifikasi ACC
            </div>
        </div>
        <div class="card-footer bg-c-green">
            <p class="text-white m-b-0">PJK3 Aktif</p>
        </div>
    </div>
</div>

<div class="col-6 col-md-3 mb-3">
    <div class="card dash-stat-card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h4 class="text-c-yellow mb-1">{{ number_format($layanan['suket']['total']) }}</h4>
                    <h6 class="text-muted m-b-0">Ajuan Suket</h6>
                </div>
                <i class="feather icon-shield f-28"></i>
            </div>
            <div class="dash-stat-sub">
                Layak + TTD Kadis: <strong>{{ number_format($layanan['suket']['layak_ttd_kadis']) }}</strong>
            </div>
        </div>
        <div class="card-footer bg-c-yellow">
            <p class="text-white m-b-0">Suket K3</p>
        </div>
    </div>
</div>

<div class="col-6 col-md-3 mb-3">
    <div class="card dash-stat-card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h4 class="text-c-red mb-1">{{ number_format($layanan['pelatihan']['total']) }}</h4>
                    <h6 class="text-muted m-b-0">Pelatihan</h6>
                </div>
                <i class="feather icon-book f-28"></i>
            </div>
            <div class="dash-stat-sub">
                Pendaftar {{ number_format($layanan['pelatihan']['pendaftar']) }}
                · Diterima {{ number_format($layanan['pelatihan']['diterima']) }}
                · Lulus {{ number_format($layanan['pelatihan']['lulus']) }}
            </div>
        </div>
        <div class="card-footer bg-c-red">
            <p class="text-white m-b-0">BLK / Pelatihan</p>
        </div>
    </div>
</div>
