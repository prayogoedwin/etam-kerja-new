@extends('portal.layout')

@section('title', $item->nama)
@section('meta_description', \Illuminate\Support\Str::limit((string) $item->deskripsi, 160))

@push('styles')
<style>
  .detail{max-width:720px;margin:0 auto;background:#fff;color:var(--text);border-radius:20px;
    box-shadow:0 18px 50px rgba(0,0,0,.25);padding:clamp(24px,4vw,40px);text-align:center}
  .detail .ic{width:76px;height:76px;border-radius:20px;margin:0 auto 16px}
  .detail .tag{display:inline-block;font-size:12px;font-weight:700;padding:3px 10px;border-radius:999px;background:#fff4cc;color:#8a5a00;margin-bottom:8px}
  .detail h1{margin:0 0 14px;font-size:clamp(22px,3vw,32px);line-height:1.2;color:var(--navy);font-weight:800}
  .detail .desc{color:var(--muted);font-size:15px;line-height:1.65;text-align:left;max-height:45vh;overflow:auto}
  .actions{display:flex;flex-wrap:wrap;gap:10px;justify-content:center;margin-top:24px}
  .btn{display:inline-flex;align-items:center;gap:8px;padding:12px 22px;border-radius:12px;font-weight:700;font-size:14.5px;transition:transform .15s,box-shadow .15s}
  .btn:hover{transform:translateY(-2px)}
  .btn svg{width:16px;height:16px}
  .btn-primary{background:var(--navy);color:#fff;box-shadow:0 8px 20px rgba(11,42,74,.3)}
  .btn-ghost{background:#eef3f9;color:var(--navy)}
  .btn:focus-visible{outline:3px solid var(--gold);outline-offset:3px}
</style>
@endpush

@section('content')
  <div class="detail">
    @if ($item->logoUrl())
      <span class="ic img"><img src="{{ $item->logoUrl() }}" alt=""></span>
    @else
      <span class="ic" style="background:{{ $item->warna }}">{!! $item->iconSvg() !!}</span>
    @endif

    @if ($item->singkatan && $item->singkatan !== $item->nama)
      <span class="tag">{{ $item->singkatan }}</span>
    @endif
    <h1>{{ $item->nama }}</h1>

    @if ($item->deskripsi)
      <div class="desc">{!! nl2br(e($item->deskripsi)) !!}</div>
    @endif

    <div class="actions">
      <a class="btn btn-ghost" href="{{ route('portal.index') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
        Kembali ke Portal
      </a>
      @if ($item->link)
        <a class="btn btn-primary" href="{{ $item->targetUrl() }}"
           @if ($item->link_type === 'external') target="_blank" rel="noopener" @endif>
          Buka Layanan
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
        </a>
      @endif
    </div>
  </div>
@endsection
