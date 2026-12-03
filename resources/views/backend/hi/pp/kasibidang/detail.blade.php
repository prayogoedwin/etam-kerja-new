@extends('backend.template.backend')

@section('content')

    <body class="box-layout container background-green">
        <!-- [ Main Content ] start -->
        <div class="pcoded-main-container">
            <div class="pcoded-content">


                 <!-- [ breadcrumb ] start -->
                <div class="page-header">
                    <div class="page-block">
                        <div class="row align-items-center">
                            <div class="col-md-12">
                                <div class="page-header-title">
                                    <h5 class="m-b-10">Detail Ajuan Peraturan Perusahaan</h5>
                                </div>
                                {{-- <ul class="breadcrumb">
                                    <li class="breadcrumb-item"><a href="index.html"><i class="feather icon-home"></i></a></li>
                                    <li class="breadcrumb-item"><a href="#!">Hospital</a></li>
                                    <li class="breadcrumb-item"><a href="#!">Department</a></li>
                                </ul> --}}
                            </div>
                        </div>
                    </div>
                </div>
                <!-- [ breadcrumb ] end -->


                <!-- [ Main Content ] start -->
                <div class="row">


                   <!-- customar project  start -->
                    <div class="col-xl-12">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Detail Pengajuan</h5>
                                <a href="{{ route('hi.pp.kasibidang.index') }}" class="btn btn-light btn-sm">
                                    <i class="feather icon-arrow-left"></i> Kembali
                                </a>
                            </div>
                            <div class="card-body">

                                {{-- ========== STATUS ========== --}}
                                <div class="alert alert-info d-flex justify-content-between align-items-center">
                                    <div>
                                        @if ($ajuan->revisiPerusahaanKedaluwarsa())
                                            <strong>Status Pengajuan:</strong> <span class="badge bg-danger">Berhenti/Kedaluwarsa</span> &nbsp;|&nbsp;
                                        @endif
                                        <strong>Status Admin:</strong>
                                        @if ((int) $ajuan->verifikasi_admin === 1)
                                            <span class="badge bg-success">ACC</span>
                                        @elseif ((int) $ajuan->verifikasi_admin === 2)
                                            <span class="badge bg-warning">Revisi</span>
                                        @else
                                            <span class="badge bg-secondary">Menunggu</span>
                                        @endif

                                        &nbsp;|&nbsp;
                                        <strong>Status Kasi:</strong>
                                        @if ((int) $ajuan->verifikasi_kasi === 1)
                                            <span class="badge bg-success">ACC</span>
                                        @elseif ((int) $ajuan->verifikasi_kasi === 2)
                                            <span class="badge bg-warning">Revisi</span>
                                        @else
                                            <span class="badge bg-secondary">Menunggu</span>
                                        @endif
                                        &nbsp;|&nbsp;
                                        <strong>Status Kabid:</strong>
                                        @if ($ajuan->verifikasi_kabid === null)
                                            <span class="badge bg-light text-dark">Ajuan lama</span>
                                        @elseif ((int) $ajuan->verifikasi_kabid === 1)
                                            <span class="badge bg-success">ACC</span>
                                        @elseif ((int) $ajuan->verifikasi_kabid === 2)
                                            <span class="badge bg-warning">Dikembalikan ke Kasi</span>
                                        @else
                                            <span class="badge bg-secondary">Menunggu</span>
                                        @endif
                                    </div>
                                </div>

                                @if ($ajuan->verifikasi_kabid !== null && (int) $ajuan->verifikasi_kabid === 2 && $ajuan->keterangan_revisi_kabid)
                                    <div class="alert alert-warning">
                                        <strong>Catatan Revisi Kabid:</strong><br>
                                        {{ $ajuan->keterangan_revisi_kabid }}
                                    </div>
                                @endif

                                @if ((int) $ajuan->verifikasi_admin === 2 && $ajuan->keterangan_revisi_admin)
                                    <div class="alert alert-warning">
                                        <strong>Catatan Revisi Admin:</strong><br>
                                        {{ $ajuan->keterangan_revisi_admin }}
                                    </div>
                                @endif

                                @if ((int) $ajuan->verifikasi_kasi === 2 && $ajuan->keterangan_revisi_kasi)
                                    <div class="alert alert-warning">
                                        <strong>Catatan Revisi Kasi:</strong><br>
                                        {{ $ajuan->keterangan_revisi_kasi }}

                                        @if ($ajuan->dok_revisi_kasi)
                                            <hr class="my-2">
                                            <strong>Dokumen Revisi:</strong>
                                            <a href="{{ asset('storage/' . $ajuan->dok_revisi_kasi) }}" target="_blank" class="text-primary">
                                                <i class="feather icon-file"></i> Lihat dokumen
                                            </a>
                                        @endif

                                        @if ($ajuan->batasRevisiPerusahaan())
                                            <hr class="my-2">
                                            <strong>Batas Revisi Perusahaan:</strong>
                                            {{ $ajuan->batasRevisiPerusahaan()->format('d-m-Y') }}
                                        @elseif ($ajuan->batas_revisi && $ajuan->verifikasi_kabid !== null)
                                            <hr class="my-2">
                                            <strong>Batas Tindak Lanjut Internal:</strong>
                                            {{ $ajuan->batas_revisi->format('d-m-Y') }}
                                        @endif
                                    </div>
                                @endif

                                {{-- ========== INFORMASI PERUSAHAAN ========== --}}
                                <h6 class="text-muted mb-3">Informasi Perusahaan</h6>
                                <div class="table-responsive mb-4">
                                    <table class="table table-sm table-borderless">
                                        <tr>
                                            <th width="30%">Nama Perusahaan</th>
                                            <td>{{ $ajuan->perusahaan->penyedia->name ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Email</th>
                                            <td>{{ $ajuan->perusahaan->email ?? '-' }}</td>
                                        </tr>
                                        @if ($ajuan->perusahaan && $ajuan->perusahaan->penyedia)
                                            <tr>
                                                <th>Alamat</th>
                                                <td>{{ $ajuan->perusahaan->penyedia->alamat ?? '-' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Telepon</th>
                                                <td>{{ $ajuan->perusahaan->penyedia->telpon ?? '-' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Status Perusahaan</th>
                                                <td>{{ getFullCompanyType($ajuan->perusahaan->penyedia->jenis_perusahaan) ?? '-' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Sektor Bidang Usaha</th>
                                                <td>{{ getSektorById($ajuan->perusahaan->penyedia->id_sektor)->name ?? '-' }}</td>
                                            </tr>
                                        @else
                                            <tr>
                                                <td colspan="2" class="text-muted">
                                                    <em>Profil perusahaan belum dilengkapi.</em>
                                                </td>
                                            </tr>
                                        @endif
                                    </table>
                                </div>

                                <hr>

                                {{-- ========== DATA PENGAJUAN ========== --}}
                                <h6 class="text-muted mb-3">Data Pengajuan</h6>
                                <div class="table-responsive mb-4">
                                    <table class="table table-sm table-borderless">
                                        <tr>
                                            <th width="30%">Jenis Ajuan</th>
                                            <td>{{ $ajuan->jenisAjuan->nama ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Surat Keputusan Izin Usaha:</th>
                                            {{-- <td>{{ $ajuan->surat_keputusan_izin_usaha ?? '-' }}</td> --}}
                                        </tr>
                                        <tr>
                                            <th>Nomor</th>
                                            <td>{{ $ajuan->nomor ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Tanggal</th>
                                            <td>{{ $ajuan->tanggal ? \Carbon\Carbon::parse($ajuan->tanggal)->format('d-m-Y') : '-' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Nama Serikat Pekerja</th>
                                            <td>{{ $ajuan->nama_serikat_pekerja ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Nomor Kepesertaan BPJS</th>
                                            <td>{{ $ajuan->nomor_peserta_bpjs ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Jumlah Pekerja Pusat</th>
                                            <td>{{ $ajuan->jumlah_pekerja_pusat ?? 0 }}</td>
                                        </tr>
                                        <tr>
                                            <th>Jumlah Pekerja Cabang</th>
                                            <td>{{ $ajuan->jumlah_pekerja_cabang ?? 0 }}</td>
                                        </tr>
                                        <tr>
                                            <th>Upah Bulanan Min</th>
                                            <td>Rp {{ number_format($ajuan->upah_pekerja_bulanan_min ?? 0, 0, ',', '.') }}</td>
                                        </tr>
                                        <tr>
                                            <th>Upah Bulanan Max</th>
                                            <td>Rp {{ number_format($ajuan->upah_pekerja_bulanan_max ?? 0, 0, ',', '.') }}</td>
                                        </tr>
                                        <tr>
                                            <th>Upah Harian Min</th>
                                            <td>Rp {{ number_format($ajuan->upah_pekerja_harian_min ?? 0, 0, ',', '.') }}</td>
                                        </tr>
                                        <tr>
                                            <th>Upah Harian Max</th>
                                            <td>Rp {{ number_format($ajuan->upah_pekerja_harian_max ?? 0, 0, ',', '.') }}</td>
                                        </tr>
                                        <tr>
                                            <th>Sistem Kerja Waktu Tertentu</th>
                                            <td>{{ $ajuan->sistem_hub_kerja_tertentu ?? 0 }} orang</td>
                                        </tr>
                                        <tr>
                                            <th>Sistem Kerja Waktu Tidak Tertentu</th>
                                            <td>{{ $ajuan->sistem_hub_kerja_tidak_tertentu ?? 0 }} orang</td>
                                        </tr>
                                        <tr>
                                            <th>
                                                Link googledrive dokumen
                                            </th>
                                            <td>
                                                @include('backend.hi.pp._link-dokumen')
                                                <br>
                                                <span class="badge badge-light-info"><small>Konsep Peraturan Perusahaan sebanyak 3 rangkap (tiap halaman wajib diparaf oleh manajemen perusahaan)</small></span>
                                            </td>
                                        </tr>
                                    </table>
                                </div>

                                {{-- ========== DOKUMEN UNGGAHAN ========== --}}
                                <h6 class="text-muted mb-3">Dokumen Unggahan</h6>
                                <div class="table-responsive mb-4">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th width="5%">No</th>
                                                <th>Syarat Dokumen</th>
                                                <th width="25%">File</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($syaratDokumen as $i => $dok)
                                                @php $existing = $uploadedDokumen[$dok->id] ?? null; @endphp
                                                <tr>
                                                    <td>{{ $i + 1 }}</td>
                                                    <td>{{ $dok->nama }}</td>
                                                    <td>
                                                        @if ($existing)
                                                            <a href="{{ asset('storage/' . $existing) }}"
                                                            target="_blank"
                                                            class="btn btn-sm btn-outline-primary">
                                                                <i class="feather icon-file"></i> Lihat
                                                            </a>
                                                        @else
                                                            <span class="text-muted">Belum diunggah</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="3" class="text-center text-muted">Tidak ada syarat dokumen.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>

                                {{-- ========== RIWAYAT AKTIVITAS ========== --}}
                                <h6 class="text-muted mb-3 mt-4">Riwayat Aktivitas</h6>
                                <div class="table-responsive mb-4">
                                    <table class="table table-sm table-hover">
                                        <thead class="table-light">
                                            <tr>
                                                <th width="5%">No</th>
                                                <th width="18%">Waktu</th>
                                                <th width="15%">Oleh</th>
                                                <th>Aktivitas</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($ajuan->logs as $i => $log)
                                                <tr>
                                                    <td>{{ $i + 1 }}</td>
                                                    <td>
                                                        <small>{{ $log->created_at?->format('d-m-Y H:i') }}</small>
                                                    </td>
                                                    <td>
                                                        <small>
                                                            <strong>{{ $log->user->name ?? 'System' }}</strong><br>
                                                            <span class="badge bg-secondary">{{ $log->role ?? '-' }}</span>
                                                        </small>
                                                    </td>
                                                    <td>
                                                        {{ $log->description ?? $log->action }}

                                                        @if (!empty($log->meta))
                                                            <details class="mt-1">
                                                                <summary class="text-muted small" style="cursor:pointer;">Detail</summary>
                                                                <pre class="small bg-light p-2 mt-1 mb-0" style="white-space: pre-wrap;">{{ json_encode($log->meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                                            </details>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="4" class="text-center text-muted py-3">
                                                        <i class="feather icon-clock"></i> Belum ada aktivitas.
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>

                                {{-- ========== TOMBOL VERIFIKASI ========== --}}
                                <div class="d-flex justify-content-end mt-4">
                                    @if ($ajuan->verifikasi_kabid !== null && (int) $ajuan->verifikasi_kasi === 1 && (int) $ajuan->verifikasi_kabid === 2)
                                        <a href="{{ route('hi.pp.kasibidang.verifikasi', $ajuan->id) }}" class="btn btn-warning">
                                            <i class="feather icon-refresh-cw"></i> Tindak Lanjuti Revisi Kabid
                                        </a>
                                    @elseif ((int) $ajuan->verifikasi_kasi === 0 && ($ajuan->verifikasi_kabid === null || (int) $ajuan->verifikasi_kabid === 0))
                                        <a href="{{ route('hi.pp.kasibidang.verifikasi', $ajuan->id) }}"
                                        class="btn btn-success">
                                            <i class="feather icon-check"></i> Verifikasi
                                        </a>
                                    @elseif ($ajuan->verifikasi_kabid === null)
                                        <a href="{{ route('hi.pp.kasibidang.verifikasi', $ajuan->id) }}"
                                        class="btn btn-warning">
                                            <i class="feather icon-refresh-cw"></i> Ubah Verifikasi
                                        </a>
                                    @else
                                        <span class="text-muted">Pengajuan tidak sedang menunggu keputusan Kasi.</span>
                                    @endif
                                </div>

                            </div>
                        </div>
                    </div>
                    <!-- customar project  end -->


                </div>
                <!-- [ Main Content ] end -->


            </div>
        </div>

    </body>
@endsection


@push('js')
<script>

</script>
@endpush

