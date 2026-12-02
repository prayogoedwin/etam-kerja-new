<?php

namespace App\Models\Pengawasan\Pjk3;

use App\Models\Pengawasan\K3\EtamPengawasanK3Jenis;
use App\Models\Pengawasan\K3\EtamPengawasanK3Kategori;
use App\Models\User;
use App\Models\UserPenyedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EtamPjk3Suket extends Model
{
    use SoftDeletes;

    protected $table = 'etam_pjk3_suket';

    protected $guarded = [];

    protected $casts = [
        'dokumen' => 'array',
        'lhpp' => 'array',
        'tanggal_pemeriksaan' => 'date',
        'ttd_pengawas_at' => 'datetime',
        'ttd_kadis_at' => 'datetime',
        'is_layak' => 'integer',
        'status' => 'integer',
    ];

    public const STATUS_DIAJUKAN = 0;

    public const STATUS_DISPO = 1;

    public const STATUS_DRAFT = 2;

    public const STATUS_TTD_PENGAWAS = 3;

    public const STATUS_KE_KASI = 4;

    public const STATUS_KE_KABID = 5;

    public const STATUS_ACC_KABID = 6;

    public const STATUS_TTD_KADIS = 7;

    public const TTE_DOK_LHPP = 'lhpp';

    public const TTE_DOK_SUKET = 'suket';

    public static function kodeDokumenSuket(?int $perangkatId = null): string
    {
        if ($perangkatId && $perangkatId > 0) {
            return self::TTE_DOK_SUKET.'-'.$perangkatId;
        }

        return self::TTE_DOK_SUKET;
    }

    public static function isKodeDokumenSuket(string $kode): bool
    {
        return $kode === self::TTE_DOK_SUKET || str_starts_with($kode, self::TTE_DOK_SUKET.'-');
    }

    public static function perangkatIdDariKodeDokumen(string $kode): ?int
    {
        if (preg_match('/^'.preg_quote(self::TTE_DOK_SUKET, '/').'-(\d+)$/', $kode, $m)) {
            return (int) $m[1];
        }

        return null;
    }

    /**
     * Ringkasan hasil per objek: "3 objek: 2 layak, 1 tidak layak".
     */
    public function rekapHasilPengujian(): string
    {
        $rows = $this->relationLoaded('perangkat')
            ? $this->perangkat
            : $this->perangkat()->get(['id', 'is_layak']);

        $total = $rows->count();
        if ($total < 1) {
            if ($this->is_layak === null) {
                return '-';
            }

            return (int) $this->is_layak === 1 ? '1 objek: 1 layak, 0 tidak layak' : '1 objek: 0 layak, 1 tidak layak';
        }

        $layak = $rows->where('is_layak', 1)->count();
        $tidak = $rows->where('is_layak', 0)->count();

        return $total.' objek: '.$layak.' layak, '.$tidak.' tidak layak';
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_DIAJUKAN => 'Diajukan',
            self::STATUS_DISPO => 'Diproses',
            self::STATUS_DRAFT => 'Diproses',
            self::STATUS_TTD_PENGAWAS => 'Diproses',
            self::STATUS_KE_KASI => 'Diproses',
            self::STATUS_KE_KABID => 'Diproses',
            self::STATUS_ACC_KABID => 'Diproses',
            self::STATUS_TTD_KADIS => 'Selesai',
        ];
    }

    /**
     * Label status untuk filter/admin (tahapan penuh).
     *
     * @return array<int, string>
     */
    public static function statusAdminFilterLabels(): array
    {
        return [
            self::STATUS_DIAJUKAN => 'Diajukan',
            self::STATUS_DISPO => 'Disposisi Kasi',
            self::STATUS_DRAFT => 'Pemeriksaan',
            self::STATUS_TTD_PENGAWAS => 'TTD Pengawas',
            self::STATUS_KE_KASI => 'Ajuan ke Kasi',
            self::STATUS_KE_KABID => 'Ajuan ke Kabid',
            self::STATUS_ACC_KABID => 'ACC Kabid',
            self::STATUS_TTD_KADIS => 'TTD Kadis',
        ];
    }

    public static function dokumenKeys(): array
    {
        return [
            'surat_permohonan' => 'Surat permohonan',
            'lhpp' => 'Laporan hasil pemeriksaan dan pengujian (LHPP)',
            'skp_pjk3' => 'SKP PJK3 yang diterbitkan Kemnaker / instansi berwenang',
            'ahli_k3' => 'SKP Ahli K3 yang diterbitkan Kemnaker / instansi berwenang',
        ];
    }

    public function statusLabel(bool $admin = false): string
    {
        if ($admin) {
            $data = $this->dataTimeline(true);

            return $data['steps'][$data['current']]['label_full'] ?? '-';
        }

        return self::statusLabels()[(int) $this->status] ?? '-';
    }

    public function statusBadgeColor(): string
    {
        return match ((int) $this->status) {
            self::STATUS_DIAJUKAN => 'warning',
            self::STATUS_TTD_KADIS => 'success',
            default => 'info',
        };
    }

    /**
     * @return array{current: int, selesai: bool, steps: list<array{label: string, label_full: string, hint: string}>}
     */
    public function dataTimeline(bool $admin = false): array
    {
        if ($admin) {
            $status = (int) $this->status;
            $map = [
                self::STATUS_DIAJUKAN => 0,
                self::STATUS_DISPO => 1,
                self::STATUS_DRAFT => 2,
                self::STATUS_TTD_PENGAWAS => 3,
                self::STATUS_KE_KASI => 4,
                self::STATUS_KE_KABID => 5,
                self::STATUS_ACC_KABID => 6,
                self::STATUS_TTD_KADIS => 7,
            ];

            return [
                'current' => $map[$status] ?? 0,
                'selesai' => $status >= self::STATUS_TTD_KADIS,
                'steps' => [
                    ['label' => 'Diajukan', 'label_full' => 'Diajukan', 'hint' => 'Menunggu disposisi'],
                    ['label' => 'Disposisi', 'label_full' => 'Disposisi Kasi', 'hint' => 'Diteruskan ke pengawas'],
                    ['label' => 'Periksa', 'label_full' => 'Pemeriksaan', 'hint' => 'Pengawas mengisi LHA'],
                    ['label' => 'TTD Pws', 'label_full' => 'TTD Pengawas', 'hint' => 'LHA & Suket ditandatangani pengawas'],
                    ['label' => 'Ke Kasi', 'label_full' => 'Ajuan ke Kasi', 'hint' => 'Admin mengajukan ke Kasi'],
                    ['label' => 'Ke Kabid', 'label_full' => 'Ajuan ke Kabid', 'hint' => 'Kasi mengajukan ke Kabid'],
                    ['label' => 'ACC Kabid', 'label_full' => 'ACC Kabid', 'hint' => 'Menunggu TTE Kepala Dinas'],
                    ['label' => 'TTD Kadis', 'label_full' => 'TTD Kadis', 'hint' => 'Suket ditandatangani Kadis'],
                ],
            ];
        }

        $status = (int) $this->status;
        $current = match (true) {
            $status >= self::STATUS_TTD_KADIS => 2,
            $status >= self::STATUS_DISPO => 1,
            default => 0,
        };

        return [
            'current' => $current,
            'selesai' => $status >= self::STATUS_TTD_KADIS,
            'steps' => [
                ['label' => 'Diajukan', 'label_full' => 'Diajukan', 'hint' => 'Pengajuan masuk'],
                ['label' => 'Diproses', 'label_full' => 'Diproses', 'hint' => 'Sedang diperiksa dan ditandatangani'],
                ['label' => 'Selesai', 'label_full' => 'Selesai', 'hint' => 'Suket sudah terbit'],
            ],
        ];
    }

    public function isDraft(): bool
    {
        return (int) $this->status < self::STATUS_TTD_KADIS;
    }

    public function nilaiLhpp(string $key, mixed $default = ''): mixed
    {
        return data_get($this->lhpp, $key, $default);
    }

    public function namaBidangAhliK3(): string
    {
        $nama = $this->ahliK3Kategori?->nama
            ?: $this->kategori?->nama
            ?: $this->nilaiLhpp('ahli_k3_bidang');

        return is_string($nama) && $nama !== '' ? $nama : '-';
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function sinkronkanPerangkatDanUji(array $rows): void
    {
        $this->uji()->delete();
        $this->perangkat()->delete();

        foreach (array_values($rows) as $i => $row) {
            $jenisId = (int) ($row['jenis_id'] ?? 0);
            if ($jenisId < 1) {
                continue;
            }

            $nama = trim((string) ($row['nama'] ?? ''));
            if ($nama === '') {
                $nama = (string) EtamPengawasanK3Jenis::query()->whereKey($jenisId)->value('nama');
            }
            if ($nama === '') {
                continue;
            }

            $isLayak = array_key_exists('is_layak', $row) && $row['is_layak'] !== null && $row['is_layak'] !== ''
                ? (int) $row['is_layak']
                : null;

            $perangkat = $this->perangkat()->create([
                'jenis_id' => $jenisId,
                'nama' => $nama,
                'merk' => trim((string) ($row['merk'] ?? '')) ?: null,
                'jumlah' => trim((string) ($row['jumlah'] ?? '')) ?: null,
                'lokasi' => trim((string) ($row['lokasi'] ?? '')) ?: null,
                'is_layak' => $isLayak,
                'narasi_uji' => trim((string) ($row['narasi_uji'] ?? '')) ?: null,
                'hasil_analisis' => trim((string) ($row['hasil_analisis'] ?? '')) ?: null,
                'rekomendasi' => trim((string) ($row['rekomendasi'] ?? '')) ?: null,
                'urutan' => $i + 1,
            ]);

            foreach (array_values((array) ($row['uji'] ?? [])) as $j => $uji) {
                if (! is_array($uji)) {
                    continue;
                }
                $item = trim((string) ($uji['item'] ?? ''));
                $status = trim((string) ($uji['status'] ?? ''));
                $hasil = trim((string) ($uji['hasil'] ?? ''));
                if ($item === '' && $status === '' && $hasil === '') {
                    continue;
                }

                $hasilNormal = in_array($hasil, [
                    EtamPjk3SuketUji::HASIL_LAYAK,
                    EtamPjk3SuketUji::HASIL_TIDAK_LAYAK,
                ], true) ? $hasil : (match (strtolower($hasil)) {
                    'layak', '1', 'memenuhi' => EtamPjk3SuketUji::HASIL_LAYAK,
                    'tidak layak', 'tidak_layak', '0', 'tidak memenuhi', 'tidak_memenuhi' => EtamPjk3SuketUji::HASIL_TIDAK_LAYAK,
                    default => $hasil !== '' ? $hasil : null,
                });

                $perangkat->uji()->create([
                    'suket_id' => $this->id,
                    'item' => $item !== '' ? $item : '-',
                    'status' => in_array($status, [
                        EtamPjk3SuketUji::STATUS_MEMENUHI,
                        EtamPjk3SuketUji::STATUS_TIDAK_MEMENUHI,
                    ], true) ? $status : null,
                    'hasil' => $hasilNormal,
                    'urutan' => $j + 1,
                ]);
            }
        }
    }

    public function pjk3(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pjk3_penyedia_id');
    }

    public function profilPjk3(): BelongsTo
    {
        return $this->belongsTo(UserPenyedia::class, 'pjk3_penyedia_id', 'user_id');
    }

    public function kodeAkses(): BelongsTo
    {
        return $this->belongsTo(EtamPjk3SuketKode::class, 'kode_id');
    }

    public function perusahaan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'perusahaan_id');
    }

    public function profilPerusahaan(): BelongsTo
    {
        return $this->belongsTo(UserPenyedia::class, 'perusahaan_id', 'user_id');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(EtamPengawasanK3Kategori::class, 'kategori_id');
    }

    public function ahliK3Kategori(): BelongsTo
    {
        return $this->belongsTo(EtamPengawasanK3Kategori::class, 'ahli_k3_kategori_id');
    }

    public function jenis(): BelongsTo
    {
        return $this->belongsTo(EtamPengawasanK3Jenis::class, 'jenis_id');
    }

    public function perangkat(): HasMany
    {
        return $this->hasMany(EtamPjk3SuketPerangkat::class, 'suket_id')->orderBy('urutan')->orderBy('id');
    }

    public function uji(): HasMany
    {
        return $this->hasMany(EtamPjk3SuketUji::class, 'suket_id')->orderBy('urutan')->orderBy('id');
    }

    public function pengawas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengawas_id');
    }

    public function kasi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kasi_id');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(EtamPjk3SuketRiwayat::class, 'suket_id')->orderByDesc('id');
    }
}
