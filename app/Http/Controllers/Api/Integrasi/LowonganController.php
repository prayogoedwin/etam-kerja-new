<?php

namespace App\Http\Controllers\Api\Integrasi;

use App\Http\Controllers\Controller;
use App\Models\Lowongan;
use App\Models\UserPenyedia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class LowonganController extends Controller
{
    public function publik(Request $request)
    {
        try {
            $query = Lowongan::with(['pendidikan', 'kabkota', 'userPenyedia', 'jabatan'])
                ->where('status_id', 1)
                ->whereNull('deleted_at')
                ->orderByDesc('tanggal_start')
                ->limit(10);

            if ($request->filled('kabkota_id')) {
                $query->where('kabkota_id', $request->kabkota_id);
            }

            $items = $query->get();

            $data = $items->map(fn ($item) => $this->formatLowongan($item));

            return response()->json([
                'status' => true,
                'message' => 'Berhasil get data lowongan publik (maks 10)',
                'data' => $data,
            ]);
        } catch (\Throwable $e) {
            Log::error('API integrasi lowongan publik: '.$e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Gagal get data lowongan',
                'data' => null,
            ], 500);
        }
    }

    public function internal(Request $request)
    {
        try {
            $idIntegration = $request->attributes->get('id_integration');
            $perPage = min(max((int) $request->input('per_page', 10), 1), 50);

            $query = Lowongan::with(['pendidikan', 'kabkota', 'userPenyedia', 'jabatan'])
                ->where('status_id', 1)
                ->whereNull('deleted_at')
                ->orderByDesc('tanggal_start');

            if ($request->filled('kabkota_id')) {
                $query->where('kabkota_id', $request->kabkota_id);
            }

            if ($request->filled('judul')) {
                $query->where('judul_lowongan', 'like', '%'.$request->judul.'%');
            }

            $paginator = $query->paginate($perPage);

            $data = collect($paginator->items())->map(fn ($item) => $this->formatLowongan($item));

            return response()->json([
                'status' => true,
                'message' => 'Berhasil get data lowongan internal',
                'id_integration' => $idIntegration,
                'data' => $data,
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'last_page' => $paginator->lastPage(),
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('API integrasi lowongan internal: '.$e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Gagal get data lowongan',
                'data' => null,
            ], 500);
        }
    }

    public function store(Request $request)
    {
        $idIntegration = $request->attributes->get('id_integration');

        $validator = Validator::make($request->all(), [
            'user_id' => 'required|integer',
            'judul_lowongan' => 'required|string|max:255',
            'jabatan_id' => 'required|integer',
            'sektor_id' => 'required|integer',
            'tanggal_start' => 'required|date',
            'tanggal_end' => 'required|date|after_or_equal:tanggal_start',
            'kabkota_id' => 'required|integer',
            'lokasi_penempatan_text' => 'required|string|max:255',
            'kisaran_gaji' => 'required|integer|min:0',
            'kisaran_gaji_akhir' => 'nullable|integer|min:0',
            'jumlah_pria' => 'required|integer|min:0',
            'jumlah_wanita' => 'required|integer|min:0',
            'deskripsi' => 'required|string',
            'pendidikan_id' => 'required|integer',
            'jurusan_id' => 'required|integer',
            'marital_id' => 'required|string|max:5',
            'tipe_lowongan' => 'nullable|integer|in:0,1,2,3',
            'is_lowongan_disabilitas' => 'nullable|integer|in:0,1',
            'lingkup_lowongan' => 'nullable|integer|in:0,1,2',
            'status_id' => 'nullable|integer|in:0,1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
                'data' => null,
            ], 422);
        }

        $penyedia = UserPenyedia::query()
            ->whereNull('deleted_at')
            ->where('id_integration', $idIntegration)
            ->where('user_id', $request->user_id)
            ->first();

        if (! $penyedia) {
            return response()->json([
                'status' => false,
                'message' => 'Perusahaan tidak ditemukan untuk integrasi ini',
                'data' => null,
            ], 404);
        }

        DB::beginTransaction();
        try {
            $lowongan = Lowongan::create([
                'jabatan_id' => $request->jabatan_id,
                'sektor_id' => $request->sektor_id,
                'tanggal_start' => $request->tanggal_start,
                'tanggal_end' => $request->tanggal_end,
                'judul_lowongan' => $request->judul_lowongan,
                'kabkota_id' => $request->kabkota_id,
                'lokasi_penempatan_text' => $request->lokasi_penempatan_text,
                'kisaran_gaji' => $request->kisaran_gaji,
                'kisaran_gaji_akhir' => $request->kisaran_gaji_akhir,
                'jumlah_pria' => $request->jumlah_pria,
                'jumlah_wanita' => $request->jumlah_wanita,
                'deskripsi' => $request->deskripsi,
                'pendidikan_id' => $request->pendidikan_id,
                'jurusan_id' => $request->jurusan_id,
                'marital_id' => $request->marital_id,
                'tipe_lowongan' => (int) $request->input('tipe_lowongan', 0),
                'is_lowongan_disabilitas' => (int) $request->input('is_lowongan_disabilitas', 0),
                'lingkup_lowongan' => (int) $request->input('lingkup_lowongan', Lowongan::LINGKUP_KABKOTA),
                'status_id' => (int) $request->input('status_id', 0),
                'posted_by' => $penyedia->user_id,
                'id_integration' => $idIntegration,
            ]);

            DB::commit();

            $lowongan->load(['pendidikan', 'kabkota', 'userPenyedia', 'jabatan']);

            return response()->json([
                'status' => true,
                'message' => 'Berhasil input lowongan',
                'id_integration' => $idIntegration,
                'data' => $this->formatLowongan($lowongan) + [
                    'status_id' => (int) $lowongan->status_id,
                    'user_id' => (int) $lowongan->posted_by,
                ],
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('API store lowongan: '.$e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Gagal input lowongan',
                'data' => null,
            ], 500);
        }
    }

    private function formatLowongan(Lowongan $item): array
    {
        $baseUrl = rtrim(config('app.url'), '/');
        $logo = optional($item->userPenyedia)->foto
            ? $baseUrl.'/storage/'.$item->userPenyedia->foto
            : $baseUrl.'/assets/etam_be/images/user/avatar-x.png';

        return [
            'id' => $item->id,
            'judul_lowongan' => $item->judul_lowongan,
            'jabatan' => optional($item->jabatan)->nama,
            'pendidikan' => optional($item->pendidikan)->name,
            'kabkota' => optional($item->kabkota)->name,
            'nama_perusahaan' => optional($item->userPenyedia)->name ?? $item->nama_perusahaan_bybkk,
            'logo_perusahaan' => $logo,
            'lokasi_penempatan' => $item->lokasi_penempatan_text,
            'tanggal_buka' => $item->tanggal_start,
            'tanggal_tutup' => $item->tanggal_end,
            'kisaran_gaji_mulai' => $item->kisaran_gaji,
            'kisaran_gaji_sampai' => $item->kisaran_gaji_akhir,
            'kebutuhan_pria' => $item->jumlah_pria,
            'kebutuhan_wanita' => $item->jumlah_wanita,
            'deskripsi' => $item->deskripsi,
            'is_lowongan_disabilitas' => $item->is_lowongan_disabilitas,
            'url_redirect' => $baseUrl.'/depan/lowongan-detail/'.encode_url($item->id),
        ];
    }
}
