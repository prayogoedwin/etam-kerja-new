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
                                    <h5 class="m-b-10">Lowongan Kerja</h5>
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
                                </div>
                                <div class="table-responsive">
                                    <table id="simpletable" class="table table-bordered table-striped mb-0">
                                        <thead>
                                            <tr>
                                                <th>No</th>
                                                <th>Integrasi</th>
                                                <th>Judul Lowongan</th>
                                                <th>Status Acc</th>
                                                <th>Tgl Mulai</th>
                                                <th>Tgl Selesai</th>
                                                <th>Pemberi Kerja</th>
                                                <th>Deskripsi</th>
                                                <th>Aksi</th>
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

        <div class="modal fade" id="modal-edit" tabindex="-1" role="dialog" aria-labelledby="modalEditLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalEditLabel">Edit Admin</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="editAdminForm">
                            <input type="hidden" id="editId">
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label for="">Disediakan untuk</label>
                                    <select class="form-control" name="is_lowongan_disabilitas" id="is_lowongan_disabilitas"
                                        disabled>
                                        <option value="0">Umum</option>
                                        <option value="1">Disabilitas</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label for="jab">Jabatan</label>
                                    <select class="form-control" name="jabatan_id" id="jabatan_id" disabled>
                                        <option value="">Pilih Jabatan</option>
                                        @foreach ($jabatans as $jab)
                                            <option value="{{ $jab->id }}">{{ $jab->nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label for="jab">Sektor</label>
                                    <select class="form-control" name="sektor_id" id="sektor_id" disabled>
                                        <option value="">Pilih Sektor</option>
                                        @foreach ($sektors as $sekt)
                                            <option value="{{ $sekt->id }}">{{ $sekt->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-sm-12">
                                <div class="row">
                                    <div class="col-6">
                                        <label for="jab">Tanggal Mulai</label>
                                        <input type="date" class="form-control" name="tanggal_start" id="tanggal_start">
                                    </div>
                                    <div class="col-6">
                                        <label for="jab">Tanggal Selesai</label>
                                        <input type="date" class="form-control" name="tanggal_end" id="tanggal_end">
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label class="floating-label" for="jdllow">Judul Lowongan</label>
                                    <textarea class="form-control" id="judul_lowongan" name="judul_lowongan" rows="3"></textarea>
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label for="jab">Kabupaten / Kota</label>
                                    <select class="form-control" name="kabkota_id" id="kabkota_id" disabled>
                                        <option value="">Pilih Kabkota</option>
                                        @foreach ($kabkotas as $kabkot)
                                            <option value="{{ $kabkot->id }}">{{ $kabkot->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="col-sm-12">
                                    <div class="form-group">
                                        {{-- <label class="floating-label" for="pertanyaan">Lokasi Penempatan</label> --}}
                                        <input class="form-control" type="text" id="lokasi_penempatan_text"
                                            name="lokasi_penempatan_text" disabled>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="row">
                                    <div class="col-6">
                                        <label class="floating-label" for="kisgaji">Kisaran Gaji Awal</label>
                                        <input type="text" class="form-control" name="kisaran_gaji" id="kisaran_gaji"
                                            disabled>
                                    </div>
                                    <div class="col-6">
                                        <label class="floating-label" for="kisgajiakhir">Kisaran Gaji Akhir</label>
                                        <input type="text" class="form-control" name="kisaran_gaji_akhir"
                                            id="kisaran_gaji_akhir" disabled>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="row">
                                    <div class="col-6">
                                        <label class="floating-label" for="jumpri">Jumlah Pria</label>
                                        <input type="number" class="form-control" name="jumlah_pria" id="jumlah_pria"
                                            disabled>
                                    </div>
                                    <div class="col-6">
                                        <label class="floating-label" for="jumwat">Jumlah Wanita</label>
                                        <input type="number" class="form-control" name="jumlah_wanita"
                                            id="jumlah_wanita" disabled>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label class="floating-label" for="desk">Deskripsi</label>
                                    <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3"></textarea>
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label for="pendid">Pendidikan</label>
                                    <select class="form-control" name="pendidikan_id" id="pendidikan_id" disabled>
                                        <option value="">Pilih Pendidikan</option>
                                        @foreach ($pendidikans as $pend)
                                            <option value="{{ $pend->id }}">{{ $pend->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            {{-- <div class="col-sm-12">
                                <div class="form-group">
                                    <label for="jur">Jurusan</label>
                                    <select class="form-control" name="jurusan_id" id="jurusan_id" required>
                                        <option selected disabled>Pilih Jurusan</option>
                                    </select>
                                </div>
                            </div> --}}
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label for="stskawin">Status Perkawinan</label>
                                    <select class="form-control" id="status_perkawinan_id" name="status_perkawinan_id"
                                        disabled>
                                        <option value="">Pilih Status</option>
                                        @foreach ($maritals as $marit)
                                            <option value="{{ $marit->id }}">{{ $marit->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label for="stskawin">Lingkup Lowongan</label>
                                    <select class="form-control" id="lingkup_lowongan" name="lingkup_lowongan" disabled>
                                        <option>Pilih Lingkup</option>
                                        @foreach ($lingkup_low as $dt)
                                            <option value="{{ $dt['kode'] }}">{{ $dt['name'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label for="jur">Status Acc</label>
                                    <select class="form-control" name="status_id" id="status_id" required>
                                        <option value="">Pilih Status Acc</option>
                                        <option value="0">Menunggu</option>
                                        <option value="1">Lowongan Acc</option>
                                        <option value="2">Lowongan Ditolak</option>
                                        <option value="3">Lowongan Ditutup</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-sm-12">
                                <button class="float-end btn btn-warning" onclick="updateData()"
                                    type="button">Update</button>
                            </div>

                        </form>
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
                    url: '{{ route('lowongan.admin.index') }}',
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
                        data: 'judul_lowongan'
                    },
                    {
                        data: 'progress.name'
                    },
                    {
                        data: 'tanggal_start'
                    },
                    {
                        data: 'tanggal_end'
                    },
                    {
                        data: 'penyedia.name'
                    },
                    {
                        data: 'deskripsi',
                        render: function(data, type, row) {
                            return data && data.length > 100 ? data.substring(0, 100) + '...' : data;
                        }
                    },
                    {
                        data: 'options',
                        orderable: false,
                        searchable: false
                    },
                ]
            });

            $('#filter_id_integration').on('change', function() {
                table.ajax.reload();
            });
        });
    </script>

    <script>
        $(document).ready(function() {
            $('#tambahForm').submit(function(e) {
                e.preventDefault(); // Prevent form from submitting normally

                // Clear previous error messages
                $('#errorMessages').html('').addClass('d-none');

                $.ajax({
                    type: 'POST',
                    url: '{{ route('lowongan.add') }}', // Ganti dengan rute yang sesuai
                    data: {
                        jabatan_id: $('#jabatan_id').val(),
                        sektor_id: $('#sektor_id').val(),
                        tanggal_start: $('#tanggal_start').val(),
                        tanggal_end: $('#tanggal_end').val(),
                        judul_lowongan: $('#judul_lowongan').val(),
                        kabkota_id: $('#kabkota_id').val(),
                        lokasi_penempatan_text: $('#lokasi_penempatan_text').val(),
                        jumlah_pria: $('#jumlah_pria').val(),
                        jumlah_wanita: $('#jumlah_wanita').val(),
                        deskripsi: $('#deskripsi').val(),
                        pendidikan_id: $('#pendidikan_id').val(),
                        jurusan_id: $('#jurusan_id').val(),
                        marital_id: $('#status_perkawinan_id').val(),
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success) {
                            alert('Berhasil menambahkan data');
                            $('#modal-report').modal('hide');
                            location.reload(); // Refresh halaman
                        } else {
                            // If validation errors are found, display them in an alert
                            if (response.errors) {
                                let errorMessages = '';
                                $.each(response.errors, function(key, value) {
                                    $.each(value, function(index, errorMessage) {
                                        errorMessages += errorMessage +
                                            '\n'; // Gabungkan pesan error
                                    });
                                });
                                alert('Terjadi kesalahan:\n' + errorMessages);
                            } else {
                                alert('Gagal menambahkan data');
                            }
                        }
                    },
                    error: function(xhr, status, error) {
                        alert('Terjadi kesalahan: ' + error);
                    }
                });
            });
        });
    </script>

    <script>
        function showEditModal(id) {
            var detailUrl = "{{ route('lowongan.admin.detail', ':id') }}".replace(':id', id);
            $.ajax({
                url: detailUrl,
                type: 'GET',
                success: function(response) {
                    let dt = response.data;

                    // Isi data modal dengan data yang diperoleh
                    $('#editId').val(dt.id);
                    $('#is_lowongan_disabilitas').val(dt.is_lowongan_disabilitas).change();
                    $('#kabkota_id').val(dt.kabkota_id).change();
                    $('#jabatan_id').val(dt.jabatan_id).change();
                    $('#sektor_id').val(dt.sektor_id).change();
                    $('#tanggal_start').val(dt.tanggal_start);
                    $('#tanggal_end').val(dt.tanggal_end);


                    $('#judul_lowongan').val(dt.judul_lowongan);
                    $('#lokasi_penempatan_text').val(dt.lokasi_penempatan_text);
                    $('#jumlah_pria').val(dt.jumlah_pria);
                    $('#jumlah_wanita').val(dt.jumlah_wanita);
                    $('#kisaran_gaji').val(formatRupiah(dt.kisaran_gaji));
                    $('#kisaran_gaji_akhir').val(formatRupiah(dt.kisaran_gaji_akhir));
                    $('#deskripsi').val(dt.deskripsi);

                    $('#pendidikan_id').val(dt.pendidikan_id);
                    $('#status_perkawinan_id').val(dt.marital_id);

                    $('#status_id').val(dt.status_id);

                    $('#lingkup_lowongan').val(dt.lingkup_lowongan).trigger('change');

                    // $('#editPertanyaan').val(dt.name);
                    // $('#editJawaban').val(dt.description);

                    // Tampilkan modal edit
                    $('#modal-edit').modal('show');
                },
                error: function(xhr) {
                    alert('Error: ' + xhr.responseText);
                }
            });
        }

        function formatRupiah(angka) {
            if (angka === null || angka === undefined || angka === '') {
                return '';
            }
            return angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }
    </script>

    <script>
        function updateData() {
            // Get data from the modal form
            var id = $('#editId').val();
            var stsid = $('#status_id').val();

            // Send the data to the update route
            $.ajax({
                url: "{{ route('lowongan.admin.update', ':id') }}".replace(':id', id),
                type: 'PUT',
                data: {
                    _token: "{{ csrf_token() }}", // CSRF token for security
                    name: name,
                    status_id: stsid
                },
                success: function(response) {
                    if (response.success) {
                        // Display success message
                        alert(response.message);
                        // Close modal
                        $('#modal-edit').modal('hide');
                        // Optionally, reload the table or page to reflect the update
                        location.reload();
                    } else {
                        // Display error message
                        alert('Error: ' + response.message);
                    }
                },
                error: function(xhr) {
                    alert('Error: ' + xhr.responseText);
                }
            });
        }
    </script>

    <script>
        function confirmDelete(id) {
            // Konfirmasi penghapusan
            var deleteUrl = "{{ route('faq.softdelete', ':id') }}".replace(':id', id);
            if (confirm("Yakin hapus data?")) {
                // Kirim request ke server untuk menghapus data
                $.ajax({
                    url: deleteUrl,
                    type: 'DELETE',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'), // Menyertakan CSRF token
                    },
                    success: function(response) {
                        // Jika berhasil, reload DataTable
                        alert(response.message); // Menampilkan pesan
                        $('#simpletable').DataTable().ajax.reload(); // Reload data tabel
                    },
                    error: function(xhr, status, error) {
                        // Tampilkan error jika ada masalah
                        alert('Error: ' + xhr.responseText);
                    }
                });
            }
        }
    </script>

    <script>
        $(document).ready(function() {
            $('#pendidikan_id').on('change', function() {
                // console.log(this.value);
                var kd = this.value

                // Panggil API untuk mendapatkan kecamatan berdasarkan kabkota_id
                $.ajax({
                    url: "{{ route('get-jurusan-bypendidikan', ':id') }}".replace(':id',
                        kd), // Panggil API
                    type: 'GET',
                    success: function(response) {
                        // Kosongkan dropdown kecamatan sebelumnya
                        $('#jurusan_id').empty();

                        // Tambahkan opsi default
                        $('#jurusan_id').append(
                            '<option selected disabled>Pilih Jurusan</option>');

                        // Loop data kecamatan dan tambahkan ke dropdown
                        $.each(response, function(index, jurusan) {
                            $('#jurusan_id').append('<option value="' + jurusan.id +
                                '">' +
                                jurusan.nama + '</option>');
                        });
                    },
                    error: function(xhr) {
                        console.error(xhr);
                    }
                });
            });
        });
    </script>
@endpush
