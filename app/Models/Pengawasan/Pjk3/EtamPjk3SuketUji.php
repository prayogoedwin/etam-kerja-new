<?php

namespace App\Models\Pengawasan\Pjk3;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EtamPjk3SuketUji extends Model
{
    protected $table = 'etam_pjk3_suket_uji';

    protected $guarded = [];

    public const STATUS_MEMENUHI = 'memenuhi';

    public const STATUS_TIDAK_MEMENUHI = 'tidak_memenuhi';

    public const HASIL_LAYAK = 'layak';

    public const HASIL_TIDAK_LAYAK = 'tidak_layak';

    protected $casts = [
        'urutan' => 'integer',
    ];

    public static function statusLabels(): array
    {
        return [
            self::STATUS_MEMENUHI => 'Memenuhi',
            self::STATUS_TIDAK_MEMENUHI => 'Tidak memenuhi',
        ];
    }

    public static function hasilLabels(): array
    {
        return [
            self::HASIL_LAYAK => 'Layak',
            self::HASIL_TIDAK_LAYAK => 'Tidak layak',
        ];
    }

    public function suket(): BelongsTo
    {
        return $this->belongsTo(EtamPjk3Suket::class, 'suket_id');
    }

    public function perangkat(): BelongsTo
    {
        return $this->belongsTo(EtamPjk3SuketPerangkat::class, 'perangkat_id');
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[(string) $this->status] ?? '-';
    }

    public function hasilLabel(): string
    {
        $hasil = (string) $this->hasil;
        if (array_key_exists($hasil, self::hasilLabels())) {
            return self::hasilLabels()[$hasil];
        }

        return $hasil !== '' ? $hasil : '-';
    }
}
