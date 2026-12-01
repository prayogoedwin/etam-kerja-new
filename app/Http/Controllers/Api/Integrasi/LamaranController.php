<?php

namespace App\Http\Controllers\Api\Integrasi;

use App\Http\Controllers\Controller;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\UserPencari;
use App\Models\UserPenyedia;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class LamaranController extends Controller
{
    public function index(Request $request)
    {
        $idIntegration = $request->attributes->get('id_integration');

        $validator = Validator::make($request->all(), [
            'user_id' => 'nullable|integer',
            'lowongan_id' => 'nullable|integer',
            'progres_id' => 'nullable|integer|in:1,2,3,4,5',
            'per_page' => 'nullable|integer|min:1|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
                'data' => null,
            ], 422);
        }

        if (! $request->filled('user_id') && ! $request->filled('lowongan_id')) {
            return response()->json([
                'status' => false,
                'message' => 'Minimal salah satu parameter: user_id (perusahaan) atau lowongan_id',
                'data' => null,
            ], 422);
        }

        try {
            $allowedUserIds = $this->allowedPenyediaUserIds($idIntegration, $request->input('user_id'));
            if ($allowedUserIds->isEmpty()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Perusahaan tidak ditemukan untuk integrasi ini',
                    'data' => null,
                ], 404);
            }

            $lowonganIds = Lowongan::query()
                ->whereNull('deleted_at')
                ->whereIn('posted_by', $allowedUserIds)
                ->when($request->filled('lowongan_id'), fn ($q) => $q->where('id', $request->lowongan_id))
                ->pluck('id');

            if ($lowonganIds->isEmpty()) {
                return response()->json([
                    'status' => true,
                    'message' => 'Tidak ada lamaran',
                    'id_integration' => $idIntegration,
                    'data' => [],
                    'meta' => [
                        'current_page' => 1,
                        'per_page' => (int) $request->input('per_page', 10),
                        'total' => 0,
                        'last_page' => 1,
                    ],
                ]);
            }

            $perPage = min(max((int) $request->input('per_page', 10), 1), 50);
            $query = Lamaran::query()
                ->with([
                    'user:id,name,email,whatsapp',
                    'lowongan:id,judul_lowongan,posted_by,kabkota_id',
                ])
                ->whereNull('deleted_at')
                ->whereIn('lowongan_id', $lowonganIds)
                ->orderByDesc('id');

            if ($request->filled('progres_id')) {
                $query->where('progres_id', $request->progres_id);
            }

            $paginator = $query->paginate($perPage);
            $progresMap = DB::table('etam_progres')
                ->where('modul', 'lamaran')
                ->pluck('name', 'kode');

            $data = collect($paginator->items())->map(function (Lamaran $item) use ($progresMap) {
                $pencari = UserPencari::query()
                    ->where('user_id', $item->pencari_id)
                    ->whereNull('deleted_at')
                    ->first(['id', 'user_id', 'ktp', 'name', 'gender']);

                return [
                    'id' => $item->id,
                    'lowongan_id' => $item->lowongan_id,
                    'judul_lowongan' => optional($item->lowongan)->judul_lowongan,
                    'pencari_user_id' => $item->pencari_id,
                    'pencari_nama' => $pencari->name ?? optional($item->user)->name,
                    'pencari_nik' => $pencari->ktp ?? null,
                    'pencari_email' => optional($item->user)->email,
                    'pencari_whatsapp' => optional($item->user)->whatsapp,
                    'progres_id' => (int) $item->progres_id,
                    'progres_nama' => $progresMap[(string) $item->progres_id] ?? $progresMap[$item->progres_id] ?? null,
                    'keterangan' => $item->keterangan,
                    'created_at' => optional($item->created_at)?->toDateTimeString(),
                ];
            });

            return response()->json([
                'status' => true,
                'message' => 'Berhasil get data lamaran',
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
            Log::error('API list lamaran: '.$e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Gagal get data lamaran',
                'data' => null,
            ], 500);
        }
    }

    public function updateStatus(Request $request, int $id)
    {
        $idIntegration = $request->attributes->get('id_integration');

        $validator = Validator::make($request->all(), [
            'progres_id' => 'required|integer|in:1,2,3,4,5',
            'keterangan' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
                'data' => null,
            ], 422);
        }

        $allowedUserIds = $this->allowedPenyediaUserIds($idIntegration);
        if ($allowedUserIds->isEmpty()) {
            return response()->json([
                'status' => false,
                'message' => 'Tidak ada perusahaan untuk integrasi ini',
                'data' => null,
            ], 404);
        }

        $lamaran = Lamaran::query()
            ->with('lowongan:id,posted_by,judul_lowongan')
            ->whereNull('deleted_at')
            ->whereKey($id)
            ->first();

        if (! $lamaran || ! $lamaran->lowongan || ! $allowedUserIds->contains((int) $lamaran->lowongan->posted_by)) {
            return response()->json([
                'status' => false,
                'message' => 'Lamaran tidak ditemukan / tidak berhak diakses',
                'data' => null,
            ], 404);
        }

        DB::beginTransaction();
        try {
            $lamaran->update([
                'progres_id' => (int) $request->progres_id,
                'keterangan' => $request->keterangan,
            ]);

            if ((int) $request->progres_id === 3) {
                UserPencari::where('user_id', $lamaran->pencari_id)->update(['is_diterima' => 1]);
            }

            DB::commit();

            $progresNama = DB::table('etam_progres')
                ->where('modul', 'lamaran')
                ->where('kode', $request->progres_id)
                ->value('name');

            return response()->json([
                'status' => true,
                'message' => 'Status lamaran berhasil diperbarui',
                'data' => [
                    'id' => $lamaran->id,
                    'lowongan_id' => $lamaran->lowongan_id,
                    'progres_id' => (int) $lamaran->progres_id,
                    'progres_nama' => $progresNama,
                    'keterangan' => $lamaran->keterangan,
                ],
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('API update status lamaran: '.$e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Gagal update status lamaran',
                'data' => null,
            ], 500);
        }
    }

    /**
     * @return Collection<int, int>
     */
    private function allowedPenyediaUserIds(int $idIntegration, mixed $userId = null)
    {
        $query = UserPenyedia::query()
            ->whereNull('deleted_at')
            ->where('id_integration', $idIntegration);

        if ($userId !== null && $userId !== '') {
            $query->where('user_id', (int) $userId);
        }

        return $query->pluck('user_id')->map(fn ($id) => (int) $id);
    }
}
