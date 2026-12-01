<?php

namespace App\Http\Controllers\Api\Integrasi;

use App\Http\Controllers\Controller;
use App\Models\BLK\EtamBlkPelatihan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class PelatihanController extends Controller
{
    public function publik(Request $request)
    {
        try {
            $items = $this->baseQuery($request)
                ->limit(10)
                ->get();

            return response()->json([
                'status' => true,
                'message' => 'Berhasil get data pelatihan BLK publik (maks 10)',
                'data' => $items->map(fn (EtamBlkPelatihan $item) => $this->formatPelatihan($item)),
            ]);
        } catch (\Throwable $e) {
            Log::error('API integrasi pelatihan publik: '.$e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Gagal get data pelatihan',
                'data' => null,
            ], 500);
        }
    }

    public function index(Request $request)
    {
        try {
            $idIntegration = $request->attributes->get('id_integration');
            $perPage = min(max((int) $request->input('per_page', 10), 1), 50);

            $paginator = $this->baseQuery($request)->paginate($perPage);

            $data = collect($paginator->items())->map(fn (EtamBlkPelatihan $item) => $this->formatPelatihan($item));

            return response()->json([
                'status' => true,
                'message' => 'Berhasil get data pelatihan BLK',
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
            Log::error('API integrasi pelatihan list: '.$e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Gagal get data pelatihan',
                'data' => null,
            ], 500);
        }
    }

    private function baseQuery(Request $request)
    {
        return EtamBlkPelatihan::query()
            ->with(['blk.kabkota'])
            ->whereNull('deleted_at')
            ->where('status', EtamBlkPelatihan::STATUS_AKTIF)
            ->when(
                $request->filled('pelatihan_untuk'),
                fn ($q) => $q->where('pelatihan_untuk', (int) $request->pelatihan_untuk),
                fn ($q) => $q->where('pelatihan_untuk', EtamBlkPelatihan::UNTUK_PENCARI)
            )
            ->when($request->filled('nama_pelatihan'), function ($q) use ($request) {
                $q->where('nama_pelatihan', 'like', '%'.$request->nama_pelatihan.'%');
            })
            ->when($request->filled('blk_id'), fn ($q) => $q->where('blk_id', $request->blk_id))
            ->when($request->filled('kabkota_id'), function ($q) use ($request) {
                $q->whereHas('blk', fn ($blk) => $blk->where('kabkota_id', $request->kabkota_id));
            })
            ->orderByDesc('tanggal_pendaftaran');
    }

    private function formatPelatihan(EtamBlkPelatihan $item): array
    {
        $baseUrl = rtrim(config('app.url'), '/');
        $posterUrl = null;
        if (filled($item->poster) && Storage::disk('public')->exists($item->poster)) {
            $posterUrl = $baseUrl.'/storage/'.$item->poster;
        }

        return [
            'id' => $item->id,
            'nama_pelatihan' => $item->nama_pelatihan,
            'blk_id' => $item->blk_id,
            'nama_blk' => optional($item->blk)->nama_lembaga,
            'kabkota_id' => optional($item->blk)->kabkota_id,
            'kabkota' => optional(optional($item->blk)->kabkota)->name,
            'pelatihan_untuk' => (int) $item->pelatihan_untuk,
            'pelatihan_untuk_label' => EtamBlkPelatihan::untukLabels()[(int) $item->pelatihan_untuk] ?? null,
            'tipe_pelatihan' => (int) $item->tipe_pelatihan,
            'tipe_pelatihan_label' => EtamBlkPelatihan::tipeLabels()[(int) $item->tipe_pelatihan] ?? null,
            'sumber_pembiayaan' => (int) $item->sumber_pembiayaan,
            'sumber_pembiayaan_label' => EtamBlkPelatihan::pembiayaanLabels()[(int) $item->sumber_pembiayaan] ?? null,
            'tanggal_pendaftaran' => optional($item->tanggal_pendaftaran)?->toDateString(),
            'tanggal_pendaftaran_selesai' => optional($item->tanggal_pendaftaran_selesai)?->toDateString(),
            'tanggal_pelaksanaan' => optional($item->tanggal_pelaksanaan)?->toDateString(),
            'tanggal_pelaksanaan_selesai' => optional($item->tanggal_pelaksanaan_selesai)?->toDateString(),
            'deskripsi' => $item->deskripsi,
            'poster_url' => $posterUrl,
            'status' => (int) $item->status,
            'status_label' => EtamBlkPelatihan::statusLabels()[(int) $item->status] ?? null,
            'url_detail' => $baseUrl.'/depan/pelatihan/'.encode_url($item->id),
        ];
    }
}
