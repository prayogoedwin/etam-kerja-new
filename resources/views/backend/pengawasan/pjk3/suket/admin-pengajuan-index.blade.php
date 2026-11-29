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
                                    <h5 class="m-b-10">Pengajuan Suket Layak K3 oleh PJK3</h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-xl-12">
                        <div class="card">
                            <div class="card-body">
                                @include('backend.pengawasan.pjk3.suket._timeline-style')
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
                                        <a href="#" class="btn btn-outline-success btn-sm btn-export-suket" data-mode="excel">Download Excel</a>
                                        <a href="#" class="btn btn-success btn-sm btn-export-suket" data-mode="zip">Download ZIP (Excel + File)</a>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table id="simpletable" class="table table-bordered table-striped mb-0">
                                        <thead>
                                            <tr>
                                                <th>No</th>
                                                <th>PJK3</th>
                                                <th>Perusahaan diuji</th>
                                                <th>Kategori</th>
                                                <th>Status</th>
                                                <th>Aksi</th>
                                            </tr>
                                        </thead>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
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
                    url: '{{ route('pengawasan.suket.admin.pengajuan') }}',
                    data: function(d) {
                        d.filter_status = $('#filter_status').val();
                        d.tanggal_start = $('#tanggal_start').val();
                        d.tanggal_end = $('#tanggal_end').val();
                    }
                },
                autoWidth: false,
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'pjk3' },
                    { data: 'perusahaan' },
                    { data: 'kategori_nama' },
                    { data: 'status_label', orderable: false, searchable: false, width: '280px' },
                    { data: 'options', orderable: false, searchable: false },
                ]
            });

            $('#filter_status, #tanggal_start, #tanggal_end').on('change', function() {
                table.ajax.reload();
            });

            $('.btn-export-suket').on('click', function(e) {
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
                window.location.href = '{{ route('pengawasan.suket.admin.pengajuan.export') }}?' + params.toString();
            });
        });
    </script>
@endpush
