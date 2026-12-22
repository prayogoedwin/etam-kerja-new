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
                                    <h5 class="m-b-10">Setting Portal</h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-xl-12">
                        <div class="card">
                            <div class="card-body">
                                <div class="d-flex justify-content-end mb-3">
                                    <a href="{{ route('portal.index') }}" target="_blank" class="btn btn-outline-primary btn-sm">
                                        <i class="feather icon-external-link"></i> Lihat Portal
                                    </a>
                                </div>

                                @if (session('success'))
                                    <div class="alert alert-success">{{ session('success') }}</div>
                                @endif
                                @if ($errors->any())
                                    <div class="alert alert-danger">
                                        <ul class="mb-0">
                                            @foreach ($errors->all() as $err)
                                                <li>{{ $err }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                <form action="{{ route('portal.setting.update') }}" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    @method('PUT')

                                    <h6 class="mb-3">Judul & Deskripsi</h6>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label" for="judul">Judul <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="judul" name="judul" maxlength="150" required
                                                   value="{{ old('judul', $setting->judul) }}">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label" for="judul_sorot">Judul Sorot (warna emas, opsional)</label>
                                            <input type="text" class="form-control" id="judul_sorot" name="judul_sorot" maxlength="150"
                                                   value="{{ old('judul_sorot', $setting->judul_sorot) }}">
                                            <small class="text-muted">Tampil setelah judul, contoh: Portal Layanan <b style="color:#c99700">Disnakertrans Kaltim</b></small>
                                        </div>
                                        <div class="col-12 mb-4">
                                            <label class="form-label" for="deskripsi">Deskripsi</label>
                                            <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3" maxlength="1000">{{ old('deskripsi', $setting->deskripsi) }}</textarea>
                                        </div>
                                    </div>

                                    <h6 class="mb-3">Background</h6>
                                    @php $bgType = old('bg_type', $setting->bg_type); @endphp
                                    <div class="mb-3">
                                        @foreach (['youtube' => 'YouTube', 'link' => 'Link lainnya', 'upload' => 'Upload file'] as $val => $lbl)
                                            <div class="form-check form-check-inline">
                                                <input class="form-check-input bg-type" type="radio" name="bg_type" id="bg_{{ $val }}"
                                                       value="{{ $val }}" @checked($bgType === $val)>
                                                <label class="form-check-label" for="bg_{{ $val }}">{{ $lbl }}</label>
                                            </div>
                                        @endforeach
                                    </div>

                                    <div class="bg-field mb-3" data-type="youtube">
                                        <label class="form-label" for="bg_youtube">Link atau ID Video YouTube</label>
                                        <input type="text" class="form-control" id="bg_youtube" name="bg_youtube"
                                               placeholder="https://www.youtube.com/watch?v=xxxxxxxxxxx"
                                               value="{{ old('bg_youtube', $setting->bg_youtube ? 'https://www.youtube.com/watch?v='.$setting->bg_youtube : '') }}">
                                        <small class="text-muted">Video diputar otomatis tanpa suara dan berulang.</small>
                                    </div>

                                    <div class="bg-field mb-3" data-type="link">
                                        <label class="form-label" for="bg_link">Link Gambar / Video</label>
                                        <input type="url" class="form-control" id="bg_link" name="bg_link"
                                               placeholder="https://contoh.go.id/background.jpg"
                                               value="{{ old('bg_link', $setting->bg_link) }}">
                                        <small class="text-muted">Link langsung ke file gambar (jpg/png/webp) atau video (.mp4/.webm).</small>
                                    </div>

                                    <div class="bg-field mb-3" data-type="upload">
                                        <label class="form-label" for="bg_file">Upload Gambar / Video</label>
                                        <input type="file" class="form-control" id="bg_file" name="bg_file"
                                               accept=".jpg,.jpeg,.png,.webp,.gif,.mp4,.webm">
                                        <small class="text-muted">Gambar (jpg, png, webp, gif) atau video (mp4, webm). Maks 20 MB.</small>
                                        @if ($setting->bg_file)
                                            <div class="mt-2">
                                                <small class="d-block mb-1">File saat ini:</small>
                                                @if (preg_match('/\.(mp4|webm)$/i', $setting->bg_file))
                                                    <video src="{{ asset('storage/'.$setting->bg_file) }}" muted controls style="max-width:320px;border-radius:8px"></video>
                                                @else
                                                    <img src="{{ asset('storage/'.$setting->bg_file) }}" alt="" style="max-width:320px;border-radius:8px">
                                                @endif
                                            </div>
                                        @endif
                                    </div>

                                    <button type="submit" class="btn btn-primary"><i class="feather icon-save"></i> Simpan</button>
                                </form>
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
    $(function () {
        function toggleBg() {
            var t = $('.bg-type:checked').val();
            $('.bg-field').each(function () { $(this).toggle($(this).data('type') === t); });
        }
        $('.bg-type').on('change', toggleBg);
        toggleBg();
    });
</script>
@endpush
