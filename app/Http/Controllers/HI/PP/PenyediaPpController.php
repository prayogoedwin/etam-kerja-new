<?php

namespace App\Http\Controllers\HI\PP;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use App\Models\HI\PP\EtamHiPpAjuan;
use App\Models\HI\PP\EtamHiPpJenisajuan;
use App\Models\HI\PP\EtamHiPpSyaratdokumen;
use App\Models\HI\PP\EtamHiPpDokunggahpenyedia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Services\HI\PP\PpLogService;
use App\Models\HI\PP\EtamHiPpLog;

class PenyediaPpController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $datas = EtamHiPpAjuan::select(
                'id',
                'jenis_ajuan',
                'perusahaan_id',
                'nomor',
                'tanggal',
                'verifikasi_admin',
                'verifikasi_kasi',
                'verifikasi_kabid',
                'batas_revisi',
                'batas_revisi_perusahaan',
                'created_at',
                'dok_final_konsep_pp'
            )
            ->with([
                'jenisAjuan:id,nama',
                'tteDokumenFinal',
            ])
            ->where('created_by', auth()->id())
            ->when(empty($request->input('order')), fn ($query) => $query->orderByDesc('id'));

            return DataTables::of($datas)
                ->addIndexColumn()
                ->addColumn('jenis_ajuan_nama', function ($data) {
                    return $data->jenisAjuan->nama ?? '-';
                })
                ->addColumn('tanggal_fmt', function ($data) {
                    return $data->tanggal
                        ? \Carbon\Carbon::parse($data->tanggal)->format('d-m-Y')
                        : '-';
                })
                ->addColumn('status_admin', function ($data) {
                    if ($data->revisiPerusahaanKedaluwarsa()) {
                        return '<span class="badge bg-danger">Berhenti/Kedaluwarsa</span>';
                    }
                    return $this->labelVerifikasi($data->verifikasi_admin);
                })
                ->addColumn('status_kasi', function ($data) {
                    if ($data->verifikasi_kabid !== null && (int) $data->verifikasi_kasi === 2) {
                        return '<span class="badge bg-warning">Dikembalikan ke Admin</span>';
                    }
                    return $this->labelVerifikasi($data->verifikasi_kasi);
                })
                // ->addColumn('status_kabid', function ($data) {
                //     if ($data->verifikasi_kabid !== null && (int) $data->verifikasi_kabid === 2) {
                //         return '<span class="badge bg-warning">Dikembalikan ke Kasi</span>';
                //     }
                //     return $data->verifikasi_kabid === null
                //         ? '<span class="badge bg-light text-dark">Ajuan lama</span>'
                //         : $this->labelVerifikasi($data->verifikasi_kabid);
                // })
                ->addColumn('options', function ($data) {

                    // <button class="btn btn-primary btn-sm" onclick="showEditModal(' . $data->id . ')">Edit</button>
                    $editUrl = route('hi.pp.penyedia.edit', $data->id);
                    $html = '';

                    if ($this->canEdit($data)) {
                        $html = '
                        <a href="' . $editUrl . '" class="btn btn-primary btn-sm">Edit</a>
                        <button class="btn btn-danger btn-sm" onclick="confirmDelete(' . $data->id . ')">Delete</button>
                        ';
                    }

                    $revUrl = route('hi.pp.penyedia.revisi', $data->id);
                    if ((int) $data->verifikasi_admin === 2) {
                        $html = '
                            <a href="' . $revUrl . '" class="btn btn-primary btn-sm">Revisi</a>
                        ';
                    }

                    if ($data->tteDokumenFinal?->token_verifikasi) {
                        $downloadUrl = route('tte.berkas', [
                            'token' => $data->tteDokumenFinal->token_verifikasi,
                            'unduh' => 1,
                        ]);
                        $html .= '<a href="'.$downloadUrl.'" class="btn btn-sm btn-info">'
                            .'<i class="feather icon-download"></i> Unduh SK</a>';
                    }

                    if(((int) $data->verifikasi_admin === 8 && (int) $data->verifikasi_kasi === 8)){
                        $html .=
                        '
                        <a href="'. asset('storage/' . $data->dok_final_konsep_pp) .'"
                        target="_blank"
                        class="btn btn-sm btn-info">
                            <i class="feather icon-download"></i> Unduh Konsep PP
                        </a>
                        ';
                    }

                    // return '
                    //     <a href="' . $editUrl . '" class="btn btn-primary btn-sm">Edit</a>
                    //     <button class="btn btn-danger btn-sm" onclick="confirmDelete(' . $data->id . ')">Delete</button>
                    // ';

                    // Tombol cetak hanya muncul kalau admin & kasi sudah ACC
                    // if ((int) $data->verifikasi_admin === 1 && (int) $data->verifikasi_kasi === 1) {
                    //     $cetakUrl = route('hi.pp.admbidang.cetak', $data->id);
                    //     $html .= ' <a href="' . $cetakUrl . '" target="_blank" class="btn btn-success btn-sm">
                    //                 <i class="feather icon-printer"></i> Cetak
                    //             </a>';
                    // }

                    return $html !== '' ? $html : '-';
                })
                ->rawColumns(['options', 'status_admin', 'status_kasi', 'status_kabid'])
                ->make(true);
        }

        return view('backend.hi.pp.penyedia.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $jenisAjuan     = EtamHiPpJenisajuan::orderBy('id', 'asc')->get();
        $syaratDokumen = EtamHiPpSyaratdokumen::where('id', '!=', 8)->orderBy('id', 'asc')->get();

        return view('backend.hi.pp.penyedia.tambah', compact('jenisAjuan', 'syaratDokumen'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // $request->validate([
        //     'jenis_ajuan' => 'required|exists:etam_hi_pp_jenisajuan,id',
        //     'nomor'       => 'nullable|string|max:255',
        //     'tanggal'     => 'nullable|date',
        // ]);
        $request->validate([
            'jenis_ajuan' => 'required|exists:etam_hi_pp_jenisajuan,id',
            'nomor'       => 'nullable|string|max:255',
            'tanggal'     => 'nullable|date',
            'link_gdrive_dokumen8' => 'nullable|string|url:http,https',
            'dokumen'     => 'nullable|array',
            'dokumen.*'   => 'nullable|file|mimes:pdf|max:1024', // max 1024 KB = 1 MB
        ], [
            'link_gdrive_dokumen8.url' => 'Link dokumen harus berupa URL yang valid dengan http:// atau https://.',
            'dokumen.*.mimes' => 'Dokumen harus berformat PDF.',
            'dokumen.*.max'   => 'Ukuran dokumen maksimal 1 MB.',
            'dokumen.*.file'  => 'Dokumen tidak valid.',
        ]);

        $uploadedPaths = [];
        DB::beginTransaction();
        try {
            $ajuan = EtamHiPpAjuan::create([
                'jenis_ajuan'                       => $request->jenis_ajuan,
                'perusahaan_id'                     => auth()->id() ?? 0,
                // 'surat_keputusan_izin_usaha'        => $request->surat_keputusan_izin_usaha,
                'nomor'                             => $request->nomor,
                'tanggal'                           => $request->tanggal,
                'nama_serikat_pekerja'              => $request->nama_serikat_pekerja,
                'nomor_peserta_bpjs'                => $request->nomor_peserta_bpjs,
                'jumlah_pekerja_pusat'              => $request->jumlah_pekerja_pusat ?? 0,
                'jumlah_pekerja_cabang'             => $request->jumlah_pekerja_cabang ?? 0,
                'upah_pekerja_bulanan_min'          => $request->upah_pekerja_bulanan_min,
                'upah_pekerja_bulanan_max'          => $request->upah_pekerja_bulanan_max,
                'upah_pekerja_harian_min'           => $request->upah_pekerja_harian_min,
                'upah_pekerja_harian_max'           => $request->upah_pekerja_harian_max,
                'sistem_hub_kerja_tertentu'         => $request->sistem_hub_kerja_tertentu ?? 0,
                'sistem_hub_kerja_tidak_tertentu'   => $request->sistem_hub_kerja_tidak_tertentu ?? 0,
                'link_gdrive_dokumen8'              => $request->link_gdrive_dokumen8,
                'verifikasi_admin'                  => 0,
                'verifikasi_kasi'                   => 0,
                'verifikasi_kabid'                  => 0,
                'created_by'                        => auth()->id(),
            ]);

            // Upload dokumen dinamis
            if ($request->hasFile('dokumen')) {
                foreach ($request->file('dokumen') as $syaratId => $file) {
                    if ($file && $file->isValid()) {
                        // $path = $file->store('hi/pp/dokumen', 'public');
                        $path = $file->store(upload_path_pp('dokumen', $ajuan->created_at ?? now()), 'public');
                        $uploadedPaths[] = $path;

                        EtamHiPpDokunggahpenyedia::create([
                            'ajuan_id'          => $ajuan->id,
                            'syaratdokumen_id'  => $syaratId,
                            'path_dokumen'      => $path,
                            'created_by'        => auth()->id(),
                        ]);
                    }
                }
            }

            PpLogService::log(
                $ajuan->id,
                EtamHiPpLog::ACTION_SUBMIT_AJUAN,
                'Perusahaan mengirim pengajuan Peraturan Perusahaan',
                [
                    'jenis_ajuan' => $ajuan->jenis_ajuan,
                    'nomor'       => $ajuan->nomor,
                    'dokumen'     => collect($request->file('dokumen') ?? [])->keys()->toArray(),
                ]
            );

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Pengajuan berhasil dikirim.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            foreach ($uploadedPaths as $path) {
                Storage::disk('public')->delete($path);
            }
            return response()->json([
                'status'  => false,
                'message' => 'Gagal menyimpan: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    public function editForm($id)
    {
        $ajuan = EtamHiPpAjuan::with([
            'syaratDokumen', // relasi ke EtamHiPpDokunggahpenyedia
        ])->where('created_by', auth()->id())->findOrFail($id);
        abort_unless($this->canEdit($ajuan), 409, 'Pengajuan tidak dapat diedit pada status ini.');

        $jenisAjuan    = EtamHiPpJenisajuan::orderBy('id')->get();
        // $syaratDokumen = EtamHiPpSyaratdokumen::orderBy('id')->get();
        $syaratDokumen = EtamHiPpSyaratdokumen::where('id', '!=', 8)->orderBy('id', 'asc')->get();

        // Map dokumen yang sudah diunggah: [syaratdokumen_id => path_dokumen]
        $uploadedDokumen = $ajuan->syaratDokumen
            ->pluck('path_dokumen', 'syaratdokumen_id')
            ->toArray();

        return view('backend.hi.pp.penyedia.edit', compact(
            'ajuan',
            'jenisAjuan',
            'syaratDokumen',
            'uploadedDokumen'
        ));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $ajuan = EtamHiPpAjuan::with([
            'jenisAjuan:id,nama',
            'syaratDokumen.syaratDokumen:id,nama',
        ])->where('created_by', auth()->id())->findOrFail($id);
        abort_unless($this->canEdit($ajuan), 409, 'Pengajuan tidak dapat diedit pada status ini.');

        $jenisAjuan    = EtamHiPpJenisajuan::orderBy('id')->get();
        $syaratDokumen = EtamHiPpSyaratdokumen::orderBy('id')->get();

        // Map dokumen yang sudah diunggah: [syaratdokumen_id => path]
        $uploadedDokumen = $ajuan->syaratDokumen
            ->pluck('path_dokumen', 'syaratdokumen_id')
            ->toArray();

        return response()->json([
            'status' => true,
            'data'   => $ajuan,
            'jenis_ajuan_options'    => $jenisAjuan,
            'syarat_dokumen_options' => $syaratDokumen,
            'uploaded_dokumen'       => $uploadedDokumen,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        // $request->validate([
        //     'jenis_ajuan' => 'required|exists:etam_hi_pp_jenisajuan,id',
        //     'nomor'       => 'nullable|string|max:255',
        //     'tanggal'     => 'nullable|date',
        // ]);
        $request->validate([
            'jenis_ajuan' => 'required|exists:etam_hi_pp_jenisajuan,id',
            'nomor'       => 'nullable|string|max:255',
            'tanggal'     => 'nullable|date',
            'link_gdrive_dokumen8' => 'nullable|string|url:http,https',
            'dokumen'     => 'nullable|array',
            'dokumen.*'   => 'nullable|file|mimes:pdf|max:1024', // max 1024 KB = 1 MB
        ], [
            'link_gdrive_dokumen8.url' => 'Link dokumen harus berupa URL yang valid dengan http:// atau https://.',
            'dokumen.*.mimes' => 'Dokumen harus berformat PDF.',
            'dokumen.*.max'   => 'Ukuran dokumen maksimal 1 MB.',
            'dokumen.*.file'  => 'Dokumen tidak valid.',
        ]);

        DB::beginTransaction();
        try {
            $ajuan = EtamHiPpAjuan::where('created_by', auth()->id())->lockForUpdate()->findOrFail($id);
            if (!$this->canEdit($ajuan)) {
                DB::rollBack();
                return response()->json(['status' => false, 'message' => 'Pengajuan tidak dapat diedit pada status ini.'], 409);
            }

            $ajuan->update([
                'jenis_ajuan'                     => $request->jenis_ajuan,
                // 'surat_keputusan_izin_usaha'      => $request->surat_keputusan_izin_usaha,
                'nomor'                           => $request->nomor,
                'tanggal'                         => $request->tanggal,
                'nama_serikat_pekerja'            => $request->nama_serikat_pekerja,
                'nomor_peserta_bpjs'              => $request->nomor_peserta_bpjs,
                'jumlah_pekerja_pusat'            => $request->jumlah_pekerja_pusat ?? 0,
                'jumlah_pekerja_cabang'           => $request->jumlah_pekerja_cabang ?? 0,
                'upah_pekerja_bulanan_min'        => $request->upah_pekerja_bulanan_min,
                'upah_pekerja_bulanan_max'        => $request->upah_pekerja_bulanan_max,
                'upah_pekerja_harian_min'         => $request->upah_pekerja_harian_min,
                'upah_pekerja_harian_max'         => $request->upah_pekerja_harian_max,
                'sistem_hub_kerja_tertentu'       => $request->sistem_hub_kerja_tertentu ?? 0,
                'sistem_hub_kerja_tidak_tertentu' => $request->sistem_hub_kerja_tidak_tertentu ?? 0,
                'link_gdrive_dokumen8'            => $request->input('link_gdrive_dokumen8', $ajuan->link_gdrive_dokumen8),
            ]);

            // Update file dokumen (kalau ada file baru)
            if ($request->hasFile('dokumen')) {
                foreach ($request->file('dokumen') as $syaratId => $file) {
                    if ($file && $file->isValid()) {

                        // Hapus file lama (opsional)
                        $old = EtamHiPpDokunggahpenyedia::where('ajuan_id', $ajuan->id)
                            ->where('syaratdokumen_id', $syaratId)
                            ->first();

                        if ($old && Storage::disk('public')->exists($old->path_dokumen)) {
                            Storage::disk('public')->delete($old->path_dokumen);
                            $old->forceDelete();
                        }

                        // $path = $file->store('hi/pp/dokumen', 'public');
                        $path = $file->store(upload_path_pp('dokumen', $ajuan->created_at ?? now()), 'public');

                        EtamHiPpDokunggahpenyedia::create([
                            'ajuan_id'         => $ajuan->id,
                            'syaratdokumen_id' => $syaratId,
                            'path_dokumen'     => $path,
                            'created_by'       => auth()->id(),
                        ]);
                    }
                }
            }

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Pengajuan berhasil diperbarui.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                throw $e;
            }
            return response()->json([
                'status'  => false,
                'message' => 'Gagal memperbarui: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function revisiForm($id)
    {
        $ajuan = EtamHiPpAjuan::with([
            'syaratDokumen', // relasi ke EtamHiPpDokunggahpenyedia
        ])->where('created_by', auth()->id())->findOrFail($id);
        abort_unless((int) $ajuan->verifikasi_admin === 2, 409, 'Pengajuan belum dikembalikan oleh Admin kepada perusahaan.');

        $jenisAjuan    = EtamHiPpJenisajuan::orderBy('id')->get();
        // $syaratDokumen = EtamHiPpSyaratdokumen::orderBy('id')->get();
        $syaratDokumen = EtamHiPpSyaratdokumen::where('id', '!=', 8)->orderBy('id', 'asc')->get();

        // Map dokumen yang sudah diunggah: [syaratdokumen_id => path_dokumen]
        $uploadedDokumen = $ajuan->syaratDokumen
            ->pluck('path_dokumen', 'syaratdokumen_id')
            ->toArray();

        return view('backend.hi.pp.penyedia.revisi', compact(
            'ajuan',
            'jenisAjuan',
            'syaratDokumen',
            'uploadedDokumen'
        ));
    }

    public function updateRevisi(Request $request, $id)
    {
        $request->validate([
            'jenis_ajuan' => 'required|exists:etam_hi_pp_jenisajuan,id',
            'nomor'       => 'nullable|string|max:255',
            'tanggal'     => 'nullable|date',
            'link_gdrive_dokumen8' => 'nullable|string|url:http,https',
            'dokumen'     => 'nullable|array',
            'dokumen.*'   => 'nullable|file|mimes:pdf|max:1024', // max 1024 KB = 1 MB
        ], [
            'link_gdrive_dokumen8.url' => 'Link dokumen harus berupa URL yang valid dengan http:// atau https://.',
            'dokumen.*.mimes' => 'Dokumen harus berformat PDF.',
            'dokumen.*.max'   => 'Ukuran dokumen maksimal 1 MB.',
            'dokumen.*.file'  => 'Dokumen tidak valid.',
        ]);


        DB::beginTransaction();
        try {
            $ajuan = EtamHiPpAjuan::where('created_by', auth()->id())->lockForUpdate()->findOrFail($id);
            if ((int) $ajuan->verifikasi_admin !== 2) {
                DB::rollBack();
                return response()->json(['status' => false, 'message' => 'Pengajuan belum dikembalikan oleh Admin kepada perusahaan.'], 409);
            }

            if ($ajuan->revisiPerusahaanKedaluwarsa()) {
                DB::rollBack();
                return response()->json([
                    'status' => false,
                    'message' => 'Batas waktu revisi telah berakhir pada ' . $ajuan->batasRevisiPerusahaan()->format('d-m-Y') . '. Anda tidak dapat mengirim revisi. Silakan ajukan ulang.',
                ]);
            }

            $batasRevisiSebelumnya = $ajuan->batasRevisiPerusahaan()?->format('Y-m-d');
            $data = [
                'jenis_ajuan'                     => $request->jenis_ajuan,
                // 'surat_keputusan_izin_usaha'      => $request->surat_keputusan_izin_usaha,
                'nomor'                           => $request->nomor,
                'tanggal'                         => $request->tanggal,
                'nama_serikat_pekerja'            => $request->nama_serikat_pekerja,
                'nomor_peserta_bpjs'              => $request->nomor_peserta_bpjs,
                'jumlah_pekerja_pusat'            => $request->jumlah_pekerja_pusat ?? 0,
                'jumlah_pekerja_cabang'           => $request->jumlah_pekerja_cabang ?? 0,
                'upah_pekerja_bulanan_min'        => $request->upah_pekerja_bulanan_min,
                'upah_pekerja_bulanan_max'        => $request->upah_pekerja_bulanan_max,
                'upah_pekerja_harian_min'         => $request->upah_pekerja_harian_min,
                'upah_pekerja_harian_max'         => $request->upah_pekerja_harian_max,
                'sistem_hub_kerja_tertentu'       => $request->sistem_hub_kerja_tertentu ?? 0,
                'sistem_hub_kerja_tidak_tertentu' => $request->sistem_hub_kerja_tidak_tertentu ?? 0,
                'link_gdrive_dokumen8'            => $request->input('link_gdrive_dokumen8', $ajuan->link_gdrive_dokumen8),
                'verifikasi_admin'                => 0,
                'batas_revisi_perusahaan'         => null,
                'batas_revisi'                    => null,
                // 'verifikasi_kasi'                => 0,
                // 'keterangan_revisi_admin'         => null, // reset keterangan lama (opsional)
            ];
            if ($ajuan->verifikasi_kabid !== null) {
                $data['verifikasi_kasi'] = 0;
                $data['verifikasi_kabid'] = 0;
            }
            $ajuan->update($data);

            // Update file dokumen (kalau ada file baru)
            if ($request->hasFile('dokumen')) {
                foreach ($request->file('dokumen') as $syaratId => $file) {
                    if ($file && $file->isValid()) {

                        // Hapus file lama (opsional)
                        $old = EtamHiPpDokunggahpenyedia::where('ajuan_id', $ajuan->id)
                            ->where('syaratdokumen_id', $syaratId)
                            ->first();

                        if ($old && Storage::disk('public')->exists($old->path_dokumen)) {
                            Storage::disk('public')->delete($old->path_dokumen);
                            $old->forceDelete();
                        }

                        // $path = $file->store('hi/pp/dokumen', 'public');
                        $path = $file->store(upload_path_pp('dokumen', $ajuan->created_at ?? now()), 'public');

                        EtamHiPpDokunggahpenyedia::create([
                            'ajuan_id'         => $ajuan->id,
                            'syaratdokumen_id' => $syaratId,
                            'path_dokumen'     => $path,
                            'created_by'       => auth()->id(),
                        ]);
                    }
                }
            }

            PpLogService::log(
                $ajuan->id,
                EtamHiPpLog::ACTION_SUBMIT_REVISI,
                'Perusahaan mengirim perbaikan revisi',
                [
                    'batas_revisi' => $batasRevisiSebelumnya,
                    'file_diubah'  => $request->hasFile('dokumen') ? array_keys($request->file('dokumen')) : [],
                ]
            );

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Pengajuan berhasil diperbarui.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                throw $e;
            }
            return response()->json([
                'status'  => false,
                'message' => 'Gagal memperbarui: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $ajuan = EtamHiPpAjuan::where('created_by', auth()->id())->lockForUpdate()->findOrFail($id);
            if (!$this->canEdit($ajuan)) {
                DB::rollBack();
                return response()->json(['status' => false, 'message' => 'Pengajuan tidak dapat dihapus pada status ini.'], 409);
            }

            // Soft delete ajuan
            $ajuan->deleted_by = auth()->id();
            $ajuan->save();
            $ajuan->delete(); // soft delete

            // Soft delete dokumen terkait (opsional)
            EtamHiPpDokunggahpenyedia::where('ajuan_id', $ajuan->id)->delete();

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Pengajuan berhasil dihapus.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                throw $e;
            }
            return response()->json([
                'status'  => false,
                'message' => 'Gagal menghapus: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Helper label untuk kolom verifikasi.
     * 0 menunggu, 1 acc, 2 revisi
     */
    private function canEdit(EtamHiPpAjuan $ajuan): bool
    {
        return (int) $ajuan->verifikasi_admin === 0
            && (int) $ajuan->verifikasi_kasi === 0
            && ($ajuan->verifikasi_kabid === null || (int) $ajuan->verifikasi_kabid === 0);
    }

    private function labelVerifikasi($val)
    {
        switch ((int) $val) {
            case 8:
                return '<span class="badge bg-primary">Selesai</span>';
            case 1:
                return '<span class="badge bg-success">ACC</span>';
            case 2:
                return '<span class="badge bg-warning">Revisi</span>';
            default:
                return '<span class="badge bg-secondary">Menunggu</span>';
        }
    }
}
