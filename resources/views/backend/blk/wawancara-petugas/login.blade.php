@extends('backend.blk.wawancara-petugas.layout')

@section('content')
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h4 class="mb-1">Login Petugas Wawancara</h4>
            <p class="text-muted mb-4">{{ $pelatihan->nama_pelatihan }}</p>

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('blk.wawancara.petugas.login.store', ['id' => encode_url($pelatihan->id)]) }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" value="{{ old('username') }}" required
                        autofocus autocomplete="username">
                </div>
                <div class="mb-3">
                    <label class="form-label">Kode akses (6 digit)</label>
                    <input type="text" name="kode_akses" class="form-control" value="{{ old('kode_akses') }}"
                        maxlength="6" inputmode="numeric" pattern="[0-9]{6}" required autocomplete="one-time-code">
                </div>
                <button type="submit" class="btn btn-primary">Masuk</button>
            </form>
        </div>
    </div>
@endsection
