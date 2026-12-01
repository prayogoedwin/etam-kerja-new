<!DOCTYPE html>
<html lang="id">

<head>
    <title>Wawancara Petugas — {{ $pelatihan->nama_pelatihan ?? 'ETAM KERJA' }}</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('assets/etam_be/images/logo/icon_etam.png') }}" type="image/x-icon">
    <link rel="stylesheet" href="{{ asset('assets/etam_be/css/style.css') }}">
</head>

<body class="background-green">
    <div class="container py-4" style="max-width: 920px;">
        @yield('content')
    </div>
    <script src="{{ asset('assets/etam_be/js/vendor-all.min.js') }}"></script>
    @stack('js')
</body>

</html>
