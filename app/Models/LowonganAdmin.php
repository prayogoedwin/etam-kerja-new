<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LowonganAdmin extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'etam_lowongan';

    protected $fillable = [
        'nama_perusahaan_bybkk',
        'jabatan_id',
        'sektor_id',
        'tanggal_start',
        'tanggal_end',
        'judul_lowongan',
        'kabkota_id',
        'lokasi_penempatan_text',
        'jumlah_pria',
        'jumlah_wanita',
        'deskripsi',
        'status_id',
        'pendidikan_id',
        'jurusan_id',
        'marital_id',
        'acc_by',
        'acc_by_role',
        'acc_at',
        'is_lowongan_bkk',
        'is_lowongan_ln',
        'is_lowongan_disabilitas',
        'tipe_lowongan',
        'jobfair_id',
        'nama_petugas',
        'nip_petugas',
        'kompetensi',
        'posted_by',
        'id_integration',
    ];

    protected $dates = ['deleted_at'];

    public function user()
    {
        return $this->belongsTo(User::class, 'posted_by', 'id');
    }

    public function progress()
    {
        return $this->belongsTo(Progress::class, 'status_id', 'kode');
    }

    // Menambahkan relasi ke tabel users_penyedia
    public function penyedia()
    {
        return $this->hasOne(UserPenyedia::class, 'user_id', 'posted_by');
    }

    public function integrasi()
    {
        return $this->belongsTo(UserIntegrasi::class, 'id_integration', 'id');
    }
}
