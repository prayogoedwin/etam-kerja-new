@extends('backend.template.backend')

@section('content')
    <style>
        .icon-picker{display:grid;grid-template-columns:repeat(auto-fill,minmax(78px,1fr));gap:8px;max-height:220px;overflow:auto;padding:4px}
        .icon-opt{border:2px solid #e3e8ef;border-radius:10px;background:#fff;padding:8px 4px;display:flex;flex-direction:column;align-items:center;gap:4px;cursor:pointer;font-size:10.5px;line-height:1.2;color:#5b6b82;text-align:center}
        .icon-opt span.i{width:34px;height:34px;border-radius:9px;display:flex;align-items:center;justify-content:center;color:#fff}
        .icon-opt span.i svg{width:18px;height:18px}
        .icon-opt.active{border-color:#0b2a4a;background:#f1f5fb;color:#0b2a4a;font-weight:600}
        .logo-preview{width:56px;height:56px;object-fit:contain;border-radius:12px;border:1px solid #e3e8ef}
    </style>

    <body class="box-layout container background-green">
        <div class="pcoded-main-container">
            <div class="pcoded-content">

                <div class="page-header">
                    <div class="page-block">
                        <div class="row align-items-center">
                            <div class="col-md-12">
                                <div class="page-header-title">
                                    <h5 class="m-b-10">Layanan Portal</h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-xl-12">
                        <div class="card">
                            <div class="card-body">
                                <div class="row align-items-center m-l-0 mb-3">
                                    <div class="col-sm-6">
                                        <a href="{{ route('portal.index') }}" target="_blank" class="btn btn-outline-primary btn-sm">
                                            <i class="feather icon-external-link"></i> Lihat Portal
                                        </a>
                                    </div>
                                    <div class="col-sm-6 text-end">
                                        <button class="btn btn-success btn-sm btn-round" onclick="addLayanan()"><i class="feather icon-plus"></i> Tambah Layanan</button>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table id="tblLayanan" class="table table-bordered table-striped mb-0">
                                        <thead>
                                            <tr>
                                                <th>No</th>
                                                <th>Logo</th>
                                                <th>Nama</th>
                                                <th>Singkatan</th>
                                                <th>Tujuan</th>
                                                <th>Urutan</th>
                                                <th>Status</th>
                                                <th>Options</th>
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

        <div class="modal fade" id="modalLayanan" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalLayananTitle">Tambah Layanan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="formLayanan" enctype="multipart/form-data">
                            <input type="hidden" id="layananId">
                            <div class="row">
                                <div class="col-md-8 mb-3">
                                    <label class="form-label" for="nama">Nama Layanan <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="nama" name="nama" maxlength="150">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label" for="singkatan">Singkatan</label>
                                    <input type="text" class="form-control" id="singkatan" name="singkatan" maxlength="50">
                                </div>
                                <div class="col-12 mb-3">
                                    <label class="form-label" for="deskripsi">Deskripsi</label>
                                    <textarea class="form-control" id="deskripsi" name="deskripsi" rows="4"></textarea>
                                    <small class="text-muted">Tampil di landing page layanan.</small>
                                </div>

                                <div class="col-12 mb-2">
                                    <label class="form-label d-block">Logo</label>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input logo-type" type="radio" name="logo_type" id="logo_icon" value="icon" checked>
                                        <label class="form-check-label" for="logo_icon">Pilih ikon</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input logo-type" type="radio" name="logo_type" id="logo_upload" value="upload">
                                        <label class="form-check-label" for="logo_upload">Upload logo</label>
                                    </div>
                                </div>

                                <div class="col-12 mb-3 logo-field" data-type="icon">
                                    <input type="hidden" id="icon" name="icon" value="grid">
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <label class="form-label mb-0" for="warna">Warna latar ikon</label>
                                        <input type="color" class="form-control form-control-color" id="warna" name="warna" value="#0b2a4a" style="width:48px;height:34px;padding:2px">
                                    </div>
                                    <div class="icon-picker" id="iconPicker">
                                        @foreach ($icons as $key => [$label, $paths])
                                            <button type="button" class="icon-opt" data-icon="{{ $key }}" title="{{ $label }}">
                                                <span class="i"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $paths !!}</svg></span>
                                                {{ $label }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="col-12 mb-3 logo-field" data-type="upload">
                                    <input type="file" class="form-control" id="logo_file" name="logo_file" accept=".jpg,.jpeg,.png,.webp">
                                    <small class="text-muted">PNG/JPG/WEBP, maks 2 MB. Disarankan persegi dengan latar transparan.</small>
                                    <div class="mt-2" id="logoPreviewWrap" style="display:none">
                                        <img id="logoPreview" class="logo-preview" alt="">
                                    </div>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="with_pages">Dengan Landing Page?</label>
                                    <select class="form-select" id="with_pages" name="with_pages">
                                        <option value="1">Ya, buka landing page dulu</option>
                                        <option value="0">Tidak, langsung ke link</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="link_type">Jenis Link</label>
                                    <select class="form-select" id="link_type" name="link_type">
                                        <option value="internal">Internal (di aplikasi ini)</option>
                                        <option value="external">Eksternal (situs lain)</option>
                                    </select>
                                </div>
                                <div class="col-12 mb-3">
                                    <label class="form-label" for="link">Link <span class="text-danger" id="linkRequired">*</span></label>
                                    <input type="text" class="form-control" id="link" name="link" maxlength="500">
                                    <small class="text-muted" id="linkHelp"></small>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="urutan">Urutan</label>
                                    <input type="number" class="form-control" id="urutan" name="urutan" min="0" value="0">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="status">Status</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="1">Aktif</option>
                                        <option value="0">Nonaktif</option>
                                    </select>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary" id="btnSimpan">Simpan</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </body>
@endsection

@push('js')
<script>
    var urlIndex  = "{{ route('portal.layanan.index') }}";
    var urlStore  = "{{ route('portal.layanan.store') }}";
    var urlShow   = "{{ route('portal.layanan.show', ':id') }}";
    var urlUpdate = "{{ route('portal.layanan.update', ':id') }}";
    var urlDelete = "{{ route('portal.layanan.destroy', ':id') }}";
    var csrf = $('meta[name="csrf-token"]').attr('content');

    var table = $('#tblLayanan').DataTable({
        processing: true,
        serverSide: true,
        ajax: urlIndex,
        autoWidth: false,
        order: [[5, 'asc']],
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'logo', orderable: false, searchable: false },
            { data: 'nama' },
            { data: 'singkatan', defaultContent: '-' },
            { data: 'tujuan', orderable: false, searchable: false },
            { data: 'urutan', searchable: false },
            { data: 'status', searchable: false },
            { data: 'options', orderable: false, searchable: false },
        ]
    });

    function setIcon(key) {
        $('#icon').val(key);
        $('.icon-opt').removeClass('active');
        $('.icon-opt[data-icon="' + key + '"]').addClass('active');
    }
    function paintIcons() {
        $('.icon-opt span.i').css('background', $('#warna').val());
    }
    function toggleLogo() {
        var t = $('.logo-type:checked').val();
        $('.logo-field').each(function () { $(this).toggle($(this).data('type') === t); });
    }
    function updateLinkHelp() {
        var internal = $('#link_type').val() === 'internal';
        $('#link').attr('placeholder', internal ? '/login' : 'https://contoh.kaltimprov.go.id');
        $('#linkHelp').text(internal
            ? 'Path di aplikasi ini, contoh: /login, /depan/lowongan. Dibuka di tab yang sama.'
            : 'URL lengkap diawali http:// atau https://. Dibuka di tab baru.');
        $('#linkRequired').toggle($('#with_pages').val() === '0');
    }

    $('#iconPicker').on('click', '.icon-opt', function () { setIcon($(this).data('icon')); });
    $('#warna').on('input change', paintIcons);
    $('.logo-type').on('change', toggleLogo);
    $('#link_type, #with_pages').on('change', updateLinkHelp);
    $('#logo_file').on('change', function () {
        if (this.files && this.files[0]) {
            $('#logoPreview').attr('src', URL.createObjectURL(this.files[0]));
            $('#logoPreviewWrap').show();
        }
    });

    function resetForm() {
        $('#formLayanan')[0].reset();
        $('#layananId').val('');
        $('#logo_icon').prop('checked', true);
        $('#warna').val('#0b2a4a');
        setIcon('grid');
        $('#logoPreviewWrap').hide();
        $('#logoPreview').attr('src', '');
        paintIcons(); toggleLogo(); updateLinkHelp();
    }

    function addLayanan() {
        resetForm();
        $('#modalLayananTitle').text('Tambah Layanan');
        $('#modalLayanan').modal('show');
    }

    function editLayanan(id) {
        $.get(urlShow.replace(':id', id), function (res) {
            var d = res.data;
            resetForm();
            $('#modalLayananTitle').text('Edit Layanan');
            $('#layananId').val(d.id);
            $('#nama').val(d.nama);
            $('#singkatan').val(d.singkatan);
            $('#deskripsi').val(d.deskripsi);
            $('#logo_' + d.logo_type).prop('checked', true);
            $('#warna').val(d.warna || '#0b2a4a');
            setIcon(d.icon || 'grid');
            if (d.logo_url) {
                $('#logoPreview').attr('src', d.logo_url);
                $('#logoPreviewWrap').show();
            }
            $('#with_pages').val(d.with_pages ? '1' : '0');
            $('#link_type').val(d.link_type);
            $('#link').val(d.link);
            $('#urutan').val(d.urutan);
            $('#status').val(d.status ? '1' : '0');
            paintIcons(); toggleLogo(); updateLinkHelp();
            $('#modalLayanan').modal('show');
        }).fail(function (xhr) { alert('Error: ' + xhr.responseText); });
    }

    $('#formLayanan').on('submit', function (e) {
        e.preventDefault();
        var id = $('#layananId').val();
        var fd = new FormData(this);
        fd.append('_token', csrf);
        if (id) fd.append('_method', 'PUT');

        $('#btnSimpan').prop('disabled', true);
        $.ajax({
            url: id ? urlUpdate.replace(':id', id) : urlStore,
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            success: function (res) {
                if (res.success) {
                    alert(res.message);
                    $('#modalLayanan').modal('hide');
                    table.ajax.reload(null, false);
                } else {
                    var msg = '';
                    $.each(res.errors || {}, function (k, v) { msg += v.join('\n') + '\n'; });
                    alert('Terjadi kesalahan:\n' + (msg || res.message || 'Gagal menyimpan data'));
                }
            },
            error: function (xhr) {
                var msg = xhr.status === 413 ? 'File terlalu besar.' : xhr.responseText;
                alert('Error: ' + msg);
            },
            complete: function () { $('#btnSimpan').prop('disabled', false); }
        });
    });

    function deleteLayanan(id) {
        if (!confirm('Yakin hapus layanan ini?')) return;
        $.ajax({
            url: urlDelete.replace(':id', id),
            type: 'DELETE',
            data: { _token: csrf },
            success: function (res) {
                alert(res.message);
                table.ajax.reload(null, false);
            },
            error: function (xhr) { alert('Error: ' + xhr.responseText); }
        });
    }
</script>
@endpush
