<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#0b2a4a">
<title>@yield('title', 'Portal Layanan') — Disnakertrans Provinsi Kalimantan Timur</title>
<meta name="description" content="@yield('meta_description', 'Portal aplikasi layanan Dinas Tenaga Kerja dan Transmigrasi Provinsi Kalimantan Timur')">
<link rel="icon" type="image/png" href="{{ asset('assets/etam_fe/images/logo/icon_etam.png') }}">
<link rel="apple-touch-icon" href="{{ asset('assets/etam_fe/images/logo/icon_etam.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  :root{
    --navy:#0b2a4a; --navy-2:#123c66; --teal:#0e7c86; --gold:#f2b705;
    --text:#14213d; --muted:#5b6b82;
  }
  *{box-sizing:border-box}
  html,body{height:100%}
  /* Gradien di <html> (bukan <body>) supaya tetap di BAWAH lapisan video z-index negatif */
  html{-webkit-text-size-adjust:100%;background-color:#0b2a4a;
    background-image:
      radial-gradient(900px 500px at 90% -10%, rgba(242,183,5,.20), transparent 60%),
      radial-gradient(800px 500px at -10% 110%, rgba(14,124,134,.55), transparent 60%),
      linear-gradient(135deg,var(--navy) 0%,var(--navy-2) 55%,#0d5266 100%);
    background-attachment:fixed}
  body{margin:0;font-family:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#fff;line-height:1.45;
    min-height:100vh;min-height:100dvh;display:flex;flex-direction:column;background:transparent}

  /* ---------- Background (YouTube / video / gambar) ---------- */
  .bg-video{position:fixed;inset:0;z-index:-2;overflow:hidden;pointer-events:none;background:var(--navy)}
  .bg-video iframe{position:absolute;top:50%;left:50%;border:0;
    width:100vw;height:56.25vw;min-height:100vh;min-width:177.78vh;transform:translate(-50%,-50%) scale(1.15);
    opacity:0;transition:opacity 1.2s}
  .bg-video.ready iframe{opacity:1}
  .bg-video video,.bg-video img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
  .bg-overlay{position:fixed;inset:0;z-index:-1;pointer-events:none;
    background:linear-gradient(135deg,rgba(11,42,74,.86) 0%,rgba(18,60,102,.72) 55%,rgba(13,82,102,.80) 100%)}
  @media (prefers-reduced-motion:reduce){ .bg-video.is-motion{display:none} }
  body::before{content:"";position:fixed;inset:0;pointer-events:none;opacity:.07;
    background-image:radial-gradient(#fff 1px,transparent 1px);background-size:22px 22px}
  a{color:inherit;text-decoration:none}
  .wrap{width:100%;max-width:1180px;margin:0 auto;padding:0 24px;position:relative;z-index:1}

  /* Header */
  header{flex:none}
  header .wrap{display:flex;align-items:center;justify-content:space-between;gap:16px;padding-top:18px;padding-bottom:18px}
  .brand{display:flex;align-items:center;gap:12px;min-width:0}
  .logo{width:48px;height:48px;flex:none;object-fit:contain;background:#fff;border-radius:50%;padding:3px}
  .logo-fallback{width:48px;height:48px;flex:none;border-radius:50%;background:#fff;color:var(--navy);display:none;align-items:center;justify-content:center;font-weight:800;font-size:11px}
  .brand small{display:block;font-size:11px;letter-spacing:.08em;color:#a9bdd4;text-transform:uppercase;font-weight:600}
  .brand strong{display:block;font-size:16px;line-height:1.25}
  .clock{text-align:right;font-size:12.5px;color:#c9d6e6;white-space:nowrap}
  .clock b{display:block;font-size:18px;color:#fff;font-variant-numeric:tabular-nums}

  main{flex:1;display:flex;align-items:center;min-height:0}
  main .wrap{padding-top:8px;padding-bottom:8px}

  /* Ikon layanan */
  .ic{width:clamp(44px,6.5vh,56px);height:clamp(44px,6.5vh,56px);border-radius:14px;display:flex;align-items:center;justify-content:center;color:#fff;flex:none}
  .ic svg{width:50%;height:50%}
  .ic.img{background:transparent!important}
  .ic.img img{width:100%;height:100%;object-fit:contain}

  /* Footer tipis */
  footer{flex:none;font-size:12px;color:#a9bdd4}
  footer .wrap{display:flex;justify-content:center;gap:10px 24px;flex-wrap:wrap;padding-top:14px;padding-bottom:16px;border-top:1px solid rgba(255,255,255,.1)}

  /* Area aman notch / home indicator iPhone */
  header .wrap{padding-top:max(18px, env(safe-area-inset-top))}
  footer .wrap{padding-bottom:max(16px, env(safe-area-inset-bottom))}

  @media (max-width:760px){
    .clock{display:none}
    .wrap{padding-left:max(16px, env(safe-area-inset-left));padding-right:max(16px, env(safe-area-inset-right))}
    header .wrap{padding-top:max(14px, env(safe-area-inset-top));padding-bottom:10px}
    .brand{gap:10px}
    .logo,.logo-fallback{width:40px;height:40px}
    .brand small{font-size:9.5px;letter-spacing:.06em}
    .brand strong{font-size:13.5px}
    main{align-items:flex-start}
    footer{font-size:11px}
  }
</style>
@stack('styles')
</head>
<body>
@php
  $bgUrl = $setting->backgroundUrl();
  $isYoutube = $setting->bg_type === 'youtube' && $setting->bg_youtube;
@endphp

@if ($isYoutube)
  <div class="bg-video is-motion" id="bgVideo" data-yt="{{ $setting->bg_youtube }}" aria-hidden="true"></div>
@elseif ($bgUrl && $setting->backgroundIsVideo())
  <div class="bg-video is-motion" aria-hidden="true">
    <video src="{{ $bgUrl }}" autoplay muted loop playsinline preload="auto"></video>
  </div>
@elseif ($bgUrl)
  <div class="bg-video" aria-hidden="true"><img src="{{ $bgUrl }}" alt=""></div>
@endif
<div class="bg-overlay" aria-hidden="true"></div>

<header>
  <div class="wrap">
    <a class="brand" href="{{ route('portal.index') }}">
      <img class="logo" src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSyphUFIRzhoMbh_mNSd_HwXhUEaZ3zGVmOEWgQUrf9x08BYiiBR4ldTzqe2rj70CoJTGsTt-gajMleJ8jfWmlcSVKbVhM3V1MISJKdWv1TBBPICg&s=10&ec=122332369"
           alt="Logo Provinsi Kalimantan Timur" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
      <span class="logo-fallback">KALTIM</span>
      <div>
        <small>Pemerintah Provinsi Kalimantan Timur</small>
        <strong>Dinas Tenaga Kerja dan Transmigrasi</strong>
      </div>
    </a>
    <div class="clock"><b id="time">--:--</b><span id="date"></span></div>
  </div>
</header>

<main>
  <div class="wrap">
    @yield('content')
  </div>
</main>

<footer>
  <div class="wrap">
    <span>© {{ date('Y') }}&nbsp;Disnakertrans Provinsi Kalimantan Timur</span>
  </div>
</footer>

<script>
(function(){
  const t = document.getElementById('time'), d = document.getElementById('date');
  function tick(){
    const n = new Date();
    t.textContent = n.toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit'}).replace('.',':');
    d.textContent = n.toLocaleDateString('id-ID',{weekday:'long',day:'numeric',month:'long',year:'numeric'});
  }
  tick(); setInterval(tick, 30000);
})();

/* ---------- Background video YouTube ---------- */
(function(){
  const box = document.getElementById('bgVideo');
  if (!box) return;
  const id = box.dataset.yt;
  if (!id || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const p = new URLSearchParams({ autoplay:1, mute:1, loop:1, playlist:id, controls:0, rel:0,
    playsinline:1, modestbranding:1, iv_load_policy:3, disablekb:1, fs:0, enablejsapi:1 });
  const f = document.createElement('iframe');
  f.src = `https://www.youtube-nocookie.com/embed/${id}?${p}`;
  f.title = 'Background video'; f.tabIndex = -1;
  f.allow = 'autoplay; encrypted-media; picture-in-picture';
  f.referrerPolicy = 'strict-origin-when-cross-origin';
  f.onload = () => setTimeout(() => box.classList.add('ready'), 800);
  box.appendChild(f);
})();
</script>
@stack('scripts')
</body>
</html>
