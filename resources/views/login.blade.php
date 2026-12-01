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
