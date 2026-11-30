@extends('backend.template.backend')

@section('title', 'Verifikasi Kabid — Peraturan Perusahaan')

@section('content')
<body class="box-layout container background-green">
    <div class="pcoded-main-container">
        <div class="pcoded-content">
            <div class="page-header"><div class="page-block"><h5>Ajuan Peraturan Perusahaan</h5></div></div>
            <div class="card">
                <div class="card-header">
                    <h5>Daftar Pengajuan — Verifikasi Kabid</h5>
                    <p class="text-muted mb-0">Ajuan baru yang telah disetujui Admin dan Kasi.</p>
                </div>
                <div class="card-body">
                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead><tr><th>No</th><th>Perusahaan</th><th>Jenis Ajuan</th><th>Nomor</th><th>Tanggal</th><th>Status Kabid</th><th>Aksi</th></tr></thead>
                            <tbody>
                                @forelse ($ajuans as $ajuan)
                                    <tr>
                                        <td>{{ $ajuans->firstItem() + $loop->index }}</td>
                                        <td>{{ $ajuan->perusahaan->penyedia->name ?? $ajuan->perusahaan->name ?? '-' }}</td>
                                        <td>{{ $ajuan->jenisAjuan->nama ?? '-' }}</td>
                                        <td>{{ $ajuan->nomor ?? '-' }}</td>
                                        <td>{{ $ajuan->tanggal ? $ajuan->tanggal->format('d-m-Y') : '-' }}</td>
                                        <td>
                                            @if ((int) $ajuan->verifikasi_admin === 8 && (int) $ajuan->verifikasi_kasi === 8 && $ajuan->dok_final_konsep_pp)
                                                <span class="badge bg-primary">Selesai</span>
                                            @elseif ((int) $ajuan->verifikasi_kabid === 1)
                                                <span class="badge bg-success">ACC</span>
                                            @elseif ((int) $ajuan->verifikasi_kabid === 2)
                                                <span class="badge bg-warning">Dikembalikan ke Kasi</span>
                                            @else
                                                <span class="badge bg-secondary">Menunggu</span>
                                            @endif
                                        </td>
                                        <td><a href="{{ route('hi.pp.kabid.detail', $ajuan->id) }}" class="btn btn-info btn-sm">Detail</a></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center text-muted">Belum ada ajuan untuk Kabid.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    {{ $ajuans->links() }}
                </div>
            </div>
        </div>
    </div>
</body>
@endsection
