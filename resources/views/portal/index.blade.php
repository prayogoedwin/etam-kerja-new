@extends('portal.layout')

@section('title', trim($setting->judul.' '.$setting->judul_sorot))
@section('meta_description', $setting->deskripsi)

@push('styles')
<style>
  .intro{text-align:center;margin-bottom:clamp(16px,3.5vh,32px)}
  .intro h1{margin:0 0 6px;font-size:clamp(22px,3.4vw,38px);line-height:1.15;font-weight:800}
  .intro h1 em{font-style:normal;color:var(--gold)}
  .intro p{margin:0 auto;max-width:600px;color:#cfdced;font-size:clamp(13px,1.4vw,15px)}
  .search{margin:clamp(12px,2.5vh,20px) auto 0;max-width:460px;position:relative}
  .search input{width:100%;padding:12px 16px 12px 44px;border-radius:12px;border:1px solid rgba(255,255,255,.2);
    background:rgba(255,255,255,.12);color:#fff;font:inherit;font-size:14.5px;backdrop-filter:blur(6px)}
  .search input::placeholder{color:#b8c8dc}
  .search input:focus{outline:2px solid var(--gold);background:rgba(255,255,255,.18)}
  .search svg{position:absolute;left:15px;top:50%;transform:translateY(-50%);width:18px;height:18px;color:#c9d6e6;z-index:1;pointer-events:none}

  .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:clamp(10px,1.6vh,16px);justify-content:center}
  .app{display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;gap:10px;
    padding:clamp(14px,2.4vh,22px) 12px;border-radius:16px;background:#fff;color:var(--text);
    box-shadow:0 10px 30px rgba(0,0,0,.18);transition:transform .18s,box-shadow .18s;position:relative}
  .app{-webkit-tap-highlight-color:transparent}
  @media (hover:hover){ .app:hover{transform:translateY(-4px);box-shadow:0 16px 36px rgba(0,0,0,.28)} }
  .app:active{transform:scale(.97)}
  .app:focus-visible{outline:3px solid var(--gold);outline-offset:3px}
  .app[hidden]{display:none}
  .app span.n{font-weight:700;font-size:14px;line-height:1.25;color:var(--navy);
    display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
  .app span.s{font-size:11.5px;color:var(--muted);font-weight:600;margin-top:-6px}
  .app span.short{display:none}
  .empty{display:none;text-align:center;color:#c9d6e6;padding:20px 0}

  @media (max-height:720px) and (min-width:761px){
    .intro p{display:none}
    .app{gap:8px}
  }
  /* Mobile: 3 kolom rapi, ikon sejajar di atas, boleh scroll */
  @media (max-width:760px){
    main .wrap{padding-top:4px;padding-bottom:20px}
    .intro{margin-bottom:18px}
    .intro h1{font-size:clamp(20px,6vw,26px);margin-bottom:8px}
    .intro p{font-size:13px;line-height:1.5}
    .search{margin-top:14px}
    .search input{font-size:16px;padding:11px 14px 11px 42px} /* 16px: cegah auto-zoom iOS */
    .grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
    .app{justify-content:center;gap:10px;padding:16px 6px;border-radius:14px;min-height:112px;
      box-shadow:0 6px 18px rgba(0,0,0,.18)}
    .app .ic{width:46px;height:46px;border-radius:13px}
    /* Mobile: tampilkan singkatan saja (fallback nama) */
    .app span.n,.app span.s{display:none}
    .app span.short{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;
      font-weight:700;font-size:12.5px;line-height:1.3;color:var(--navy);word-break:break-word}
  }
  @media (max-width:340px){ .grid{grid-template-columns:repeat(2,minmax(0,1fr))} }
</style>
@endpush

@section('content')
  <div class="intro">
    <h1>{{ $setting->judul }} @if ($setting->judul_sorot)<em>{{ $setting->judul_sorot }}</em>@endif</h1>
    @if ($setting->deskripsi)
      <p>{{ $setting->deskripsi }}</p>
    @endif
    <div class="search">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
      <input type="search" id="q" placeholder="Cari layanan…" aria-label="Cari layanan">
    </div>
  </div>

  <div class="grid" id="grid">
    @foreach ($layanan as $l)
      <a class="app" href="{{ $l->portalUrl() }}"
         data-q="{{ \Illuminate\Support\Str::lower($l->nama.' '.$l->singkatan) }}"
         @if ($l->opensNewTab()) target="_blank" rel="noopener" @endif>
        @if ($l->logoUrl())
          <span class="ic img"><img src="{{ $l->logoUrl() }}" alt=""></span>
        @else
          <span class="ic" style="background:{{ $l->warna }}">{!! $l->iconSvg() !!}</span>
        @endif
        <span class="n">{{ $l->nama }}</span>
        <span class="short">{{ $l->singkatan ?: $l->nama }}</span>
        {{-- baris singkatan selalu ada supaya ikon & judul sejajar antar kartu --}}
        <span class="s" @if (! $l->singkatan || $l->singkatan === $l->nama) aria-hidden="true" @endif>{{ ($l->singkatan && $l->singkatan !== $l->nama) ? $l->singkatan : "\u{00A0}" }}</span>
      </a>
    @endforeach
  </div>
  <div class="empty" id="empty">{{ $layanan->isEmpty() ? 'Belum ada layanan.' : 'Layanan tidak ditemukan.' }}</div>
@endsection

@push('scripts')
<script>
(function(){
  const grid = document.getElementById('grid'), q = document.getElementById('q'), empty = document.getElementById('empty');
  const apps = Array.from(grid.querySelectorAll('.app'));

  /* Jumlah kolom ideal di desktop: dibagi rata ke 2–3 baris supaya tetap 1 layar */
  function cols(n){
    if (n <= 5) return n;
    if (n <= 12) return Math.ceil(n / 2);
    return Math.ceil(n / 3);
  }

  function render(){
    const term = q.value.trim().toLowerCase();
    let n = 0;
    apps.forEach(a => { const show = !term || a.dataset.q.includes(term); a.hidden = !show; if (show) n++; });
    grid.style.gridTemplateColumns = window.innerWidth > 760 && n
      ? `repeat(${cols(n)}, minmax(0, ${n <= 5 ? '200px' : '1fr'}))` : '';
    empty.style.display = n ? 'none' : 'block';
  }

  q.addEventListener('input', render);
  window.addEventListener('resize', render);
  render();
})();
</script>
@endpush
