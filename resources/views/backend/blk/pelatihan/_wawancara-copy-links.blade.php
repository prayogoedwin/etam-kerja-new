@php
    $encodedId = encode_url($pelatihan->id);
    $urlPertanyaan = route('blk.wawancara.petugas.pertanyaan', ['id' => $encodedId]);
    $urlPenilaian = route('blk.wawancara.petugas.login', ['id' => $encodedId]);
@endphp

@if ($pelatihan->wawancara_form_id)
    <div class="alert alert-info py-3 mb-3">
        <div class="fw-bold mb-2">Link wawancara (bisa disalin)</div>

        <div class="mb-3">
            <div class="small mb-1">Lihat daftar pertanyaan wawancara</div>
            <div class="input-group input-group-sm">
                <input type="text" class="form-control" id="url-wawancara-pertanyaan" value="{{ $urlPertanyaan }}"
                    readonly>
                <button type="button" class="btn btn-outline-secondary btn-copy-url"
                    data-target="#url-wawancara-pertanyaan">Salin</button>
                <a href="{{ $urlPertanyaan }}" target="_blank" class="btn btn-outline-primary">Buka</a>
            </div>
        </div>

        <div class="mb-0">
            <div class="small mb-1">Penilaian wawancara (login petugas eksternal)</div>
            <div class="input-group input-group-sm">
                <input type="text" class="form-control" id="url-wawancara-penilaian" value="{{ $urlPenilaian }}"
                    readonly>
                <button type="button" class="btn btn-outline-secondary btn-copy-url"
                    data-target="#url-wawancara-penilaian">Salin</button>
                <a href="{{ $urlPenilaian }}" target="_blank" class="btn btn-outline-primary">Buka</a>
            </div>
        </div>
    </div>
@else
    <div class="alert alert-warning py-2 mb-3">
        Pilih template wawancara dulu agar link daftar pertanyaan dan penilaian tersedia.
    </div>
@endif
