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
                                    <h5 class="m-b-10">Ajuan Peraturan Perusahaan</h5>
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
                            <div class="card-body">
                                <div class="row align-items-end m-l-0 mb-3">
                                    <div class="col-md-3">
                                        <label class="form-label mb-1" for="filter_status">Filter status</label>
                                        <select id="filter_status" class="form-control">
                                            <option value="">Semua status</option>
                                            @foreach ($statusLabels as $key => $label)
                                                <option value="{{ $key }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label mb-1" for="tanggal_start">Tanggal mulai</label>
                                        <input type="date" id="tanggal_start" class="form-control">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label mb-1" for="tanggal_end">Tanggal akhir</label>
                                        <input type="date" id="tanggal_end" class="form-control">
                                    </div>
                                    <div class="col-md-5 text-md-end mt-2 mt-md-0">
                                        <a href="#" class="btn btn-outline-success btn-sm btn-export-pp" data-mode="excel">Download Excel</a>
                                        <a href="#" class="btn btn-success btn-sm btn-export-pp" data-mode="zip">Download ZIP (Excel + File)</a>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table id="simpletable" class="table table-bordered table-striped mb-0">
                                        <thead>
                                            <th>No</th>
                                            <th>Jenis Ajuan</th>
                                            <th>Nomor</th>
                                            <th>Tanggal</th>
                                            <th>Status Admin</th>
                                            <th>Status Kasi</th>
                                            <th>Status Kabid</th>
                                            <th>Options</th>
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
                url: '{{ route('hi.pp.admbidang.index') }}',
                data: function(d) {
                    d.filter_status = $('#filter_status').val();
                    d.tanggal_start = $('#tanggal_start').val();
                    d.tanggal_end = $('#tanggal_end').val();
                }
            },
            autoWidth: false,
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'jenis_ajuan_nama', name: 'jenis_ajuan_nama' },
                { data: 'nomor', name: 'nomor' },
                { data: 'tanggal_fmt', name: 'tanggal_fmt' },
                { data: 'status_admin', name: 'status_admin', orderable: false, searchable: false },
                { data: 'status_kasi',  name: 'status_kasi',  orderable: false, searchable: false },
                { data: 'status_kabid', name: 'status_kabid', orderable: false, searchable: false },
                { data: 'options',      name: 'options',      orderable: false, searchable: false }
            ]
        });

        $('#filter_status, #tanggal_start, #tanggal_end').on('change', function() {
            table.ajax.reload();
        });

        $('.btn-export-pp').on('click', function(e) {
            e.preventDefault();
            var params = new URLSearchParams();
            params.set('mode', $(this).data('mode') || 'zip');
            var status = $('#filter_status').val();
            var start = $('#tanggal_start').val();
            var end = $('#tanggal_end').val();
            if (status !== '') {
                params.set('filter_status', status);
            }
            if (start !== '') {
                params.set('tanggal_start', start);
            }
            if (end !== '') {
                params.set('tanggal_end', end);
            }
            window.location.href = '{{ route('hi.pp.admbidang.export') }}?' + params.toString();
        });
    });
</script>
@endpush
