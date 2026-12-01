@extends('backend.template.backend')

@section('content')
    <style>
        #simpletable td.peserta-aksi {
            white-space: normal !important;
            min-width: 320px;
        }
    </style>

    <body class="box-layout container background-green">
        <div class="pcoded-main-container">
            <div class="pcoded-content">
                <div class="page-header">
                    <div class="page-block">
                        <div class="row align-items-center">
                            <div class="col-md-12">
                                <div class="page-header-title">
                                    <h5 class="m-b-10">Peserta - {{ $pelatihan->nama_pelatihan }}</h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-xl-12">
                        <div class="card">
                            <div class="card-body">
                                <div class="row align-items-center m-l-0 mb-3">
                                    <div class="col-sm-8">
                                        <p class="mb-1">Untuk:
                                            {{ \App\Models\BLK\EtamBlkPelatihan::untukLabels()[(int) $pelatihan->pelatihan_untuk] ?? '-' }}
                                        </p>
                                        <p class="mb-2">
                                            Wawancara:
                                            @if ($pelatihan->wawancara_form_id)
                                                <span class="badge bg-success">{{ $pelatihan->wawancaraForm->nama ?? 'Terpasang' }}</span>
                                                <span class="text-muted">— isi lewat tombol Isi Wawancara di baris peserta</span>
                                            @else
                                                <span class="badge bg-secondary">Belum dipilih</span>
                                                <a href="{{ route('blk.pelatihan.edit', $pelatihan->id) }}">pilih template di edit pelatihan</a>
                                            @endif
                                            &nbsp;|&nbsp; Pretest:
                                            @if ($pelatihan->pretest_form_id)
                                                <span class="badge bg-info">{{ $pelatihan->pretestForm->nama ?? 'Terpasang' }}</span>
                                                <span class="text-muted">— hasil peserta lewat tombol Lihat Pretest</span>
                                            @else
                                                <span class="badge bg-secondary">Tidak ada</span>
                                            @endif
                                            &nbsp;|&nbsp; CBT:
                                            @if ($pelatihan->cbt_form_id)
                                                <span class="badge bg-dark">{{ $pelatihan->cbtForm->nama ?? 'Terpasang' }}</span>
                                                @if ((int) $pelatihan->cbt_buka === 1)
                                                    <span class="badge bg-success">Dibuka</span>
                                                @else
                                                    <span class="badge bg-secondary">Ditutup</span>
                                                @endif
                                                @if ($pelatihan->cbt_kode)
                                                    <span class="text-muted">kode {{ $pelatihan->cbt_kode }}</span>
                                                @endif
                                            @else
                                                <span class="badge bg-secondary">Tidak ada</span>
                                            @endif
                                        </p>
                                        @include('backend.blk.pelatihan._wawancara-copy-links', ['pelatihan' => $pelatihan])
                                    </div>
                                    <div class="col-sm-4 text-end">
                                        @if ($pelatihan->cbt_form_id)
                                            <a href="{{ route('blk.pelatihan.cbt.hasil', $pelatihan->id) }}"
                                                class="btn btn-dark btn-sm">Hasil CBT</a>
                                        @endif
                                        <a href="{{ route('blk.pelatihan.index') }}" class="btn btn-secondary btn-sm">Kembali</a>
                                    </div>
                                </div>
                                <div class="row align-items-end m-l-0 mb-3">
                                    <div class="col-md-3">
                                        <label class="form-label mb-1" for="filter_status">Filter status</label>
                                        <select id="filter_status" class="form-control">
                                            <option value="">Semua status</option>
                                            @foreach ($statusLabels as $key => $label)
                                                <option value="{{ $key }}" @selected((int) $key === \App\Models\BLK\EtamBlkPelatihanPeserta::STATUS_LULUS)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-9 text-md-end mt-2 mt-md-0">
                                        <a href="#" id="btn-export-excel" class="btn btn-success btn-sm">Download Excel</a>
                                        @if ($isPencari)
                                            <a href="#" id="btn-export-zip" class="btn btn-outline-success btn-sm">Download Excel + File (ZIP)</a>
                                            <button type="button" id="btn-ajukan-terpilih" class="btn btn-primary btn-sm">Ajukan TTD terpilih</button>
                                            <button type="button" id="btn-ajukan-semua" class="btn btn-outline-primary btn-sm">Ajukan semua yang menunggu</button>
                                        @endif
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table id="simpletable" class="table table-bordered table-striped mb-0">
                                        <thead>
                                            <tr>
                                                @if ($isPencari)
                                                    <th width="40">
                                                        <input type="checkbox" id="check-all" title="Pilih semua di halaman ini">
                                                    </th>
                                                @endif
                                                <th>No</th>
                                                <th>Nama</th>
                                                <th>{{ (int) $pelatihan->pelatihan_untuk === 1 ? 'NIB' : 'NIK' }}</th>
                                                <th>Email</th>
                                                <th>HP</th>
                                                <th>Status</th>
                                                <th>Hasil CBT</th>
                                                <th>Hasil Wawancara</th>
                                                @if ($isPencari)
                                                    <th>Status TTD</th>
                                                @endif
                                                <th class="peserta-aksi">Options</th>
                                            </tr>
                                        </thead>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="modal-status" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Update Status</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="statusForm">
                            <input type="hidden" id="pesertaId">
                            <div class="mb-3">
                                <label class="form-label">Status Pendaftaran</label>
                                <select class="form-control" id="status_pendaftaran" name="status_pendaftaran">
                                    @foreach ($statusLabels as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Alasan Status</label>
                                <textarea class="form-control" id="alasan_status" name="alasan_status" rows="3"></textarea>
                            </div>
                            @if ($isPencari)
                            <div class="mb-3" id="wrap_nomor_sertifikat" style="display: none;">
                                <label class="form-label">Nomor Sertifikat</label>
                                <input type="text" class="form-control" id="nomor_sertifikat" name="nomor_sertifikat" maxlength="100" placeholder="Contoh: 0001/XI.26/34">
                                <small class="text-muted">Wajib diisi jika status Lulus</small>
                            </div>
                            @endif
                            <button type="submit" class="btn btn-primary">Simpan</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </body>
@endsection

@push('js')
    <script>
        $(document).ready(function() {
            var isPencari = {{ $isPencari ? 'true' : 'false' }};
            var columns = [];
            if (isPencari) {
                columns.push({
                    data: 'checkbox',
                    orderable: false,
                    searchable: false,
                    width: '40px'
                });
            }
            columns.push({
                    data: 'DT_RowIndex',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'name'
                },
                {
                    data: 'identitas'
                },
                {
                    data: 'email'
                },
                {
                    data: 'hp'
                },
                {
                    data: 'status_label'
                },
                {
                    data: 'hasil_cbt',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'hasil_wawancara_label',
                    orderable: false,
                    searchable: false
                });
            if (isPencari) {
                columns.push({
                    data: 'status_ttd_label',
                    orderable: false,
                    searchable: false
                });
            }
            columns.push({
                data: 'options',
                orderable: false,
                searchable: false,
                className: 'peserta-aksi'
            });

            var table = $('#simpletable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('blk.pelatihan.peserta', $pelatihan->id) }}',
                    data: function(d) {
                        d.filter_status = $('#filter_status').val();
                    }
                },
                autoWidth: false,
                columns: columns,
                drawCallback: function() {
                    $('#check-all').prop('checked', false);
                }
            });

            $('#filter_status').on('change', function() {
                table.ajax.reload();
            });

            function exportWithStatus(baseUrl) {
                var status = $('#filter_status').val();
                var url = baseUrl;
                if (status !== '') {
                    url += (url.indexOf('?') === -1 ? '?' : '&') + 'filter_status=' + encodeURIComponent(status);
                }
                window.location.href = url;
            }

            $('#btn-export-excel').on('click', function(e) {
                e.preventDefault();
                exportWithStatus('{{ route('blk.pelatihan.peserta.export', $pelatihan->id) }}');
            });

            $('#btn-export-zip').on('click', function(e) {
                e.preventDefault();
                exportWithStatus('{{ route('blk.pelatihan.peserta.export-zip', $pelatihan->id) }}');
            });

            $(document).on('click', '.btn-status-peserta', function() {
                showStatusModal(
                    $(this).attr('data-id'),
                    $(this).attr('data-status'),
                    $(this).attr('data-alasan'),
                    $(this).attr('data-nomor')
                );
            });

            $('#check-all').on('change', function() {
                $('.peserta-check').prop('checked', this.checked);
            });

            $('#btn-ajukan-terpilih').on('click', function() {
                var ids = $('.peserta-check:checked').map(function() {
                    return this.value;
                }).get();
                if (!ids.length) {
                    alert('Pilih minimal satu peserta lulus yang masih menunggu TTD');
                    return;
                }
                ajukanTtdMassal(ids, false);
            });

            $('#btn-ajukan-semua').on('click', function() {
                if (!confirm('Ajukan semua peserta lulus yang masih menunggu TTD ke Kepala UPTD?')) {
                    return;
                }
                ajukanTtdMassal([], true);
            });

            $('#status_pendaftaran').on('change', toggleNomorSertifikat);

            $('#statusForm').submit(function(e) {
                e.preventDefault();
                var id = $('#pesertaId').val();
                var payload = {
                    status_pendaftaran: $('#status_pendaftaran').val(),
                    alasan_status: $('#alasan_status').val(),
                    _token: '{{ csrf_token() }}'
                };
                if (isPencari) {
                    payload.nomor_sertifikat = $('#nomor_sertifikat').val();
                }
                $.ajax({
                    type: 'PUT',
                    url: '{{ url('dapur/blk/pelatihan/' . $pelatihan->id . '/peserta') }}/' + id +
                        '/status',
                    data: payload,
                    success: function(response) {
                        if (response.success) {
                            alert(response.message);
                            $('#modal-status').modal('hide');
                            $('#simpletable').DataTable().ajax.reload();
                        } else {
                            alert(response.message || 'Gagal update status');
                        }
                    }
                });
            });
        });

        function toggleNomorSertifikat() {
            var wrap = $('#wrap_nomor_sertifikat');
            if (!wrap.length) {
                return;
            }
            var lulus = String($('#status_pendaftaran').val()) === '{{ \App\Models\BLK\EtamBlkPelatihanPeserta::STATUS_LULUS }}';
            wrap.toggle(lulus);
            $('#nomor_sertifikat').prop('required', lulus);
        }

        function showStatusModal(id, status, alasan, nomor) {
            $('#pesertaId').val(id);
            $('#status_pendaftaran').val(status);
            $('#alasan_status').val(alasan);
            if ({{ $isPencari ? 'true' : 'false' }}) {
                $('#nomor_sertifikat').val(nomor || '');
                toggleNomorSertifikat();
            }
            $('#modal-status').modal('show');
        }

        function ajukanTtd(id) {
            if (!confirm('Ajukan peserta ini ke Kepala UPTD untuk ditandatangani?')) {
                return;
            }
            ajukanTtdMassal([id], false);
        }

        function ajukanTtdMassal(ids, pilihSemua) {
            $.ajax({
                type: 'POST',
                url: '{{ route('blk.pelatihan.peserta.ajukan-ttd.massal', $pelatihan->id) }}',
                data: {
                    _token: '{{ csrf_token() }}',
                    pilih_semua: pilihSemua ? 1 : 0,
                    peserta_ids: ids
                },
                success: function(response) {
                    alert(response.message || (response.success ? 'Berhasil diajukan' : 'Gagal mengajukan'));
                    if (response.success) {
                        $('#simpletable').DataTable().ajax.reload();
                    }
                }
            });
        }

        $(document).on('click', '.btn-copy-url', function() {
            var target = $($(this).data('target'));
            var url = target.val() || target.text();
            var btn = $(this);
            var done = function() {
                var original = btn.text();
                btn.text('Tersalin');
                setTimeout(function() {
                    btn.text(original);
                }, 1500);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(done);
            } else {
                target.trigger('select');
                document.execCommand('copy');
                done();
            }
        });
    </script>
@endpush
