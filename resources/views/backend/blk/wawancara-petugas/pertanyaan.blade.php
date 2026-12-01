@extends('backend.blk.wawancara-petugas.layout')

@section('content')
    <div class="card shadow-sm mb-3">
        <div class="card-body p-4">
            <h4 class="mb-1">Daftar Pertanyaan Wawancara</h4>
            <p class="text-muted mb-1">{{ $pelatihan->nama_pelatihan }}</p>
            <p class="mb-0"><strong>{{ $form->nama }}</strong></p>
            @if ($form->deskripsi)
                <p class="text-muted mt-2 mb-0">{{ $form->deskripsi }}</p>
            @endif
        </div>
    </div>

    @forelse ($form->pertanyaan as $row)
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between gap-2">
                    <label class="form-label fw-bold mb-2">
                        {{ $loop->iteration }}. {{ $row->pertanyaan }}
                        @if ((int) $row->wajib === 1)
                            <span class="text-danger">*</span>
                        @endif
                    </label>
                    <span class="badge bg-secondary align-self-start">
                        {{ \App\Models\BLK\EtamBlkFormPertanyaan::jenisPertanyaanLabels()[(int) $row->jenis_pertanyaan] ?? '-' }}
                    </span>
                </div>

                @php
                    $pilihan = $row->daftarPilihan();
                @endphp

                @if ((int) $row->jenis_pertanyaan === \App\Models\BLK\EtamBlkFormPertanyaan::JENIS_TEKS)
                    <div class="border rounded p-3 bg-light text-muted">Jawaban singkat</div>
                @elseif ((int) $row->jenis_pertanyaan === \App\Models\BLK\EtamBlkFormPertanyaan::JENIS_PARAGRAF)
                    <div class="border rounded p-3 bg-light text-muted" style="min-height: 80px">Paragraf</div>
                @elseif ((int) $row->jenis_pertanyaan === \App\Models\BLK\EtamBlkFormPertanyaan::JENIS_PILIHAN)
                    @forelse ($pilihan as $opsi)
                        <div class="form-check">
                            <input class="form-check-input" type="radio" disabled>
                            <label class="form-check-label">{{ $opsi }}</label>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Tidak ada pilihan.</p>
                    @endforelse
                @else
                    @forelse ($pilihan as $opsi)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" disabled>
                            <label class="form-check-label">{{ $opsi }}</label>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Tidak ada pilihan.</p>
                    @endforelse
                @endif
            </div>
        </div>
    @empty
        <div class="alert alert-warning">Belum ada pertanyaan pada template wawancara ini.</div>
    @endforelse

    <div class="card mb-3">
        <div class="card-body">
            <label class="form-label fw-bold">Hasil wawancara</label>
            @foreach ($hasilOptions as $label)
                <div class="form-check">
                    <input class="form-check-input" type="radio" disabled>
                    <label class="form-check-label">{{ $label }}</label>
                </div>
            @endforeach
        </div>
    </div>

    <a href="{{ route('blk.wawancara.petugas.login', ['id' => encode_url($pelatihan->id)]) }}"
        class="btn btn-primary">Ke halaman penilaian</a>
@endsection
