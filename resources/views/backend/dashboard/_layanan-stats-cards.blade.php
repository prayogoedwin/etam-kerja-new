@php
    $layanan = $layanan ?? [
        'pp' => ['total' => 0, 'ttd_kadis' => 0],
        'pjk3' => ['total' => 0],
        'suket' => ['total' => 0, 'layak_ttd_kadis' => 0],
        'pelatihan' => ['total' => 0, 'pendaftar' => 0, 'diterima' => 0, 'lulus' => 0],
    ];
@endphp

<div class="col-sm-6 col-xl-3">
    <div class="card">
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-8">
                    <h4 class="text-c-blue">{{ number_format($layanan['pp']['total']) }}</h4>
                    <h6 class="text-muted m-b-0">Ajuan PP</h6>
                </div>
                <div class="col-4 text-end">
                    <i class="feather icon-file-text f-28"></i>
                </div>
            </div>
            <div class="mt-2 text-muted">
                Sudah TTD Kadis: <strong>{{ number_format($layanan['pp']['ttd_kadis']) }}</strong>
            </div>
        </div>
        <div class="card-footer bg-c-blue">
            <div class="row align-items-center">
                <div class="col-9">
                    <p class="text-white m-b-0">Peraturan Perusahaan</p>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="col-sm-6 col-xl-3">
    <div class="card">
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-8">
                    <h4 class="text-c-green">{{ number_format($layanan['pjk3']['total']) }}</h4>
                    <h6 class="text-muted m-b-0">Perusahaan PJK3</h6>
                </div>
                <div class="col-4 text-end">
                    <i class="feather icon-briefcase f-28"></i>
                </div>
            </div>
        </div>
        <div class="card-footer bg-c-green">
            <div class="row align-items-center">
                <div class="col-9">
                    <p class="text-white m-b-0">Terverifikasi ACC</p>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="col-sm-6 col-xl-3">
    <div class="card">
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-8">
                    <h4 class="text-c-yellow">{{ number_format($layanan['suket']['total']) }}</h4>
                    <h6 class="text-muted m-b-0">Ajuan Suket</h6>
                </div>
                <div class="col-4 text-end">
                    <i class="feather icon-shield f-28"></i>
                </div>
            </div>
            <div class="mt-2 text-muted">
                Layak + TTD Kadis: <strong>{{ number_format($layanan['suket']['layak_ttd_kadis']) }}</strong>
            </div>
        </div>
        <div class="card-footer bg-c-yellow">
            <div class="row align-items-center">
                <div class="col-9">
                    <p class="text-white m-b-0">Suket K3</p>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="col-sm-6 col-xl-3">
    <div class="card">
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-8">
                    <h4 class="text-c-red">{{ number_format($layanan['pelatihan']['total']) }}</h4>
                    <h6 class="text-muted m-b-0">Pelatihan</h6>
                </div>
                <div class="col-4 text-end">
                    <i class="feather icon-book f-28"></i>
                </div>
            </div>
            <div class="mt-2 text-muted small">
                Pendaftar: <strong>{{ number_format($layanan['pelatihan']['pendaftar']) }}</strong><br>
                Diterima: <strong>{{ number_format($layanan['pelatihan']['diterima']) }}</strong>
                · Lulus: <strong>{{ number_format($layanan['pelatihan']['lulus']) }}</strong>
            </div>
        </div>
        <div class="card-footer bg-c-red">
            <div class="row align-items-center">
                <div class="col-9">
                    <p class="text-white m-b-0">BLK / Pelatihan</p>
                </div>
            </div>
        </div>
    </div>
</div>
