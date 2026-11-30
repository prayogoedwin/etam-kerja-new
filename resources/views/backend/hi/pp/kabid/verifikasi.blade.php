@extends('backend.template.backend')

@section('title', 'Verifikasi Ajuan PP — Kabid')

@section('content')
<body class="box-layout container background-green">
    <div class="pcoded-main-container">
        <div class="pcoded-content">
            <div class="page-header"><div class="page-block"><h5>Verifikasi Kabid</h5></div></div>
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Keputusan Kepala Bidang</h5>
                    <a href="{{ route('hi.pp.kabid.detail', $ajuan->id) }}" class="btn btn-light btn-sm">Kembali ke Detail</a>
                </div>
                <div class="card-body">
                    <div class="alert alert-info"><strong>Nomor:</strong> {{ $ajuan->nomor ?? '-' }} &nbsp;|&nbsp; <strong>Jenis:</strong> {{ $ajuan->jenisAjuan->nama ?? '-' }}</div>
                    @if ($errors->any())
                        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                    @endif
                    <form action="{{ route('hi.pp.kabid.verifikasi.submit', $ajuan->id) }}" method="POST">
                        @csrf
                        <fieldset class="form-group">
                            <legend class="col-form-label"><strong>Keputusan</strong></legend>
                            <div class="form-check"><input class="form-check-input" type="radio" name="type" id="type-acc" value="acc" {{ old('type') === 'acc' ? 'checked' : '' }} required><label class="form-check-label" for="type-acc">Setujui (ACC)</label></div>
                            <div class="form-check"><input class="form-check-input" type="radio" name="type" id="type-revisi" value="revisi" {{ old('type') === 'revisi' ? 'checked' : '' }}><label class="form-check-label" for="type-revisi">Kembalikan ke Kasi</label></div>
                        </fieldset>
                        <div class="form-group">
                            <label for="keterangan">Catatan <span class="text-danger">(wajib jika dikembalikan)</span></label>
                            <textarea name="keterangan" id="keterangan" class="form-control" rows="5" maxlength="10000">{{ old('keterangan') }}</textarea>
                        </div>
                        <div class="d-flex justify-content-end">
                            <a href="{{ route('hi.pp.kabid.detail', $ajuan->id) }}" class="btn btn-light mr-2">Batal</a>
                            <button type="submit" class="btn btn-primary">Simpan Keputusan</button>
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
    $(function () {
        function toggleCatatan() {
            $('#keterangan').prop('required', $('#type-revisi').is(':checked'));
        }
        $('input[name="type"]').on('change', toggleCatatan);
        toggleCatatan();
    });
</script>
@endpush
