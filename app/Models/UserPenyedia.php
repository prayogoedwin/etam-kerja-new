<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserPenyedia extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'users_penyedia';

    protected $fillable = [
        'user_id',
        'name',
        'luar_negri',
        'deskripsi',
        'jenis_perusahaan',
        'nomor_sip3mi',
        'nib',
        'id_sektor',
        'id_provinsi',
        'id_kota',
        'id_kecamatan',
        // 'id_desa',
        'alamat',
        'kodepos',
        'telpon',
        'jabatan',
        'website',
        'status_id',
        'foto',
        'shared_by_id',
        'posted_by',
        'id_integration',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $dates = ['deleted_at'];

    // Relasi ke model User
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function provinsi()
    {
        return $this->belongsTo(Provinsi::class, 'id_provinsi', 'id');
    }

    public function kabkota()
    {
        return $this->belongsTo(Kabkota::class, 'id_kota', 'id');
    }

    public function kecamatan()
    {
        return $this->belongsTo(Kecamatan::class, 'id_kecamatan', 'id');
    }

    public function sektor()
    {
        return $this->belongsTo(Sektor::class, 'id_sektor', 'id');
    }

    public function integrasi()
    {
        return $this->belongsTo(UserIntegrasi::class, 'id_integration', 'id');
    }
}
