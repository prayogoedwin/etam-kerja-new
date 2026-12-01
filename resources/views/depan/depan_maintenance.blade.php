<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Pemeliharaan — ETAM KERJA</title>
    <link rel="shortcut icon" href="{{ asset('assets/etam_fe/images/logo/icon_etam.png') }}" type="image/x-icon">
    <style>
        :root {
            --hijau: #1b7a4b;
            --hijau-tua: #0f5132;
            --abu: #5b6b63;
            --bg1: #eef6f1;
            --bg2: #d9ebe0;
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            min-height: 100%;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            color: #1a2b22;
            background:
                radial-gradient(circle at top right, rgba(27, 122, 75, 0.16), transparent 42%),
                linear-gradient(160deg, var(--bg1), var(--bg2));
        }
        .page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 20px;
        }
        .card {
            width: min(560px, 100%);
            text-align: center;
            background: rgba(255, 255, 255, 0.92);
            border: 1px solid rgba(27, 122, 75, 0.12);
            border-radius: 18px;
            padding: 40px 28px;
            box-shadow: 0 18px 40px rgba(15, 81, 50, 0.08);
        }
        .logo {
            width: min(220px, 70vw);
            height: auto;
            margin: 0 auto 22px;
            display: block;
        }
        h1 {
            margin: 0 0 12px;
            font-size: clamp(1.5rem, 3vw, 2rem);
            line-height: 1.25;
            color: var(--hijau-tua);
        }
        p {
            margin: 0;
            font-size: 1.05rem;
            line-height: 1.65;
            color: var(--abu);
        }
        .note {
            margin-top: 18px;
            font-size: 0.95rem;
            color: var(--hijau);
            font-weight: 600;
        }
    </style>
</head>
<body>
    <main class="page">
        <section class="card">
            <img class="logo" src="{{ asset('assets/etam_fe/images/logo/LOGO_ETAM_KERJA.png') }}" alt="ETAM KERJA">
            <h1>Sedang dalam pemeliharaan</h1>
            <p>
                Halaman beranda Etam Kerja sementara tidak dapat diakses.
                Silakan coba lagi nanti.
            </p>
            <p class="note">Terima kasih atas pengertiannya.</p>
        </section>
    </main>
</body>
</html>
