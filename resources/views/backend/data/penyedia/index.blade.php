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
                                    <h5 class="m-b-10">Pemberi Kerja</h5>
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

                    <div class="col-sm-6" hidden>
                        <!-- Tombol untuk mengunduh CSV -->
                        {{-- <a href="{{ route('datapencari.exportCsv') }}" class="btn btn-success">Unduh CSV</a> --}}
                        {{-- <a href="javascript:void(0);" id="downloadCsv" class="btn btn-info">Unduh CSV</a> --}}

                    </div>
                    <div class="col-sm-6 text-end">
                    </div>
                </div>


                <!-- customar project  start -->
                <div class="col-xl-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="row align-items-end m-l-0 mb-3">
                                <div class="col-md-4">
                                    <label class="form-label mb-1" for="filter_id_integration">Filter User Integrasi</label>
                                    <select id="filter_id_integration" class="form-control">
                                        <option value="">Semua</option>
                                        <option value="none">Tanpa Integrasi</option>
                                        @foreach (($integrasiOptions ?? collect()) as $item)
                                            <option value="{{ $item->id }}">
                                                {{ $item->username }}{{ $item->keterangan ? ' — '.$item->keterangan : '' }} (#{{ $item->id }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-8 text-end">
                                    <a href="javascript:void(0);" id="downloadCsv" class="btn btn-success">Unduh CSV</a>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table id="simpletable" class="table table-bordered table-striped mb-0">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Integrasi</th>
                                            <th>Nama</th>
                                            <th>Email</th>
                                            <th>Whatsapp</th>
                                            <th>NIB</th>
                                            <th>Sektor</th>
                                            <th>Provinsi</th>
                                            <th>Kabkota</th>
                                            <th>Kecamatan</th>
                                            <th>Alamat</th>
                                            <th>Kodepos</th>
                                            <th>Website</th>
                                            <th>Telepon</th>
                                            <th>Jenis Perusahaan</th>
                                            <th>PJ Akun (jabatan)</th>
                                            <th>Tanggal Daftar</th>
                                        </tr>
                                    </thead>

                                </table>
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
        $(document).ready(function() {
            var table = $('#simpletable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('datapenyedia.index') }}',
                    data: function(d) {
                        d.id_integration = $('#filter_id_integration').val();
                    }
                },
                autoWidth: false, // Menonaktifkan auto-width
                columns: [{
                        data: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'integrasi_label',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'name'
                    },
                    {
                        data: 'user.email'
                    },
                    {
                        data: 'user.whatsapp'
                    },
                    {
                        data: 'nib'
                    },
                    {
                        data: 'sektor.name'
                    },
                    {
                        data: 'provinsi.name'
                    },
                    {
                        data: 'kabkota.name'
                    },
                    {
                        data: 'kecamatan.name'
                    },
                    {
                        data: 'alamat'
                    },
                    {
                        data: 'kodepos'
                    },
                    {
                        data: 'website'
                    },
                    {
                        data: 'telpon'
                    },
                    {
                        data: 'jenis_perusahaan'
                    },
                    {
                        data: 'jabatan'
                    },
                    {
                        data: 'created_at'
                    }
                ]
            });

            $('#filter_id_integration').on('change', function() {
                table.ajax.reload();
            });

            // Tombol untuk mengunduh CSV
            $('#downloadCsv').on('click', function() {
                // Pastikan table sudah terinisialisasi sebelum digunakan
                var searchTerm = table.search(); // Ambil term pencarian dari DataTable
                var integrasi = $('#filter_id_integration').val();

                // Buat URL dengan parameter pencarian
                var url = '{{ route('datapenyedia.exportCsv') }}?search=' + encodeURIComponent(searchTerm) +
                    '&id_integration=' + encodeURIComponent(integrasi || '');

                // Redirect ke URL ekspor CSV
                window.location.href = url;
            });
        });
    </script>
@endpush
