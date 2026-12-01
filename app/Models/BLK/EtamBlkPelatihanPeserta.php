<?php

namespace App\Models\BLK;

use App\Models\UserPencari;
use App\Services\Blk\BlkSertifikatKelulusanService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class EtamBlkPelatihanPeserta extends Model
{
    use SoftDeletes;

    protected $table = 'etam_blk_pelatihan_peserta';

    protected $guarded = [];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'status_ttd' => 'integer',
        'ttd_uptd_at' => 'datetime',
        'ttd_dinas_at' => 'datetime',
    ];

    public const STATUS_MENUNGGU = 0;

    public const STATUS_SELEKSI = 1;

    public const STATUS_DITERIMA = 2;

    public const STATUS_DITOLAK = 3;

    public const STATUS_CADANGAN = 4;

    public const STATUS_LULUS = 5;

    public const STATUS_MENGUNDURKAN_DIRI = 6;

    public const HASIL_WAWANCARA_DIPRIORITASKAN = 'diprioritaskan';

    public const HASIL_WAWANCARA_TIDAK_DIPRIORITASKAN = 'tidak_diprioritaskan';

    public const HASIL_WAWANCARA_CADANGAN = 'cadangan';

    public const TTD_MENUNGGU = 0;

    public const TTD_DIAJUKAN_UPTD = 1;

    public const TTD_TTD_UPTD = 2;

    public const TTD_TTD_DINAS = 3;

    public const TTE_DOK_KOMPETENSI = 'kompetensi';

    public const TTE_DOK_SERTIFIKAT = 'sertifikat';

    public static function statusLabels(): array
    {
        return [
            self::STATUS_MENUNGGU => 'Menunggu',
            self::STATUS_SELEKSI => 'Proses Seleksi',
            self::STATUS_DITERIMA => 'Diterima',
            self::STATUS_DITOLAK => 'Ditolak',
            self::STATUS_CADANGAN => 'Cadangan',
            self::STATUS_LULUS => 'Lulus',
            self::STATUS_MENGUNDURKAN_DIRI => 'Mengundurkan Diri',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function hasilWawancaraLabels(): array
    {
        return [
            self::HASIL_WAWANCARA_DIPRIORITASKAN => 'Diprioritaskan',
            self::HASIL_WAWANCARA_TIDAK_DIPRIORITASKAN => 'Tidak diprioritaskan',
            self::HASIL_WAWANCARA_CADANGAN => 'Cadangan',
        ];
    }

    public static function hasilWawancaraBadge(?string $hasil): string
    {
        if ($hasil === null || $hasil === '') {
            return '<span class="badge bg-secondary">Belum diisi</span>';
        }

        $label = self::hasilWawancaraLabels()[$hasil] ?? $hasil;
        $color = match ($hasil) {
            self::HASIL_WAWANCARA_DIPRIORITASKAN => 'success',
            self::HASIL_WAWANCARA_TIDAK_DIPRIORITASKAN => 'warning',
            self::HASIL_WAWANCARA_CADANGAN => 'info',
            default => 'secondary',
        };

        return '<span class="badge bg-'.$color.'">'.$label.'</span>';
    }

    public static function statusTtdLabels(): array
    {
        return [
            self::TTD_MENUNGGU => 'Menunggu',
            self::TTD_DIAJUKAN_UPTD => 'Diajukan ke Kepala UPTD',
            self::TTD_TTD_UPTD => 'Sudah TTD Kepala UPTD, diajukan ke Kepala Dinas',
            self::TTD_TTD_DINAS => 'Sudah ditandatangani Kepala Dinas',
        ];
    }

    public static function statusTtdBadgeClass(int $status): string
    {
        return match ($status) {
            self::TTD_MENUNGGU => 'warning',
            self::TTD_DIAJUKAN_UPTD => 'info',
            self::TTD_TTD_UPTD => 'primary',
            self::TTD_TTD_DINAS => 'success',
            default => 'secondary',
        };
    }

    public static function statusTtdBadge(int $status): string
    {
        $label = self::statusTtdLabels()[$status] ?? '-';
        $color = self::statusTtdBadgeClass($status);

        return '<span class="badge bg-'.$color.'">'.$label.'</span>';
    }

    public function pelatihan(): BelongsTo
    {
        return $this->belongsTo(EtamBlkPelatihan::class, 'blk_pelatihan_id', 'id');
    }

    public function pencari(): BelongsTo
    {
        return $this->belongsTo(UserPencari::class, 'pencari_id', 'id');
    }

    public function bisaUnduhBerkasTte(): bool
    {
        return (int) $this->status_pendaftaran === self::STATUS_LULUS
            && (int) $this->status_ttd === self::TTD_TTD_DINAS;
    }

    public function tombolUnduhBerkas(string $routeName, array $routeParams = [], string $class = 'btn btn-success btn-sm'): string
    {
        if (! $this->bisaUnduhBerkasTte()) {
            return '';
        }

        $nama = app(BlkSertifikatKelulusanService::class);

        $berkas = [
            [
                'url' => route($routeName, array_merge($routeParams, ['halaman' => self::TTE_DOK_SERTIFIKAT])),
                'nama' => $nama->namaBerkasUnduh($this, self::TTE_DOK_SERTIFIKAT),
            ],
            [
                'url' => route($routeName, array_merge($routeParams, ['halaman' => self::TTE_DOK_KOMPETENSI])),
                'nama' => $nama->namaBerkasUnduh($this, self::TTE_DOK_KOMPETENSI),
            ],
        ];

        return '<a href="'.e($berkas[0]['url']).'" class="'.$class.'" data-unduh-tte="'.e(json_encode($berkas, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)).'">Unduh</a>';
    }
}
