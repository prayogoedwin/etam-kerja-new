@extends('backend.template.backend')

@section('title', 'Dashboard Bidang Hubungan Industrial dan Jamsostek')

@section('content')
<body class="box-layout container background-green">
    <div class="pcoded-main-container">
        <div class="pcoded-content">
            <div class="page-header">
                <div class="page-block">
                    <div class="row align-items-center">
                        <div class="col-md-12">
                            <div class="page-header-title">
                                <h5 class="m-b-10">Dashboard Bidang Hubungan Industrial dan Jamsostek</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="#"><i class="feather icon-home"></i></a></li>
                                <li class="breadcrumb-item active">Dashboard</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                @foreach ([
                    ['label' => 'Total Ajuan', 'value' => $stats['total'], 'color' => 'primary', 'icon' => 'file-text'],
                    ['label' => 'Menunggu Verifikasi', 'value' => $stats['menunggu'], 'color' => 'secondary', 'icon' => 'clock'],
                    ['label' => 'Disetujui Kabid', 'value' => $stats['acc'], 'color' => 'success', 'icon' => 'check-circle'],
                    ['label' => 'Dikembalikan ke Kasi', 'value' => $stats['revisi'], 'color' => 'warning', 'icon' => 'refresh-cw'],
                    ['label' => 'Selesai', 'value' => $stats['selesai'], 'color' => 'info', 'icon' => 'check-square'],
                ] as $item)
                    <div class="col-md-6 col-lg mb-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="rounded-circle bg-{{ $item['color'] }} bg-opacity-10 p-3 me-3">
                                    <i class="feather icon-{{ $item['icon'] }} text-{{ $item['color'] }}" style="font-size: 24px;"></i>
                                </div>
                                <div>
                                    <p class="text-muted mb-0 small">{{ $item['label'] }}</p>
                                    <h4 class="mb-0">{{ number_format($item['value']) }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-0">Ajuan Peraturan Perusahaan Terbaru</h5>
                        <small class="text-muted">Pengajuan yang telah melewati verifikasi Admin dan Kasi.</small>
                    </div>
                    <a href="{{ route('hi.pp.kabid.index') }}" class="btn btn-primary btn-sm">
                        Lihat Semua Ajuan
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Perusahaan</th>
                                    <th>Jenis Ajuan</th>
                                    <th>Nomor</th>
                                    <th>Status Kabid</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($terbaru as $ajuan)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $ajuan->perusahaan->penyedia->name ?? $ajuan->perusahaan->name ?? '-' }}</td>
                                        <td>{{ $ajuan->jenisAjuan->nama ?? '-' }}</td>
                                        <td>{{ $ajuan->nomor ?? '-' }}</td>
                                        <td>
                                            @switch((int) $ajuan->verifikasi_kabid)
                                                @case(8) <span class="badge bg-primary">Selesai</span> @break
                                                @case(1) <span class="badge bg-success">ACC</span> @break
                                                @case(2) <span class="badge bg-warning">Dikembalikan ke Kasi</span> @break
                                                @default <span class="badge bg-secondary">Menunggu</span>
                                            @endswitch
                                        </td>
                                        <td class="text-center">
                                            <a href="{{ route('hi.pp.kabid.detail', $ajuan->id) }}" class="btn btn-outline-info btn-sm">Detail</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">Belum ada ajuan untuk ditampilkan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
@endsection
