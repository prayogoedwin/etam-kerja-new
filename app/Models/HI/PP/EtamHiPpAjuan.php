<?php

namespace App\Models\HI\PP;

use App\Models\EtamTte;
use App\Models\User;
use App\Models\UserPenyedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EtamHiPpAjuan extends Model
{
    use SoftDeletes;

    protected $table = 'etam_hi_pp_ajuan';

    protected $primaryKey = 'id';

    protected $guarded = []; // atau pakai $fillable sesuai kebutuhan

    protected $casts = [
        'tanggal' => 'date',
        'tanggal_berlaku_pp_baru' => 'date',
        'status_ttd' => 'integer',
        'nomor_sk' => 'string',
        'batas_revisi' => 'date',
        'batas_revisi_perusahaan' => 'date',
        'verifikasi_admin_at' => 'datetime',
        'verifikasi_kasi_at' => 'datetime',
        'verifikasi_kabid_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public static function statusAdminFilterLabels(): array
    {
        return [
            0 => 'Menunggu',
            1 => 'ACC',
            2 => 'Revisi',
            8 => 'Selesai',
        ];
    }

    public static function statusAdminLabel(int|string|null $value): string
    {
        $labels = self::statusAdminFilterLabels();

        return $labels[(int) $value] ?? (string) ($value ?? '-');
    }

    public function batasRevisiPerusahaan(): ?\Carbon\Carbon
    {
        // Pada alur lama batas_revisi memang merupakan tenggat perusahaan.
        return $this->batas_revisi_perusahaan
            ?? ($this->verifikasi_kabid === null ? $this->batas_revisi : null);
    }

    public function revisiPerusahaanKedaluwarsa(): bool
    {
        $menungguRevisi = (int) $this->verifikasi_admin === 2
            || ((int) $this->verifikasi_admin === 1 && (int) $this->verifikasi_kasi === 2);
        $batas = $this->batasRevisiPerusahaan();

        return $menungguRevisi && $batas !== null && today()->gt($batas->copy()->startOfDay());
    }

    // ================= Relasi =================

    public function jenisAjuan()
    {
        return $this->belongsTo(EtamHiPpJenisajuan::class, 'jenis_ajuan', 'id');
    }

    public function syaratDokumen()
    {
        return $this->hasMany(EtamHiPpDokunggahpenyedia::class, 'ajuan_id', 'id');
    }

    public function verifikatorAdmin()
    {
        return $this->belongsTo(User::class, 'verifikasi_admin_by', 'id');
    }

    public function verifikatorKasi()
    {
        return $this->belongsTo(User::class, 'verifikasi_kasi_by', 'id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    /**
     * Relasi ke user (pemilik / perusahaan yang mengajukan).
     * Kolom perusahaan_id di tabel mengacu ke users.id.
     */
    public function perusahaan()
    {
        return $this->belongsTo(User::class, 'perusahaan_id', 'id');
    }

    /**
     * Shortcut langsung ke profil penyedia.
     * perusahaan_id → users.id → users_penyedia.user_id
     */
    public function profilPenyedia()
    {
        return $this->hasOneThrough(
            UserPenyedia::class,   // model tujuan
            User::class,             // model perantara
            'id',                                // FK di users yang menghubungkan ke ajuan (users.id)
            'user_id',                           // FK di users_penyedia yang menghubungkan ke users
            'perusahaan_id',                     // local key di etam_hi_pp_ajuan
            'id'                                 // local key di users
        );
    }

    public function logs()
    {
        return $this->hasMany(EtamHiPpLog::class, 'ajuan_id', 'id')
            ->orderBy('created_at', 'asc');
    }

    public function tteDokumenFinal()
    {
        return $this->hasOne(EtamTte::class, 'id_refrensi', 'id')
            ->where('etam_tte.nama_modul', 'hi_pp')
            ->where('etam_tte.nama_table', 'etam_hi_pp_ajuan')
            ->where('etam_tte.status', EtamTte::STATUS_BERHASIL)
            ->whereNotNull('etam_tte.path_file_after')
            ->where('etam_tte.path_file_after', '!=', '')
            ->ofMany(['id' => 'max'], function ($query): void {
                $query->where('nama_modul', 'hi_pp')
                    ->where('nama_table', 'etam_hi_pp_ajuan')
                    ->where('status', EtamTte::STATUS_BERHASIL)
                    ->whereNotNull('path_file_after')
                    ->where('path_file_after', '!=', '');
            });
    }
}
