@extends('backend.template.backend')

@section('title', 'Detail Ajuan PP — Kabid')

@section('content')
<body class="box-layout container background-green">
    <div class="pcoded-main-container">
        <div class="pcoded-content">
            <div class="page-header"><div class="page-block"><h5>Detail Ajuan Peraturan Perusahaan</h5></div></div>
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Detail Pengajuan</h5>
                    <a href="{{ route('hi.pp.kabid.index') }}" class="btn btn-light btn-sm">Kembali</a>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <strong>Admin:</strong> {{ $isSelesai ? 'Selesai' : 'ACC' }} &nbsp;|&nbsp;
                        <strong>Kasi:</strong> {{ $isSelesai ? 'Selesai' : 'ACC' }} &nbsp;|&nbsp;
                        <strong>Kabid:</strong>
                        {{ $isSelesai ? 'Selesai' : ((int) $ajuan->verifikasi_kabid === 1 ? 'ACC' : ((int) $ajuan->verifikasi_kabid === 2 ? 'Dikembalikan ke Kasi' : 'Menunggu')) }}
                    </div>
                    @if ((int) $ajuan->verifikasi_kabid === 2 && $ajuan->keterangan_revisi_kabid)
                        <div class="alert alert-warning"><strong>Catatan Kabid:</strong><br>{{ $ajuan->keterangan_revisi_kabid }}</div>
                    @endif
                    <h6>Informasi Perusahaan</h6>
                    <div class="table-responsive mb-4"><table class="table table-sm table-borderless">
                        <tr><th width="30%">Nama Perusahaan</th><td>{{ $ajuan->perusahaan->penyedia->name ?? $ajuan->perusahaan->name ?? '-' }}</td></tr>
                        <tr><th>Email</th><td>{{ $ajuan->perusahaan->email ?? '-' }}</td></tr>
                        <tr><th>Alamat</th><td>{{ $ajuan->perusahaan->penyedia->alamat ?? '-' }}</td></tr>
                        <tr><th>Telepon</th><td>{{ $ajuan->perusahaan->penyedia->telpon ?? '-' }}</td></tr>
                    </table></div>
                    <h6>Data Pengajuan</h6>
                    <div class="table-responsive mb-4"><table class="table table-sm table-borderless">
                        <tr><th width="30%">Jenis Ajuan</th><td>{{ $ajuan->jenisAjuan->nama ?? '-' }}</td></tr>
                        <tr><th>Nomor</th><td>{{ $ajuan->nomor ?? '-' }}</td></tr>
                        <tr><th>Tanggal</th><td>{{ $ajuan->tanggal ? $ajuan->tanggal->format('d-m-Y') : '-' }}</td></tr>
                        <tr><th>Nama Serikat Pekerja</th><td>{{ $ajuan->nama_serikat_pekerja ?? '-' }}</td></tr>
                        <tr><th>Nomor Kepesertaan BPJS</th><td>{{ $ajuan->nomor_peserta_bpjs ?? '-' }}</td></tr>
                        <tr><th>Jumlah Pekerja Pusat / Cabang</th><td>{{ $ajuan->jumlah_pekerja_pusat ?? 0 }} / {{ $ajuan->jumlah_pekerja_cabang ?? 0 }}</td></tr>
                        <tr><th>Upah Bulanan Min / Max</th><td>Rp {{ number_format($ajuan->upah_pekerja_bulanan_min ?? 0, 0, ',', '.') }} / Rp {{ number_format($ajuan->upah_pekerja_bulanan_max ?? 0, 0, ',', '.') }}</td></tr>
                        <tr><th>Upah Harian Min / Max</th><td>Rp {{ number_format($ajuan->upah_pekerja_harian_min ?? 0, 0, ',', '.') }} / Rp {{ number_format($ajuan->upah_pekerja_harian_max ?? 0, 0, ',', '.') }}</td></tr>
                        <tr><th>Pekerja Waktu Tertentu / Tidak Tertentu</th><td>{{ $ajuan->sistem_hub_kerja_tertentu ?? 0 }} / {{ $ajuan->sistem_hub_kerja_tidak_tertentu ?? 0 }}</td></tr>
                        <tr><th>Link googledrive dokumen</th><td>@include('backend.hi.pp._link-dokumen')</td></tr>
                    </table></div>
                    @if ($hasSkPreview)
                        <h6>Preview SK dari Admin Bidang</h6>
                        <div class="mb-4">
                            <iframe
                                src="{{ route('hi.pp.kabid.preview-sk', $ajuan->id) }}"
                                title="Preview dokumen SK"
                                style="width: 100%; height: 720px; border: 1px solid #dee2e6; border-radius: .25rem;"
                            ></iframe>
                            <a class="btn btn-sm btn-outline-primary mt-2" target="_blank" rel="noopener noreferrer"
                               href="{{ route('hi.pp.kabid.preview-sk', $ajuan->id) }}">Buka PDF di tab baru</a>
                        </div>
                    @endif
                    <h6>Dokumen Unggahan</h6>
                    <div class="table-responsive mb-4"><table class="table table-bordered">
                        <thead><tr><th>No</th><th>Syarat Dokumen</th><th>File</th></tr></thead>
                        <tbody>
                            @forelse ($syaratDokumen as $dok)
                                <tr><td>{{ $loop->iteration }}</td><td>{{ $dok->nama }}</td><td>
                                    @if ($uploadedDokumen->get($dok->id))
                                        <a href="{{ asset('storage/' . $uploadedDokumen->get($dok->id)) }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary">Lihat</a>
                                    @else
                                        <span class="text-muted">Belum diunggah</span>
                                    @endif
                                </td></tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted">Tidak ada syarat dokumen.</td></tr>
                            @endforelse
                        </tbody>
                    </table></div>
                    <h6>Riwayat Aktivitas</h6>
                    <div class="table-responsive"><table class="table table-sm table-hover">
                        <thead><tr><th>Waktu</th><th>Oleh</th><th>Aktivitas</th></tr></thead>
                        <tbody>
                            @forelse ($ajuan->logs as $log)
                                <tr><td>{{ $log->created_at?->format('d-m-Y H:i') }}</td><td>{{ $log->user->name ?? 'System' }} ({{ $log->role ?? '-' }})</td><td>{{ $log->description ?? $log->action }}
                                    @if (!empty($log->meta['keterangan']))<br><small>{{ $log->meta['keterangan'] }}</small>@endif
                                </td></tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted">Belum ada aktivitas.</td></tr>
                            @endforelse
                        </tbody>
                    </table></div>
                    @if ((int) $ajuan->verifikasi_kabid === 0)
                        <div class="d-flex justify-content-end mt-4"><a href="{{ route('hi.pp.kabid.verifikasi', $ajuan->id) }}" class="btn btn-primary">Verifikasi</a></div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</body>
@endsection
