@extends('backend.blk.wawancara-petugas.layout')

@section('content')
    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <h4 class="mb-1">{{ $pelatihan->nama_pelatihan }}</h4>
            <p class="text-muted mb-0">Petugas: {{ $petugas->nama }} ({{ $petugas->username }})</p>
        </div>
        <form method="POST" action="{{ route('blk.wawancara.petugas.logout', ['id' => encode_url($pelatihan->id)]) }}">
            @csrf
            <button type="submit" class="btn btn-outline-secondary btn-sm">Keluar</button>
        </form>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-body">
            <h5 class="mb-3">Input nilai wawancara</h5>

            <div class="mb-3">
                <label class="form-label">Pilih peserta (Proses Seleksi / Diterima)</label>
                <select class="form-control" id="peserta_id_select">
                    <option value="">-- Pilih peserta --</option>
                    @foreach ($eligible as $item)
                        <option value="{{ $item->id }}" @selected(($peserta->id ?? null) == $item->id)>
                            {{ $item->name }}
                            ({{ \App\Models\BLK\EtamBlkPelatihanPeserta::statusLabels()[$item->status_pendaftaran] ?? '-' }})
                        </option>
                    @endforeach
                </select>
                @if ($eligible->isEmpty())
                    <small class="text-muted">Tidak ada peserta yang masih bisa dinilai.</small>
                @endif
            </div>

            @if ($peserta)
                @php
                    $answerService = app(\App\Services\Blk\BlkFormAnswerService::class);
                @endphp
                <form method="POST"
                    action="{{ route('blk.wawancara.petugas.store', ['id' => encode_url($pelatihan->id)]) }}">
                    @csrf
                    <input type="hidden" name="peserta_id" value="{{ $peserta->id }}">

                    <p class="fw-bold mb-3">Peserta: {{ $peserta->name }}</p>

                    @foreach ($rows as $row)
                        @php
                            $pilihan = $answerService->pilihanFromSnapshot($row);
                            $checkboxValues = $answerService->decodedCheckbox($row);
                            $oldAnswer = old('jawaban.' . $row->id, $row->jawaban);
                        @endphp
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                {{ $row->pertanyaan }}
                                @if ((int) $row->wajib === 1)
                                    <span class="text-danger">*</span>
                                @endif
                            </label>

                            @if ((int) $row->jenis_pertanyaan === 1)
                                <input type="text" class="form-control" name="jawaban[{{ $row->id }}]"
                                    value="{{ is_array($oldAnswer) ? implode(', ', $oldAnswer) : $oldAnswer }}">
                            @elseif ((int) $row->jenis_pertanyaan === 2)
                                <textarea class="form-control" rows="3" name="jawaban[{{ $row->id }}]">{{ is_array($oldAnswer) ? implode("\n", $oldAnswer) : $oldAnswer }}</textarea>
                            @elseif ((int) $row->jenis_pertanyaan === 3)
                                @foreach ($pilihan as $opsi)
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio"
                                            name="jawaban[{{ $row->id }}]" value="{{ $opsi }}"
                                            @checked((string) $oldAnswer === (string) $opsi)>
                                        <label class="form-check-label">{{ $opsi }}</label>
                                    </div>
                                @endforeach
                            @else
                                @php
                                    $selected = is_array(old('jawaban.' . $row->id))
                                        ? old('jawaban.' . $row->id)
                                        : $checkboxValues;
                                @endphp
                                @foreach ($pilihan as $opsi)
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox"
                                            name="jawaban[{{ $row->id }}][]" value="{{ $opsi }}"
                                            @checked(in_array($opsi, (array) $selected, true))>
                                        <label class="form-check-label">{{ $opsi }}</label>
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    @endforeach

                    <div class="mb-3">
                        <label class="form-label fw-bold">Hasil wawancara <span class="text-danger">*</span></label>
                        @php
                            $hasilSelected = old('hasil_wawancara', '');
                        @endphp
                        @foreach ($hasilOptions as $value => $label)
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="hasil_wawancara"
                                    id="hasil_{{ $value }}" value="{{ $value }}"
                                    @checked((string) $hasilSelected === (string) $value) required>
                                <label class="form-check-label" for="hasil_{{ $value }}">{{ $label }}</label>
                            </div>
                        @endforeach
                    </div>

                    <button type="submit" class="btn btn-primary">Simpan</button>
                </form>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h5 class="mb-3">Hasil wawancara tersimpan</h5>
            <div class="table-responsive">
                <table class="table table-bordered table-sm mb-0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama</th>
                            <th>Status</th>
                            <th>Hasil</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($selesai as $item)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $item->name }}</td>
                                <td>{{ \App\Models\BLK\EtamBlkPelatihanPeserta::statusLabels()[$item->status_pendaftaran] ?? '-' }}
                                </td>
                                <td>{!! \App\Models\BLK\EtamBlkPelatihanPeserta::hasilWawancaraBadge($item->hasil_wawancara) !!}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted">Belum ada nilai wawancara.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="text-muted small mt-2 mb-0">Data yang sudah tersimpan tidak dapat diubah atau dihapus dari halaman
                ini.</p>
        </div>
    </div>
@endsection

@push('js')
    <script>
        document.getElementById('peserta_id_select')?.addEventListener('change', function() {
            var id = this.value;
            var base = @json(route('blk.wawancara.petugas.form', ['id' => encode_url($pelatihan->id)]));
            window.location.href = id ? (base + '?peserta_id=' + encodeURIComponent(id)) : base;
        });
    </script>
@endpush
