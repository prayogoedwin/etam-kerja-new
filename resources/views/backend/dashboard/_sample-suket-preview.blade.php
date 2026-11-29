<div class="col-12 mb-4">
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Sample LHA &amp; Suket (cek template)</h5>
            <small class="text-muted">Draft HTML + PDF sample yang dikirim ke DS (data contoh, bukan ajuan nyata).</small>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-lg-6 mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong>Draft LHA</strong>
                        <a href="{{ route('dashboard.sample-suket.draft', 'lha') }}" target="_blank" class="btn btn-sm btn-outline-primary">Buka tab baru</a>
                    </div>
                    <iframe src="{{ route('dashboard.sample-suket.draft', 'lha') }}" title="Draft LHA" style="width:100%;height:520px;border:1px solid #ddd;border-radius:4px;background:#fff;"></iframe>
                </div>
                <div class="col-lg-6 mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong>Draft Suket</strong>
                        <a href="{{ route('dashboard.sample-suket.draft', 'suket') }}" target="_blank" class="btn btn-sm btn-outline-success">Buka tab baru</a>
                    </div>
                    <iframe src="{{ route('dashboard.sample-suket.draft', 'suket') }}" title="Draft Suket" style="width:100%;height:520px;border:1px solid #ddd;border-radius:4px;background:#fff;"></iframe>
                </div>
                <div class="col-lg-6 mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong>PDF ke DS — LHA</strong>
                        <a href="{{ route('dashboard.sample-suket.ds-pdf', 'lha') }}" target="_blank" class="btn btn-sm btn-dark">Buka PDF</a>
                    </div>
                    <iframe src="{{ route('dashboard.sample-suket.ds-pdf', 'lha') }}" title="Sample PDF LHA DS" style="width:100%;height:520px;border:1px solid #ddd;border-radius:4px;background:#fff;"></iframe>
                </div>
                <div class="col-lg-6 mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong>PDF ke DS — Suket</strong>
                        <a href="{{ route('dashboard.sample-suket.ds-pdf', 'suket') }}" target="_blank" class="btn btn-sm btn-dark">Buka PDF</a>
                    </div>
                    <iframe src="{{ route('dashboard.sample-suket.ds-pdf', 'suket') }}" title="Sample PDF Suket DS" style="width:100%;height:520px;border:1px solid #ddd;border-radius:4px;background:#fff;"></iframe>
                </div>
            </div>
        </div>
    </div>
</div>
