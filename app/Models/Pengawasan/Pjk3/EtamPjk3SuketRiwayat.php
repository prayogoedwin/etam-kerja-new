<?php

namespace App\Models\Pengawasan\Pjk3;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EtamPjk3SuketRiwayat extends Model
{
    protected $table = 'etam_pjk3_suket_riwayat';

    protected $guarded = [];

    protected $casts = [
        'meta' => 'array',
        'dari_status' => 'integer',
        'ke_status' => 'integer',
    ];

    public const AKSI_DIAJUKAN = 'diajukan';

    public const AKSI_DISPOSISI = 'disposisi';

    public const AKSI_GANTI_PENGAWAS = 'ganti_pengawas';

    public const AKSI_ANALISIS = 'analisis';

    public const AKSI_TTE_PENGAWAS = 'tte_pengawas';

    public const AKSI_AJUKAN_KASI = 'ajukan_kasi';

    public const AKSI_AJUKAN_KABID = 'ajukan_kabid';

    public const AKSI_ACC_KABID = 'acc_kabid';

    public const AKSI_TTE_KADIS = 'tte_kadis';

    public static function aksiLabels(): array
    {
        return [
            self::AKSI_DIAJUKAN => 'Pengajuan masuk',
            self::AKSI_DISPOSISI => 'Disposisi ke pengawas',
            self::AKSI_GANTI_PENGAWAS => 'Ganti pengawas',
            self::AKSI_ANALISIS => 'LHA diisi pengawas',
            self::AKSI_TTE_PENGAWAS => 'TTE pengawas selesai',
            self::AKSI_AJUKAN_KASI => 'Diajukan ke Kasi',
            self::AKSI_AJUKAN_KABID => 'Diajukan ke Kabid',
            self::AKSI_ACC_KABID => 'ACC Kabid',
            self::AKSI_TTE_KADIS => 'TTE Kepala Dinas selesai',
        ];
    }

    public function aksiLabel(): string
    {
        return self::aksiLabels()[$this->aksi] ?? (string) $this->aksi;
    }

    public function suket(): BelongsTo
    {
        return $this->belongsTo(EtamPjk3Suket::class, 'suket_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
