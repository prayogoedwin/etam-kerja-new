@extends('backend.template.backend')

@section('content')

    <body class="box-layout container background-green">
        <div class="pcoded-main-container">
            <div class="pcoded-content">
                <div class="page-header">
                    <div class="page-block">
                        <div class="row align-items-center">
                            <div class="col-md-12">
                                <div class="page-header-title">
                                    <h5 class="m-b-10">Detail Pengajuan Suket Layak K3</h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                @include('backend.pengawasan.pjk3.suket._timeline-style')
                @include('backend.pengawasan.pjk3.suket._info', ['timelineAdmin' => true])

                @if ((int) $suket->status >= \App\Models\Pengawasan\Pjk3\EtamPjk3Suket::STATUS_DRAFT)
                    <div class="mb-3 d-flex flex-wrap gap-2">
                        <a href="{{ route('pengawasan.suket.admin.cetak-lhpp', $suket->id) }}" target="_blank"
                            class="btn btn-primary">Cetak LHA</a>
                        <a href="{{ route('pengawasan.suket.admin.preview-draft', [$suket->id, 'lha']) }}" target="_blank"
                            class="btn btn-outline-primary" title="Tampilan draft LHA (watermark DRAFT)">Draft LHA</a>
                        <a href="{{ route('pengawasan.suket.admin.preview-ds', [$suket->id, 'lha']) }}" target="_blank"
                            class="btn btn-dark" title="PDF LHA yang dikirim ke DS">Preview DS LHA</a>
                        @forelse ($suket->perangkat as $alat)
                            <a href="{{ route('pengawasan.suket.admin.cetak-suket', [$suket->id, $alat->id]) }}"
                                target="_blank" class="btn btn-success">Cetak Suket
                                {{ $alat->nama ?: ($alat->jenis->nama ?? '#'.$alat->id) }}</a>
                            <a href="{{ route('pengawasan.suket.admin.preview-draft', [$suket->id, 'suket', $alat->id]) }}"
                                target="_blank" class="btn btn-outline-success"
                                title="Draft Suket">Draft Suket {{ $loop->iteration }}</a>
                            <a href="{{ route('pengawasan.suket.admin.preview-ds', [$suket->id, 'suket', $alat->id]) }}"
                                target="_blank" class="btn btn-dark"
                                title="PDF Suket yang dikirim ke DS">Preview DS Suket {{ $loop->iteration }}</a>
                        @empty
                            <a href="{{ route('pengawasan.suket.admin.cetak-suket', $suket->id) }}" target="_blank"
                                class="btn btn-success">Cetak Suket</a>
                            <a href="{{ route('pengawasan.suket.admin.preview-draft', [$suket->id, 'suket']) }}"
                                target="_blank" class="btn btn-outline-success">Draft Suket</a>
                            <a href="{{ route('pengawasan.suket.admin.preview-ds', [$suket->id, 'suket']) }}"
                                target="_blank" class="btn btn-dark">Preview DS Suket</a>
                        @endforelse
                    </div>
                    @if (in_array((int) $suket->status, [
                            \App\Models\Pengawasan\Pjk3\EtamPjk3Suket::STATUS_DRAFT,
                            \App\Models\Pengawasan\Pjk3\EtamPjk3Suket::STATUS_ACC_KABID,
                        ], true) && auth()->user()?->bisaAksesTte())
                        <div class="alert alert-info">
                            Tanda tangan elektronik LHA/Suket dilakukan dari menu
                            <a href="{{ route('tte.menunggu') }}">TTE</a>.
                            Daftar hanya menampilkan dokumen yang ditujukan kepada Anda.
                        </div>
                    @endif
                @endif

                @if ($canDispo || ($canGantiPengawas ?? false))
                    <div class="card mb-3">
                        <div class="card-header">
                            <h5 class="mb-0">
                                {{ ($canGantiPengawas ?? false) ? 'Ganti Pengawas' : 'Disposisi ke Pengawas' }}
                            </h5>
                        </div>
                        <div class="card-body">
                            @if ($canGantiPengawas ?? false)
                                <p class="text-muted small">
                                    Pengawas saat ini:
                                    <strong>{{ $suket->pengawas->name ?? '-' }}</strong>.
                                    Jika diganti, status kembali ke disposisi; riwayat lama tetap tersimpan.
                                </p>
                            @endif
                            <form id="formDispo">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label">Pengawas (Bidang Pembinaan dan Pengawasan / seksi
                                        turunan) <span class="text-danger">*</span></label>
                                    <select name="pengawas_id" class="form-control" required>
                                        <option value="">Pilih pengawas</option>
                                        @foreach ($daftarPengawas as $pw)
                                            <option value="{{ $pw->id }}"
                                                @selected((int) $suket->pengawas_id === (int) $pw->id)>
                                                {{ $pw->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">
                                        {{ ($canGantiPengawas ?? false) ? 'Catatan ganti pengawas' : 'Catatan disposisi' }}
                                    </label>
                                    <textarea name="catatan_disposisi" class="form-control" rows="3"></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">
                                    {{ ($canGantiPengawas ?? false) ? 'Simpan ganti pengawas' : 'Teruskan ke Pengawas' }}
                                </button>
                            </form>
                        </div>
                    </div>
                @endif

                @if ($canAnalisis)
                    <div class="card mb-3">
                        <div class="card-header">
                            <h5 class="mb-0">LHA (Laporan Hasil Analisa) — diisi pengawas</h5>
                        </div>
                        <div class="card-body">
                            <p class="text-muted">Isi sesuai LHPP PJK3 yang diunggah di atas. Data ini masuk ke LHA dan
                                Suket yang ditandatangani.</p>
                            <form id="formAnalisis">
                                @csrf
                                <h6 class="mt-2">1. Pembuka &amp; dasar</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Bidang Ahli K3 <span class="text-danger">*</span></label>
                                        <select name="ahli_k3_kategori_id" id="ahli_k3_kategori_id" class="form-control"
                                            required>
                                            <option value="">Pilih bidang</option>
                                            @foreach ($kategoriList as $kategori)
                                                <option value="{{ $kategori->id }}"
                                                    @selected((int) $lhppForm['ahli_k3_kategori_id'] === (int) $kategori->id)>
                                                    {{ $kategori->nama }}
                                                    @if ($kategori->kode)
                                                        ({{ $kategori->kode }})
                                                    @endif
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Tanggal pemeriksaan <span
                                                class="text-danger">*</span></label>
                                        <input type="date" name="tanggal_pemeriksaan" class="form-control"
                                            value="{{ optional($suket->tanggal_pemeriksaan)->format('Y-m-d') ?? now()->toDateString() }}"
                                            required>
                                    </div>
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">Dasar pelaksanaan</label>
                                        <textarea name="dasar_hukum" class="form-control" rows="3"
                                            placeholder="UU, Permenaker, instruksi terkait">{{ $lhppForm['dasar_hukum'] }}</textarea>
                                    </div>
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">Tempat pengujian</label>
                                        <input type="text" name="tempat_pengujian" class="form-control"
                                            value="{{ $lhppForm['tempat_pengujian'] }}">
                                    </div>
                                </div>

                                <h6>2. Data perusahaan yang diuji</h6>
                                <p class="small text-muted mb-2">Nama, alamat, NIB diambil dari akun perusahaan.</p>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Nama pengurus <span class="text-danger">*</span></label>
                                        <input type="text" name="nama_pengurus" class="form-control"
                                            value="{{ $lhppForm['nama_pengurus'] }}" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Jenis usaha</label>
                                        <input type="text" name="jenis_usaha" class="form-control"
                                            value="{{ $lhppForm['jenis_usaha'] }}">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Jumlah pekerja</label>
                                        <input type="number" name="jumlah_pekerja" class="form-control" min="0"
                                            value="{{ $lhppForm['jumlah_pekerja'] }}">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Nomor WLKP</label>
                                        <input type="text" name="nomor_wlkp" class="form-control"
                                            value="{{ $lhppForm['nomor_wlkp'] }}">
                                    </div>
                                </div>

                                <h6>3. Identitas objek K3</h6>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nomor unit</label>
                                        <input type="text" name="nomor_unit" class="form-control"
                                            value="{{ $lhppForm['nomor_unit'] }}">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nomor seri</label>
                                        <input type="text" name="nomor_seri" class="form-control"
                                            value="{{ $lhppForm['nomor_seri'] }}">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Pabrik / pembuat</label>
                                        <input type="text" name="pabrik" class="form-control"
                                            value="{{ $lhppForm['pabrik'] }}">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Model / tipe</label>
                                        <input type="text" name="model" class="form-control"
                                            value="{{ $lhppForm['model'] }}">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Negara pembuat</label>
                                        <input type="text" name="negara_pembuat" class="form-control"
                                            value="{{ $lhppForm['negara_pembuat'] }}">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Tahun pasang</label>
                                        <input type="number" name="tahun_pasang" class="form-control" min="1900"
                                            max="2100" value="{{ $lhppForm['tahun_pasang'] }}">
                                    </div>
                                </div>

                                <h6>4. Data teknis objek pengujian</h6>
                                <p class="small text-muted">Salin dari LHPP PJK3. Satu baris per objek (Panel Control, Gas
                                    Detector, dst.). Jenis dipakai untuk pemetaan laporan; nama boleh diubah.</p>
                                <div class="table-responsive mb-2">
                                    <table class="table table-bordered table-sm" id="tabelTeknis">
                                        <thead>
                                            <tr>
                                                <th style="width:3%">No</th>
                                                <th>Jenis</th>
                                                <th>Nama objek</th>
                                                <th>Merk</th>
                                                <th>Jumlah</th>
                                                <th>Lokasi</th>
                                                <th style="width:4%"></th>
                                            </tr>
                                        </thead>
                                        <tbody id="daftarPerangkat">
                                            @foreach ($lhppForm['perangkat'] as $i => $row)
                                                <tr class="js-perangkat" data-index="{{ $i }}">
                                                    <td class="js-nomor align-middle">{{ $i + 1 }}</td>
                                                    <td>
                                                        <select name="perangkat[{{ $i }}][jenis_id]"
                                                            class="form-control form-control-sm js-jenis-perangkat">
                                                            <option value="">Pilih jenis</option>
                                                            @foreach ($jenisList as $jenis)
                                                                <option value="{{ $jenis->id }}"
                                                                    data-kategori="{{ $jenis->kategori_id }}"
                                                                    data-nama="{{ $jenis->nama }}"
                                                                    @selected((int) ($row['jenis_id'] ?? 0) === (int) $jenis->id)>
                                                                    {{ $jenis->nama }}</option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                    <td><input type="text" name="perangkat[{{ $i }}][nama]"
                                                            class="form-control form-control-sm js-nama-perangkat"
                                                            value="{{ $row['nama'] ?? '' }}"
                                                            placeholder="Contoh: Panel Control"></td>
                                                    <td><input type="text" name="perangkat[{{ $i }}][merk]"
                                                            class="form-control form-control-sm"
                                                            value="{{ $row['merk'] ?? '' }}" placeholder="Merk"></td>
                                                    <td><input type="text" name="perangkat[{{ $i }}][jumlah]"
                                                            class="form-control form-control-sm"
                                                            value="{{ $row['jumlah'] ?? '' }}"
                                                            placeholder="1 Unit"></td>
                                                    <td><input type="text" name="perangkat[{{ $i }}][lokasi]"
                                                            class="form-control form-control-sm"
                                                            value="{{ $row['lokasi'] ?? '' }}"
                                                            placeholder="Control Room"></td>
                                                    <td class="text-center"><button type="button"
                                                            class="btn btn-outline-danger btn-sm js-hapus-perangkat">&times;</button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <button type="button" class="btn btn-outline-primary btn-sm mb-3"
                                    id="btnTambahPerangkat">Tambah baris objek</button>

                                <h6>5. Hasil pengujian</h6>
                                <div class="mb-3">
                                    <label class="form-label">Nomor LHPP PJK3 <span class="text-danger">*</span></label>
                                    <input type="text" name="nomor_lhpp_pjk3" class="form-control"
                                        value="{{ $lhppForm['nomor_lhpp_pjk3'] }}" required>
                                </div>
                                <p class="small text-muted mb-2">Setiap objek di poin 4 punya blok pengujian sendiri
                                    (item uji, hasil, narasi, uraian, rekomendasi). Satu objek bisa punya banyak item uji.</p>
                                <div id="blokHasilPerangkat">
                                    @foreach ($lhppForm['perangkat'] as $i => $row)
                                        @php
                                            $ujiRows = collect($lhppForm['uji'])->filter(fn ($u) => (int) ($u['perangkat_index'] ?? -1) === (int) $i)->values();
                                            if ($ujiRows->isEmpty()) {
                                                $ujiRows = collect([['item' => '', 'status' => '', 'hasil' => '']]);
                                            }
                                        @endphp
                                        <div class="border rounded p-3 mb-3 js-hasil-perangkat" data-index="{{ $i }}">
                                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                                <h6 class="mb-0 js-hasil-judul">Objek {{ $i + 1 }}:
                                                    {{ ($row['nama'] ?? '') !== '' ? $row['nama'] : 'Baris '.($i + 1) }}</h6>
                                                <div class="d-flex align-items-center gap-2">
                                                    <label class="form-label mb-0 small">Hasil <span class="text-danger">*</span></label>
                                                    <select name="perangkat[{{ $i }}][is_layak]"
                                                        class="form-control form-control-sm js-perangkat-hasil" required
                                                        style="min-width:140px">
                                                        <option value="">Pilih</option>
                                                        <option value="1" @selected((string) ($row['is_layak'] ?? '') === '1')>Layak</option>
                                                        <option value="0" @selected((string) ($row['is_layak'] ?? '') === '0')>Tidak layak</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="table-responsive mb-2">
                                                <table class="table table-bordered table-sm mb-0 js-tabel-uji-perangkat">
                                                    <thead>
                                                        <tr>
                                                            <th>Item uji</th>
                                                            <th style="width:22%">Status</th>
                                                            <th style="width:22%">Hasil</th>
                                                            <th style="width:5%"></th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach ($ujiRows as $uji)
                                                            <tr>
                                                                <td>
                                                                    <input type="hidden" class="js-uji-perangkat-index"
                                                                        name="uji_tmp" value="{{ $i }}">
                                                                    <input type="text" class="form-control form-control-sm js-uji-item"
                                                                        value="{{ $uji['item'] ?? '' }}">
                                                                </td>
                                                                <td>
                                                                    <select class="form-control form-control-sm js-uji-status">
                                                                        <option value="">-</option>
                                                                        <option value="memenuhi" @selected(($uji['status'] ?? '') === 'memenuhi')>Memenuhi</option>
                                                                        <option value="tidak_memenuhi" @selected(($uji['status'] ?? '') === 'tidak_memenuhi')>Tidak memenuhi</option>
                                                                    </select>
                                                                </td>
                                                                <td>
                                                                    <select class="form-control form-control-sm js-uji-hasil">
                                                                        <option value="">-</option>
                                                                        <option value="layak" @selected(($uji['hasil'] ?? '') === 'layak')>Layak</option>
                                                                        <option value="tidak_layak" @selected(($uji['hasil'] ?? '') === 'tidak_layak')>Tidak layak</option>
                                                                    </select>
                                                                </td>
                                                                <td><button type="button"
                                                                        class="btn btn-outline-danger btn-sm js-hapus-uji-item">&times;</button>
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                            <button type="button" class="btn btn-outline-secondary btn-sm mb-3 js-tambah-uji-item">Tambah item uji</button>
                                            <div class="mb-2">
                                                <label class="form-label">Narasi pengujian</label>
                                                <textarea name="perangkat[{{ $i }}][narasi_uji]" class="form-control" rows="3">{{ $row['narasi_uji'] ?? '' }}</textarea>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label">Uraian kesimpulan <span class="text-danger">*</span></label>
                                                <textarea name="perangkat[{{ $i }}][hasil_analisis]" class="form-control" rows="3" required>{{ $row['hasil_analisis'] ?? '' }}</textarea>
                                            </div>
                                            <div class="mb-0">
                                                <label class="form-label">Saran / rekomendasi</label>
                                                <textarea name="perangkat[{{ $i }}][rekomendasi]" class="form-control" rows="2">{{ $row['rekomendasi'] ?? '' }}</textarea>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <h6>6. Kesimpulan Keseluruhan</h6>
                                <div class="mb-3">
                                    <label class="form-label">Rekap hasil pengujian</label>
                                    <input type="text" id="kesimpulanKeseluruhan" class="form-control" readonly
                                        value="{{ $lhppForm['kesimpulan_keseluruhan'] ?? '' }}">
                                    <small class="text-muted">Otomatis dari hasil tiap objek (mis. 3 objek: 2 layak, 1 tidak layak). LHA = 1 dokumen; Suket = jumlah objek.</small>
                                </div>
                                <button type="submit" class="btn btn-primary">Simpan hasil &amp; terbitkan draft</button>
                            </form>
                        </div>
                    </div>
                @endif

                @if ($canAjukanKasi ?? false)
                    <div class="card mb-3">
                        <div class="card-header">
                            <h5 class="mb-0">Ajukan ke Kepala Seksi</h5>
                        </div>
                        <div class="card-body">
                            <p class="text-muted">TTE pengawas sudah selesai. Ajukan LHA/Suket ke Kasi untuk diteruskan ke Kabid.</p>
                            <form id="formAjukanKasi">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label">Catatan</label>
                                    <textarea name="catatan" class="form-control" rows="2"></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">Ajukan ke Kasi</button>
                            </form>
                        </div>
                    </div>
                @endif

                @if ($canAjukanKabid ?? false)
                    <div class="card mb-3">
                        <div class="card-header">
                            <h5 class="mb-0">Ajukan ke Kepala Bidang</h5>
                        </div>
                        <div class="card-body">
                            <form id="formAjukanKabid">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label">Catatan</label>
                                    <textarea name="catatan" class="form-control" rows="2"></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">Ajukan ke Kabid</button>
                            </form>
                        </div>
                    </div>
                @endif

                @if ($canAccKabid ?? false)
                    <div class="card mb-3">
                        <div class="card-header">
                            <h5 class="mb-0">ACC Kepala Bidang</h5>
                        </div>
                        <div class="card-body">
                            <p class="text-muted">Setelah ACC, LHA dan Suket masuk antrean TTE Kepala Dinas.</p>
                            <form id="formAccKabid">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label">Catatan</label>
                                    <textarea name="catatan" class="form-control" rows="2"></textarea>
                                </div>
                                <button type="submit" class="btn btn-success">ACC &amp; lanjut TTE Kadis</button>
                            </form>
                        </div>
                    </div>
                @endif

                <div class="card mb-3">
                    <div class="card-header">
                        <h5 class="mb-0">Riwayat proses</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Waktu</th>
                                        <th>Aksi</th>
                                        <th>Oleh</th>
                                        <th>Catatan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($suket->riwayat as $item)
                                        <tr>
                                            <td>{{ optional($item->created_at)->format('d-m-Y H:i') }}</td>
                                            <td>{{ $item->aksiLabel() }}</td>
                                            <td>{{ $item->user->name ?? '-' }}</td>
                                            <td>{{ $item->catatan ?: '-' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">Belum ada riwayat.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <a href="{{ route('pengawasan.suket.admin.pengajuan') }}" class="btn btn-secondary mb-4">Kembali</a>
            </div>
        </div>
    </body>
@endsection

@push('js')
    <script>
        $(document).ready(function() {
            function postAksi(url, data) {
                $.ajax({
                    url: url,
                    type: 'POST',
                    data: data,
                    success: function(response) {
                        if (response.success) {
                            Swal.fire('Berhasil', response.message, 'success').then(function() {
                                location.reload();
                            });
                        } else if (response.errors) {
                            var msg = '';
                            $.each(response.errors, function(_, value) {
                                $.each(value, function(_, errorMessage) {
                                    msg += errorMessage + '\n';
                                });
                            });
                            Swal.fire('Periksa kembali', msg, 'warning');
                        } else {
                            Swal.fire('Gagal', response.message || 'Gagal memproses', 'error');
                        }
                    },
                    error: function(xhr) {
                        Swal.fire('Gagal', (xhr.responseJSON && xhr.responseJSON.message) ||
                            'Gagal memproses', 'error');
                    }
                });
            }

            $('#formDispo').on('submit', function(e) {
                e.preventDefault();
                postAksi('{{ route('pengawasan.suket.admin.disposisi', $suket->id) }}', $(this).serialize());
            });
            $('#formAjukanKasi').on('submit', function(e) {
                e.preventDefault();
                postAksi('{{ route('pengawasan.suket.admin.ajukan-kasi', $suket->id) }}', $(this).serialize());
            });
            $('#formAjukanKabid').on('submit', function(e) {
                e.preventDefault();
                postAksi('{{ route('pengawasan.suket.admin.ajukan-kabid', $suket->id) }}', $(this).serialize());
            });
            $('#formAccKabid').on('submit', function(e) {
                e.preventDefault();
                postAksi('{{ route('pengawasan.suket.admin.acc-kabid', $suket->id) }}', $(this).serialize());
            });

            if (!$('#formAnalisis').length) {
                return;
            }

            var jenisOptionsHtml = $('#daftarPerangkat .js-jenis-perangkat').first().html() ||
                '<option value="">Pilih jenis</option>';

            function filterJenisByKategori() {
                var kategoriId = String($('#ahli_k3_kategori_id').val() || '');
                $('.js-jenis-perangkat').each(function() {
                    var $select = $(this);
                    $select.find('option').each(function() {
                        var $opt = $(this);
                        if (!$opt.val()) {
                            return;
                        }
                        var match = !kategoriId || String($opt.data('kategori')) === kategoriId;
                        $opt.toggle(match);
                    });
                    var $selected = $select.find('option:selected');
                    if ($selected.val() && $selected.css('display') === 'none') {
                        $select.val('');
                        $select.closest('.js-perangkat').find('.js-nama-perangkat').val('');
                    }
                });
                refreshUjiPerangkatOptions();
            }

            function nextIndex($items) {
                var max = -1;
                $items.each(function() {
                    max = Math.max(max, parseInt($(this).attr('data-index'), 10) || 0);
                });
                return max + 1;
            }

            function nomorUlang() {
                $('#daftarPerangkat .js-perangkat').each(function(i) {
                    $(this).find('.js-nomor').text(i + 1);
                });
            }

            function labelPerangkat($row) {
                var nama = $.trim($row.find('.js-nama-perangkat').val() || '');
                if (nama) {
                    return nama;
                }
                var jenis = $.trim($row.find('.js-jenis-perangkat option:selected').text() || '');
                if (jenis && $row.find('.js-jenis-perangkat').val()) {
                    return jenis;
                }
                return 'Baris ' + $row.find('.js-nomor').text();
            }

            function refreshUjiPerangkatOptions() {
                syncHasilBlokDenganPerangkat();
                updateJudulHasilBlok();
                updateKesimpulanKeseluruhan();
            }

            function perangkatHtml(pIndex) {
                return '<tr class="js-perangkat" data-index="' + pIndex +
                    '"><td class="js-nomor align-middle"></td><td><select name="perangkat[' + pIndex +
                    '][jenis_id]" class="form-control form-control-sm js-jenis-perangkat">' + jenisOptionsHtml +
                    '</select></td><td><input type="text" name="perangkat[' + pIndex +
                    '][nama]" class="form-control form-control-sm js-nama-perangkat" placeholder="Contoh: Panel Control"></td><td><input type="text" name="perangkat[' +
                    pIndex +
                    '][merk]" class="form-control form-control-sm" placeholder="Merk"></td><td><input type="text" name="perangkat[' +
                    pIndex +
                    '][jumlah]" class="form-control form-control-sm" placeholder="1 Unit"></td><td><input type="text" name="perangkat[' +
                    pIndex +
                    '][lokasi]" class="form-control form-control-sm" placeholder="Control Room"></td><td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm js-hapus-perangkat">&times;</button></td></tr>';
            }

            function ujiItemRowHtml() {
                return '<tr><td><input type="hidden" class="js-uji-perangkat-index" value=""><input type="text" class="form-control form-control-sm js-uji-item"></td><td><select class="form-control form-control-sm js-uji-status"><option value="">-</option><option value="memenuhi">Memenuhi</option><option value="tidak_memenuhi">Tidak memenuhi</option></select></td><td><select class="form-control form-control-sm js-uji-hasil"><option value="">-</option><option value="layak">Layak</option><option value="tidak_layak">Tidak layak</option></select></td><td><button type="button" class="btn btn-outline-danger btn-sm js-hapus-uji-item">&times;</button></td></tr>';
            }

            function hasilBlokHtml(pIndex, nomor, label) {
                return '<div class="border rounded p-3 mb-3 js-hasil-perangkat" data-index="' + pIndex +
                    '"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2"><h6 class="mb-0 js-hasil-judul">Objek ' +
                    nomor + ': ' + $('<div>').text(label).html() +
                    '</h6><div class="d-flex align-items-center gap-2"><label class="form-label mb-0 small">Hasil <span class="text-danger">*</span></label><select name="perangkat[' +
                    pIndex +
                    '][is_layak]" class="form-control form-control-sm js-perangkat-hasil" required style="min-width:140px"><option value="">Pilih</option><option value="1">Layak</option><option value="0">Tidak layak</option></select></div></div><div class="table-responsive mb-2"><table class="table table-bordered table-sm mb-0 js-tabel-uji-perangkat"><thead><tr><th>Item uji</th><th style="width:22%">Status</th><th style="width:22%">Hasil</th><th style="width:5%"></th></tr></thead><tbody>' +
                    ujiItemRowHtml() +
                    '</tbody></table></div><button type="button" class="btn btn-outline-secondary btn-sm mb-3 js-tambah-uji-item">Tambah item uji</button><div class="mb-2"><label class="form-label">Narasi pengujian</label><textarea name="perangkat[' +
                    pIndex +
                    '][narasi_uji]" class="form-control" rows="3"></textarea></div><div class="mb-2"><label class="form-label">Uraian kesimpulan <span class="text-danger">*</span></label><textarea name="perangkat[' +
                    pIndex +
                    '][hasil_analisis]" class="form-control" rows="3" required></textarea></div><div class="mb-0"><label class="form-label">Saran / rekomendasi</label><textarea name="perangkat[' +
                    pIndex + '][rekomendasi]" class="form-control" rows="2"></textarea></div></div>';
            }

            function syncHasilBlokDenganPerangkat() {
                var indexes = [];
                $('#daftarPerangkat .js-perangkat').each(function() {
                    indexes.push(String($(this).attr('data-index')));
                });
                $('#blokHasilPerangkat .js-hasil-perangkat').each(function() {
                    var idx = String($(this).attr('data-index'));
                    if (indexes.indexOf(idx) === -1) {
                        $(this).remove();
                    }
                });
                indexes.forEach(function(idx, i) {
                    var $blok = $('#blokHasilPerangkat .js-hasil-perangkat[data-index="' + idx + '"]');
                    if (!$blok.length) {
                        var $row = $('#daftarPerangkat .js-perangkat[data-index="' + idx + '"]');
                        $('#blokHasilPerangkat').append(hasilBlokHtml(idx, i + 1, labelPerangkat($row)));
                    }
                });
                $('#blokHasilPerangkat .js-hasil-perangkat').each(function() {
                    var idx = String($(this).attr('data-index'));
                    $(this).find('.js-uji-perangkat-index').val(idx);
                    $(this).find('.js-perangkat-hasil').attr('name', 'perangkat[' + idx + '][is_layak]');
                    $(this).find('textarea[name*="[narasi_uji]"]').attr('name', 'perangkat[' + idx + '][narasi_uji]');
                    $(this).find('textarea[name*="[hasil_analisis]"]').attr('name', 'perangkat[' + idx +
                        '][hasil_analisis]');
                    $(this).find('textarea[name*="[rekomendasi]"]').attr('name', 'perangkat[' + idx + '][rekomendasi]');
                });
            }

            function updateJudulHasilBlok() {
                $('#daftarPerangkat .js-perangkat').each(function(i) {
                    var idx = String($(this).attr('data-index'));
                    var label = labelPerangkat($(this));
                    $('#blokHasilPerangkat .js-hasil-perangkat[data-index="' + idx + '"] .js-hasil-judul').text(
                        'Objek ' + (i + 1) + ': ' + label);
                });
            }

            function updateKesimpulanKeseluruhan() {
                var total = 0;
                var layak = 0;
                var tidak = 0;
                $('#blokHasilPerangkat .js-perangkat-hasil').each(function() {
                    var val = $(this).val();
                    if (val === '') {
                        return;
                    }
                    total++;
                    if (val === '1') {
                        layak++;
                    } else if (val === '0') {
                        tidak++;
                    }
                });
                if (total < 1) {
                    $('#kesimpulanKeseluruhan').val('');
                    return;
                }
                $('#kesimpulanKeseluruhan').val(total + ' objek: ' + layak + ' layak, ' + tidak + ' tidak layak');
            }

            function serializeAnalisisForm($form) {
                var data = $form.serializeArray();
                data = data.filter(function(item) {
                    return item.name.indexOf('uji[') !== 0 && item.name !== 'uji_tmp';
                });
                var uIndex = 0;
                $('#blokHasilPerangkat .js-hasil-perangkat').each(function() {
                    var pIndex = String($(this).attr('data-index'));
                    $(this).find('.js-tabel-uji-perangkat tbody tr').each(function() {
                        var item = $.trim($(this).find('.js-uji-item').val() || '');
                        var status = $(this).find('.js-uji-status').val() || '';
                        var hasil = $(this).find('.js-uji-hasil').val() || '';
                        if (!item && !status && !hasil) {
                            return;
                        }
                        data.push({
                            name: 'uji[' + uIndex + '][perangkat_index]',
                            value: pIndex
                        });
                        data.push({
                            name: 'uji[' + uIndex + '][item]',
                            value: item
                        });
                        data.push({
                            name: 'uji[' + uIndex + '][status]',
                            value: status
                        });
                        data.push({
                            name: 'uji[' + uIndex + '][hasil]',
                            value: hasil
                        });
                        uIndex++;
                    });
                });
                return $.param(data);
            }

            filterJenisByKategori();
            nomorUlang();
            syncHasilBlokDenganPerangkat();
            updateJudulHasilBlok();
            updateKesimpulanKeseluruhan();
            $('#ahli_k3_kategori_id').on('change', filterJenisByKategori);

            $(document).on('change', '.js-jenis-perangkat', function() {
                var nama = $(this).find('option:selected').data('nama') || '';
                var $nama = $(this).closest('.js-perangkat').find('.js-nama-perangkat');
                if (!$nama.val() || $nama.data('auto') === $nama.val()) {
                    $nama.val(nama);
                    $nama.data('auto', nama);
                }
                refreshUjiPerangkatOptions();
            });

            $(document).on('input', '.js-nama-perangkat', function() {
                refreshUjiPerangkatOptions();
            });

            $(document).on('change', '.js-perangkat-hasil', updateKesimpulanKeseluruhan);

            $(document).on('click', '.js-hapus-uji-item', function() {
                var $tbody = $(this).closest('tbody');
                if ($tbody.find('tr').length > 1) {
                    $(this).closest('tr').remove();
                } else {
                    $(this).closest('tr').find('input[type="text"], select').val('');
                }
            });

            $(document).on('click', '.js-tambah-uji-item', function() {
                var $blok = $(this).closest('.js-hasil-perangkat');
                var idx = String($blok.attr('data-index'));
                var $row = $(ujiItemRowHtml());
                $row.find('.js-uji-perangkat-index').val(idx);
                $blok.find('.js-tabel-uji-perangkat tbody').append($row);
            });

            $(document).on('click', '.js-hapus-perangkat', function() {
                var $row = $(this).closest('.js-perangkat');
                var idx = String($row.attr('data-index'));
                if ($('#daftarPerangkat .js-perangkat').length > 1) {
                    $row.remove();
                    $('#blokHasilPerangkat .js-hasil-perangkat[data-index="' + idx + '"]').remove();
                    nomorUlang();
                    refreshUjiPerangkatOptions();
                } else {
                    $row.find('input, select').val('');
                    refreshUjiPerangkatOptions();
                }
            });

            $('#btnTambahPerangkat').on('click', function() {
                var pIndex = nextIndex($('#daftarPerangkat .js-perangkat'));
                $('#daftarPerangkat').append(perangkatHtml(pIndex));
                var $baru = $('#daftarPerangkat .js-perangkat').last();
                $baru.find('.js-jenis-perangkat').val('');
                $baru.find('.js-nama-perangkat').val('');
                filterJenisByKategori();
                nomorUlang();
                refreshUjiPerangkatOptions();
            });

            $('#formAnalisis').on('submit', function(e) {
                e.preventDefault();
                $.ajax({
                    url: '{{ route('pengawasan.suket.admin.analisis', $suket->id) }}',
                    type: 'POST',
                    data: serializeAnalisisForm($(this)),
                    success: function(response) {
                        if (response.success) {
                            Swal.fire('Berhasil', response.message, 'success').then(function() {
                                location.reload();
                            });
                        } else if (response.errors) {
                            var msg = '';
                            $.each(response.errors, function(_, value) {
                                $.each(value, function(_, errorMessage) {
                                    msg += errorMessage + '\n';
                                });
                            });
                            Swal.fire('Periksa kembali', msg, 'warning');
                        } else {
                            Swal.fire('Gagal', response.message || 'Gagal memproses', 'error');
                        }
                    },
                    error: function(xhr) {
                        Swal.fire('Gagal', (xhr.responseJSON && xhr.responseJSON.message) ||
                            'Gagal memproses', 'error');
                    }
                });
            });
        });
    </script>
@endpush
