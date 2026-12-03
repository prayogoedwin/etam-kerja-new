<?php

namespace App\Http\Controllers\HI\PP;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;
use App\Models\HI\PP\EtamHiPpAjuan;
use App\Models\HI\PP\EtamHiPpSyaratdokumen;
use Illuminate\Support\Facades\Storage;
use App\Services\HI\PP\PpLogService;
use App\Models\HI\PP\EtamHiPpLog;

class KasiBidangPpController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            // SoftDeletes otomatis menambahkan WHERE deleted_at IS NULL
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
                    'created_at'
                )
                ->with(['jenisAjuan:id,nama'])
                ->where('verifikasi_admin', 1) // hanya yang sudah ACC admin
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
                    return $this->labelVerifikasi($data->verifikasi_admin);
                })
                ->addColumn('status_kasi', function ($data) {
                    if ($data->revisiPerusahaanKedaluwarsa()) {
                        return '<span class="badge bg-danger">Berhenti/Kedaluwarsa</span>';
                    }
                    return $this->labelVerifikasi($data->verifikasi_kasi);
                })
                ->addColumn('status_kabid', function ($data) {
                    return $data->verifikasi_kabid === null
                        ? '<span class="badge bg-light text-dark">Ajuan lama</span>'
                        : $this->labelVerifikasi($data->verifikasi_kabid);
                })
                ->addColumn('options', function ($data) {
                    $detailUrl = route('hi.pp.kasibidang.detail', $data->id);
                    return '<a href="' . $detailUrl . '" class="btn btn-info btn-sm">Detail</a>';
                })
                ->rawColumns(['options', 'status_admin', 'status_kasi', 'status_kabid'])
                ->make(true);
        }

        return view('backend.hi.pp.kasibidang.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Halaman detail pengajuan (read-only) + tombol verifikasi.
     */
    public function detail($id)
    {
        $ajuan = EtamHiPpAjuan::with([
            'jenisAjuan:id,nama',
            'syaratDokumen.syaratDokumen:id,nama',
        ])
        ->where('verifikasi_admin', 1) // pastikan hanya ajuan yang sudah ACC admin
        ->findOrFail($id);

        $syaratDokumen = EtamHiPpSyaratdokumen::where('id', '!=', 8)
            ->orderBy('id', 'asc')
            ->get();

        $uploadedDokumen = $ajuan->syaratDokumen
            ->pluck('path_dokumen', 'syaratdokumen_id')
            ->toArray();

        return view('backend.hi.pp.kasibidang.detail', compact(
            'ajuan',
            'syaratDokumen',
            'uploadedDokumen'
        ));
    }

    /**
     * Form verifikasi kasi.
     */
    public function formVerifikasi($id)
    {
        $ajuan = EtamHiPpAjuan::with(['jenisAjuan:id,nama'])
            ->where('verifikasi_admin', 1)
            ->findOrFail($id);

        abort_unless($this->canVerify($ajuan), 409, 'Pengajuan tidak sedang menunggu verifikasi Kasi.');

        return view('backend.hi.pp.kasibidang.verifikasi', compact('ajuan'));
    }

    /**
     * Proses verifikasi kasi.
     * - type = 'acc'    → verifikasi_kasi = 1
     * - type = 'revisi' → verifikasi_kasi = 2 + keterangan_revisi_kasi + batas_revisi
     */
    public function submitVerifikasi(Request $request, $id)
    {
        if (is_string($request->input('keterangan'))) {
            $request->merge(['keterangan' => trim($request->input('keterangan'))]);
        }

        EtamHiPpAjuan::where('verifikasi_admin', 1)->findOrFail($id);
        $request->validate([
            'type'         => 'required|in:acc,revisi',
            // 'keterangan'   => 'required_if:type,revisi|nullable|string|max:255',
            'keterangan'   => 'required_if:type,revisi|nullable|string',
            'batas_revisi' => 'exclude_unless:type,revisi|required|date|after_or_equal:today',
            'dok_revisi_kasi'       => 'nullable|file|mimes:pdf|max:1024',
        ], [
            'type.required'              => 'Pilih jenis verifikasi.',
            'type.in'                    => 'Jenis verifikasi tidak valid.',
            'keterangan.required_if'     => 'Keterangan wajib diisi jika melakukan revisi.',
            // 'keterangan.max'             => 'Keterangan maksimal 255 karakter.',
            'batas_revisi.required'      => 'Batas revisi wajib diisi jika melakukan revisi.',
            'batas_revisi.date'          => 'Batas revisi harus berupa tanggal yang valid.',
            'batas_revisi.after_or_equal'=> 'Batas revisi tidak boleh sebelum hari ini.',
            'dok_revisi_kasi.mimes'      => 'Dokumen revisi harus berformat PDF.',
            'dok_revisi_kasi.max'        => 'Ukuran dokumen revisi maksimal 1 MB.',
        ]);

        DB::beginTransaction();
        try {
            $ajuan = EtamHiPpAjuan::lockForUpdate()->findOrFail($id);
            if ((int) $ajuan->verifikasi_admin !== 1 || !$this->canVerify($ajuan)) {
                DB::rollBack();
                return response()->json(['status' => false, 'message' => 'Pengajuan tidak sedang menunggu verifikasi Kasi.'], 409);
            }

            $data = [
                'verifikasi_kasi'    => $request->type === 'acc' ? 1 : 2,
                'verifikasi_kasi_by' => auth()->id(),
                'verifikasi_kasi_at' => now(),
            ];

            if ($request->type === 'revisi') {
                $data['keterangan_revisi_kasi'] = $request->keterangan;
                $data['batas_revisi_perusahaan'] = $request->batas_revisi;

                if ($request->hasFile('dok_revisi_kasi')) {
                    if ($ajuan->dok_revisi_kasi && Storage::disk('public')->exists($ajuan->dok_revisi_kasi)) {
                        Storage::disk('public')->delete($ajuan->dok_revisi_kasi);
                    }

                    // $path = $request->file('dok_revisi_kasi')->store('hi/pp/revisi/kasi', 'public');
                    $path = $request->file('dok_revisi_kasi')->store(upload_path_pp('revisi'), 'public');
                    $data['dok_revisi_kasi'] = $path;
                }

                PpLogService::log(
                    $ajuan->id,
                    EtamHiPpLog::ACTION_KASI_REVISI,
                    'Kepala Seksi mengembalikan pengajuan untuk revisi',
                    [
                        'keterangan' => $request->keterangan,
                        'batas_revisi_perusahaan' => $request->batas_revisi,
                        'dok_revisi' => $data['dok_revisi_kasi'] ?? null,
                    ]
                );
            } else {
                $data['keterangan_revisi_kasi'] = null;
                $data['batas_revisi']           = null;
                $data['batas_revisi_perusahaan'] = null;
                $data['dok_revisi_kasi']        = null;

                if ($ajuan->verifikasi_kabid !== null) {
                    $data['verifikasi_kabid'] = 0;
                }

                PpLogService::log(
                    $ajuan->id,
                    EtamHiPpLog::ACTION_KASI_ACC,
                    'Kepala Seksi menyetujui pengajuan',
                    []
                );
            }

            $ajuan->update($data);

            DB::commit();

            return response()->json([
                'status'   => true,
                'message'  => $request->type === 'acc'
                                ? 'Pengajuan berhasil di-ACC oleh Kasi.'
                                : 'Pengajuan dikembalikan untuk revisi oleh Kasi.',
                'redirect' => route('hi.pp.kasibidang.index'),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface || $e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                throw $e;
            }
            return response()->json([
                'status'  => false,
                'message' => 'Gagal memproses verifikasi: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

    /**
     * Label status verifikasi.
     * 0 menunggu, 1 acc, 2 revisi
     */
    private function canVerify(EtamHiPpAjuan $ajuan): bool
    {
        if ($ajuan->verifikasi_kabid === null) {
            return true;
        }

        return ((int) $ajuan->verifikasi_kasi === 0 && (int) $ajuan->verifikasi_kabid === 0)
            || ((int) $ajuan->verifikasi_kasi === 1 && (int) $ajuan->verifikasi_kabid === 2);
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
