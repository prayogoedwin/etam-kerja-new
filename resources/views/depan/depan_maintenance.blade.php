@include('components.header')

<div class="faq-area bg-gray default-padding">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center p-5">
                        <h2 class="title mb-3">Sedang dalam pemeliharaan</h2>
                        <p class="mb-4 text-muted">
                            Halaman beranda Etam Kerja sementara tidak dapat diakses.
                            Silakan coba lagi nanti. Login dan layanan internal tetap tersedia.
                        </p>
                        <a href="{{ route('login') }}" class="btn btn-theme">Ke halaman Login</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@include('components.footer')
