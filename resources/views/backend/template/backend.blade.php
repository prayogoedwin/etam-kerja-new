@include('backend.template.header')

@if (Auth::user()->roles[0]['name'] == 'super-admin')
    @include('backend.template.sidebar')
@endif

@if (Auth::user()->roles[0]['name'] == 'admin-provinsi')
    @include('backend.template.sidebar')
@endif


@if (Auth::user()->roles[0]['name'] == 'admin-kabkota' || Auth::user()->roles[0]['name'] == 'admin-kabkota-officer')
    @include('backend.template.sidebar-kabkota')
@endif

@if (Auth::user()->roles[0]['name'] == 'pencari-kerja')
    @include('backend.template.sidebar-pencari')
@endif

@if (Auth::user()->roles[0]['name'] == 'penyedia-kerja')
    @include('backend.template.sidebar-penyedia')
@endif

@if (Auth::user()->roles[0]['name'] == 'admin-bkk')
    @include('backend.template.sidebar-bkk')
@endif

@if (in_array(Auth::user()->roles[0]['name'], ['admin-blk', 'kepala-balai', 'admin-balai', 'petugas-balai']))
    @include('backend.template.sidebar-blk')
@endif

{{-- admin bidang HI (Seksi Syarat Kerja PP & PKB) --}}
@if (Auth::user()->roles[0]['name'] == 'admin-bidang' && Auth::user()->kode_struktur == '41')
    @include('backend.template.sidebar-hi')
@endif

{{-- kasi bidang HI (Seksi Syarat Kerja PP & PKB) --}}
@if (Auth::user()->roles[0]['name'] == 'kepala-seksi' && Auth::user()->kode_struktur == '41')
    @include('backend.template.sidebar-hi-kasi')
@endif

{{-- admin bidang K3 / Norma Kerja --}}
@if (Auth::user()->roles[0]['name'] == 'admin-bidang' && in_array((string) Auth::user()->kode_struktur, ['21', '22'], true))
    @include('backend.template.sidebar-k3')
@endif

{{-- petugas (pengawas) bidang K3 (Seksi K3) --}}
@if (Auth::user()->roles[0]['name'] == 'petugas-bidang' && Auth::user()->kode_struktur == '21')
    @include('backend.template.sidebar-k3-pengawas')
@endif

{{-- kepala dinas --}}
@if (Auth::user()->roles[0]['name'] == 'eksekutif-provinsi')
    @include('backend.template.sidebar-eksekutif-provinsi')
@endif

{{-- admin / kepala bidang Pembinaan dan Pengawasan --}}
@if (in_array(Auth::user()->roles[0]['name'] ?? '', ['kepala-bidang', 'admin-bidang'], true) && Auth::user()->kode_struktur == '2')
    @include('backend.template.sidebar-kepala-bidang-pp')
@endif

{{-- kepala bidang Hubungan Industrial --}}
@if ((Auth::user()->roles[0]['name'] ?? '') === 'kepala-bidang' && (string) Auth::user()->kode_struktur === '4')
    @include('backend.template.sidebar-kepala-bidang-pp')
@endif

{{-- kasi K3 / Norma Kerja --}}
@if (Auth::user()->roles[0]['name'] == 'kepala-seksi' && in_array((string) Auth::user()->kode_struktur, ['21', '22'], true))
    @include('backend.template.sidebar-k3-kasi')
@endif

<body>
    @yield('content')
    @include('backend.template.footer')
    @include('backend.blk.pelatihan._unduh-tte-js')
    @stack('js')
</body>

</html>
