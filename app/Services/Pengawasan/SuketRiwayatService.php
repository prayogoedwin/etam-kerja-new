<?php

namespace App\Services\Pengawasan;

use App\Models\Pengawasan\Pjk3\EtamPjk3Suket;
use App\Models\Pengawasan\Pjk3\EtamPjk3SuketRiwayat;
use Illuminate\Support\Facades\Auth;

class SuketRiwayatService
{
    /**
     * @param  array<string, mixed>|null  $meta
     */
    public function catat(
        EtamPjk3Suket $suket,
        string $aksi,
        ?int $dariStatus,
        ?int $keStatus,
        ?string $catatan = null,
        ?int $userId = null,
        ?array $meta = null,
    ): EtamPjk3SuketRiwayat {
        return EtamPjk3SuketRiwayat::query()->create([
            'suket_id' => $suket->id,
            'aksi' => $aksi,
            'dari_status' => $dariStatus,
            'ke_status' => $keStatus,
            'catatan' => $catatan,
            'user_id' => $userId ?? Auth::id(),
            'meta' => $meta,
        ]);
    }
}
