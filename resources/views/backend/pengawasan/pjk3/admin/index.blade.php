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
                                    <h5 class="m-b-10">Pendaftaran PJK3</h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-xl-12">
                        <div class="card">
                            <div class="card-body">
                                <div class="row align-items-end m-l-0 mb-3">
                                    <div class="col-md-3">
                                        <label class="form-label mb-1" for="filter_aktif">Filter aktif</label>
                                        <select id="filter_aktif" class="form-control">
                                            <option value="">Semua</option>
                                            <option value="aktif">Aktif</option>
                                            <option value="nonaktif">Nonaktif</option>
                                        </select>
                                    </div>
                                    <div class="col-md-9 text-md-end mt-2 mt-md-0">
                                        <a href="#" id="btn-export-excel" class="btn btn-success btn-sm">Download Excel</a>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table id="simpletable" class="table table-bordered table-striped mb-0">
                                        <thead>
                                            <tr>
                                                <th>No</th>
                                                <th>Perusahaan</th>
                                                <th>Tanggal Ajuan</th>
                                                <th>Status</th>
                                                <th>Masa Berlaku SKP Perusahaan</th>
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
                    url: '{{ route('pengawasan.pjk3.admin.index') }}',
                    data: function(d) {
                        d.filter_aktif = $('#filter_aktif').val();
                    }
                },
                autoWidth: false,
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'perusahaan' },
                    { data: 'tanggal_fmt' },
                    { data: 'status_label' },
                    { data: 'masa_berlaku_fmt' },
                    { data: 'options', orderable: false, searchable: false },
                ]
            });

            $('#filter_aktif').on('change', function() {
                table.ajax.reload();
            });

            $('#btn-export-excel').on('click', function(e) {
                e.preventDefault();
                var filter = $('#filter_aktif').val();
                var url = '{{ route('pengawasan.pjk3.admin.export') }}';
                if (filter !== '') {
                    url += '?filter_aktif=' + encodeURIComponent(filter);
                }
                window.location.href = url;
            });
        });
    </script>
@endpush
