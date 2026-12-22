<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EtamPortalSetting extends Model
{
    protected $table = 'etam_portal_settings';

    protected $fillable = [
        'judul', 'judul_sorot', 'deskripsi',
        'bg_type', 'bg_youtube', 'bg_link', 'bg_file', 'updated_by',
    ];

    /** Satu-satunya baris setting portal (dibuat bila belum ada). */
    public static function current(): self
    {
        return static::query()->first() ?? static::create([
            'judul' => 'Portal Layanan',
            'judul_sorot' => 'Disnakertrans Kaltim',
            'deskripsi' => 'Satu pintu akses aplikasi layanan ketenagakerjaan dan transmigrasi Provinsi Kalimantan Timur.',
            'bg_type' => 'youtube',
            'bg_youtube' => 'hEUUDEcxolc',
        ]);
    }

    /** URL background untuk tipe link / upload. */
    public function backgroundUrl(): ?string
    {
        return match ($this->bg_type) {
            'link' => $this->bg_link,
            'upload' => $this->bg_file ? asset('storage/'.$this->bg_file) : null,
            default => null,
        };
    }

    /** True bila background link/upload berupa video (mp4/webm/ogg). */
    public function backgroundIsVideo(): bool
    {
        $url = $this->backgroundUrl();
        if (! $url) {
            return false;
        }
        $path = parse_url($url, PHP_URL_PATH) ?? '';

        return (bool) preg_match('/\.(mp4|webm|ogg|ogv|mov)$/i', $path);
    }

    /** Ambil ID video dari URL YouTube atau ID mentah. */
    public static function extractYoutubeId(?string $input): ?string
    {
        $input = trim((string) $input);
        if ($input === '') {
            return null;
        }
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $input)) {
            return $input;
        }
        if (preg_match('~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/))([A-Za-z0-9_-]{11})~', $input, $m)) {
            return $m[1];
        }

        return null;
    }
}
