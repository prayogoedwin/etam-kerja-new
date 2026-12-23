<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LOGIN ETAM KERJA</title>
    <link rel="icon" href="{{ asset('assets/etam_be/images/logo/icon_etam.png') }}" type="image/x-icon">
    <link href="{{ asset('assets/etam_fe/css/bootstrap.min.css') }}" rel="stylesheet">
    <style>
        body {
            background-color: #0f3d28;
            background-image: url('{{ asset('assets/etam_fe/images/login-bg.jpg') }}');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }

        .container {
            background-color: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
            max-width: 600px;
            width: 100%;
        }

        .btn-primary {
            background-color: #005c99;
            border-color: #005c99;
        }

        .btn-primary:hover {
            background-color: #00487a;
            border-color: #00487a;
        }

        .captcha-image {
            display: block;
            margin-bottom: 10px;
            width: 100%;
            height: 50px;
            background-color: #ddd;
            text-align: center;
            line-height: 50px;
            font-size: 24px;
            font-weight: bold;
            color: #555;
        }

        /* ---------- Ajakan daftar ---------- */
        .ek-reg {
            margin-top: 28px;
        }

        .ek-reg__divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: .03em;
            text-transform: uppercase;
            color: #3f8f2b;
        }

        .ek-reg__divider::before,
        .ek-reg__divider::after {
            content: "";
            flex: 1;
            height: 1px;
            background: rgba(15, 26, 18, .12);
        }

        .ek-reg__text {
            margin: 0 0 16px;
            font-size: 14px;
            line-height: 1.6;
            text-align: center;
            color: #5b665e;
        }

        .ek-reg__list {
            display: grid;
            gap: 10px;
        }

        .ek-reg__item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 14px;
            border: 1px solid rgba(15, 26, 18, .10);
            border-radius: 12px;
            background: #fff;
            color: #0f1a12;
            text-decoration: none;
            transition: border-color .2s, box-shadow .2s, transform .2s;
        }

        .ek-reg__item:hover,
        .ek-reg__item:focus-visible {
            border-color: #57B33E;
            box-shadow: 0 10px 22px -12px rgba(63, 143, 43, .55);
            transform: translateY(-1px);
            color: #0f1a12;
            outline: none;
        }

        .ek-reg__icon {
            flex: none;
            width: 40px;
            height: 40px;
            display: grid;
            place-items: center;
            border-radius: 10px;
            color: #3f8f2b;
            background: rgba(87, 179, 62, .12);
            transition: background .2s, color .2s;
        }

        .ek-reg__item:hover .ek-reg__icon,
        .ek-reg__item:focus-visible .ek-reg__icon {
            color: #fff;
            background: linear-gradient(135deg, #57B33E, #3f8f2b);
        }

        .ek-reg__body {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .ek-reg__name {
            font-size: 15px;
            font-weight: 600;
            line-height: 1.3;
        }

        .ek-reg__desc {
            font-size: 13px;
            color: #6b756d;
        }

        .ek-reg__arrow {
            flex: none;
            color: #9aa39c;
            transition: transform .2s, color .2s;
        }

        .ek-reg__item:hover .ek-reg__arrow,
        .ek-reg__item:focus-visible .ek-reg__arrow {
            color: #57B33E;
            transform: translateX(3px);
        }

        @media (prefers-reduced-motion: reduce) {
            .ek-reg__item,
            .ek-reg__arrow {
                transition: none;
            }
        }
    </style>
    @unless (config('services.recaptcha.skip'))
        <script src="{{ rtrim(config('services.recaptcha.js_host'), '/') }}/recaptcha/api.js?render={{ config('services.recaptcha.site_key') }}" async defer></script>
    @endunless
</head>

<body>
    <div class="container">
        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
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

        @if (session('error'))
            <div class="alert alert-danger">
                {{ session('error') }}
            </div>
        @endif

        <div class="text-center">
            <a href="{{ url('/') }}">
                <img src="{{ asset('assets/etam_fe/images/logo/LOGO_ETAM_KERJA.png') }}" height="75" alt="ETAM KERJA" width="auto" decoding="async">
            </a>
        </div>
        <h2 class="text-center mb-4">Login</h2>
        <form action="{{ route('login.action') }}" method="POST" id="loginForm">
            @csrf
            <input type="hidden" name="recaptcha_token" id="recaptcha_token">
            <div class="mb-3">
                <label for="username" class="form-label">Username</label>
                <input type="text" class="form-control" id="username" name="username" required autocomplete="username">
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Kata Sandi</label>
                <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password">
                <input type="checkbox" id="show-password"><small>Lihat Kata Sandi</small>
            </div>

            <div class="mb-3">
                <label for="captcha" class="form-label">Captcha</label>
                <div>
                    <img src="{{ captcha_src() }}" id="captchaImage" alt="captcha" class="mb-2" width="160" height="50" decoding="async">
                    <button type="button" class="btn btn-secondary btn-sm" onclick="refreshCaptcha()">Refresh</button>
                </div>
                <input type="text" name="captcha" class="form-control" id="captcha" required
                    placeholder="Enter the text shown" autocomplete="off">
                @if ($errors->has('captcha'))
                    <span class="text-danger">{{ $errors->first('captcha') }}</span>
                @endif
            </div>

            <button type="submit" class="btn btn-primary w-100">Submit</button>
        </form>

        <div class="ek-reg">
            <div class="ek-reg__divider"><span>Belum punya akun?</span></div>
            <p class="ek-reg__text">
                Daftar gratis di <strong>Etam Kerja</strong> untuk mencari lowongan, merekrut tenaga kerja,
                dan mengakses layanan ketenagakerjaan Kalimantan Timur. Pilih peran Anda:
            </p>
            <div class="ek-reg__list">
                <a class="ek-reg__item" href="{{ url('depan/daftar?rl=' . encode_url('pencari-kerja')) }}">
                    <span class="ek-reg__icon">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
                    </span>
                    <span class="ek-reg__body">
                        <span class="ek-reg__name">Pencari Kerja</span>
                        <span class="ek-reg__desc">Temukan lowongan &amp; lamar pekerjaan</span>
                    </span>
                    <svg class="ek-reg__arrow" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg>
                </a>
                <a class="ek-reg__item" href="{{ url('depan/daftar?rl=' . encode_url('penyedia-kerja')) }}">
                    <span class="ek-reg__icon">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13h18"/></svg>
                    </span>
                    <span class="ek-reg__body">
                        <span class="ek-reg__name">Pemberi Kerja</span>
                        <span class="ek-reg__desc">Pasang lowongan &amp; rekrut kandidat</span>
                    </span>
                    <svg class="ek-reg__arrow" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg>
                </a>
                <a class="ek-reg__item" href="{{ url('depan/daftar?rl=' . encode_url('admin-bkk')) }}">
                    <span class="ek-reg__icon">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/></svg>
                    </span>
                    <span class="ek-reg__body">
                        <span class="ek-reg__name">BKK</span>
                        <span class="ek-reg__desc">Bursa Kerja Khusus sekolah / lembaga</span>
                    </span>
                    <svg class="ek-reg__arrow" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg>
                </a>
            </div>
        </div>

        <div class="text-center mt-4">
            <img src="{{ asset('assets/etam_be/images/logo/logo_bsre.png') }}" alt="Logo BSrE" style="width: 160px; max-width: 100%; height: auto;" decoding="async">
        </div>
    </div>

    <script src="{{ asset('assets/etam_fe/js/jquery-3.6.0.min.js') }}"></script>
    <script src="{{ asset('assets/etam_fe/js/bootstrap.bundle.min.js') }}"></script>
    <script>
        function refreshCaptcha() {
            $('#captchaImage').attr('src', '{{ captcha_src() }}' + '?' + Date.now());
        }

        $(document).ready(function() {
            $("#show-password").change(function() {
                $(this).prop("checked") ? $("#password").prop("type", "text") : $("#password").prop("type", "password");
            });
        });

        const RECAPTCHA_SKIP = @json((bool) config('services.recaptcha.skip'));
        const RECAPTCHA_SITE_KEY = @json(config('services.recaptcha.site_key'));

        function waitForGrecaptcha(timeoutMs) {
            return new Promise(function(resolve, reject) {
                if (typeof grecaptcha !== 'undefined') {
                    resolve(grecaptcha);
                    return;
                }

                var started = Date.now();
                var timer = setInterval(function() {
                    if (typeof grecaptcha !== 'undefined') {
                        clearInterval(timer);
                        resolve(grecaptcha);
                        return;
                    }
                    if (Date.now() - started >= timeoutMs) {
                        clearInterval(timer);
                        reject(new Error('timeout'));
                    }
                }, 200);
            });
        }

        $('#loginForm').on('submit', function(e) {
            e.preventDefault();
            var form = this;

            if (RECAPTCHA_SKIP) {
                form.submit();
                return;
            }

            waitForGrecaptcha(8000).then(function(grecaptchaApi) {
                grecaptchaApi.ready(function() {
                    grecaptchaApi.execute(RECAPTCHA_SITE_KEY, {action: 'login'}).then(function(token) {
                        $('#recaptcha_token').val(token);
                        form.submit();
                    }).catch(function() {
                        alert('Gagal memuat reCAPTCHA. Periksa koneksi ke Google lalu coba lagi.');
                    });
                });
            }).catch(function() {
                alert('reCAPTCHA tidak terhubung (google/recaptcha.net). Coba refresh, nonaktifkan pemblokir, atau hubungi admin.');
            });
        });
    </script>

    @if (session('info'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            confirm(@json(session('info')));
        });
    </script>
    @endif

</body>

</html>
