<?php

namespace App\Models;

use App\Support\PortalIcons;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class EtamPortalLayanan extends Model
{
    use SoftDeletes;

    protected $table = 'etam_portal_layanan';

    protected $fillable = [
        'nama', 'singkatan', 'slug', 'deskripsi',
        'logo_type', 'icon', 'warna', 'logo_file',
        'with_pages', 'link_type', 'link', 'urutan', 'status',
        'created_by', 'updated_by',
    ];

    protected $casts = [
        'with_pages' => 'boolean',
        'status' => 'boolean',
        'urutan' => 'integer',
    ];

    public function scopeAktif($query)
    {
        return $query->where('status', true);
    }

    public function scopeUrut($query)
    {
        return $query->orderBy('urutan')->orderBy('nama');
    }

    public static function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'layanan';
        $slug = $base;
        $i = 2;
        while (static::withTrashed()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    /** URL tujuan akhir layanan (internal / eksternal). */
    public function targetUrl(): string
    {
        $link = trim((string) $this->link);
        if ($link === '') {
            return '#';
        }
        if ($this->link_type === 'internal') {
            return url('/'.ltrim($link, '/'));
        }

        return $link;
    }

    /** URL yang dipakai kartu di portal. */
    public function portalUrl(): string
    {
        return $this->with_pages ? route('portal.layanan', $this->slug) : $this->targetUrl();
    }

    /** Buka di tab baru bila langsung ke link eksternal. */
    public function opensNewTab(): bool
    {
        return ! $this->with_pages && $this->link_type === 'external' && $this->targetUrl() !== '#';
    }

    public function logoUrl(): ?string
    {
        return $this->logo_type === 'upload' && $this->logo_file ? asset('storage/'.$this->logo_file) : null;
    }

    public function iconSvg(): string
    {
        return PortalIcons::svg($this->icon);
    }
}
