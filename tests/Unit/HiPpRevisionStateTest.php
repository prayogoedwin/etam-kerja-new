<?php

namespace Tests\Unit;

use App\Http\Controllers\HI\PP\KasiBidangPpController;
use App\Http\Controllers\HI\PP\PenyediaPpController;
use App\Models\HI\PP\EtamHiPpAjuan;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HiPpRevisionStateTest extends TestCase
{
    #[DataProvider('kasiStates')]
    public function test_kasi_can_only_verify_pending_or_returned_new_submissions($kasi, $kabid, bool $allowed): void
    {
        $ajuan = new EtamHiPpAjuan(['verifikasi_kasi' => $kasi, 'verifikasi_kabid' => $kabid]);
        $method = new \ReflectionMethod(KasiBidangPpController::class, 'canVerify');

        self::assertSame($allowed, $method->invoke(new KasiBidangPpController(), $ajuan));
    }

    public static function kasiStates(): array
    {
        return [
            'baru menunggu kasi' => [0, 0, true],
            'kabid mengembalikan ke kasi' => [1, 2, true],
            'menunggu kabid' => [1, 0, false],
            'kabid sudah acc' => [1, 1, false],
            'kasi mengembalikan ke admin' => [2, 2, false],
            'revisi kasi awal menunggu admin' => [2, 0, false],
            'status tidak konsisten' => [0, 2, false],
            'lama tetap dapat diubah' => [1, null, true],
            'lama revisi tetap dapat diubah' => [2, null, true],
        ];
    }

    #[DataProvider('penyediaStates')]
    public function test_penyedia_edit_is_limited_to_pending_submissions($admin, $kasi, $kabid, bool $allowed): void
    {
        $ajuan = new EtamHiPpAjuan([
            'verifikasi_admin' => $admin,
            'verifikasi_kasi' => $kasi,
            'verifikasi_kabid' => $kabid,
        ]);
        $method = new \ReflectionMethod(PenyediaPpController::class, 'canEdit');

        self::assertSame($allowed, $method->invoke(new PenyediaPpController(), $ajuan));
    }

    public static function penyediaStates(): array
    {
        return [
            'ajuan baru' => [0, 0, 0, true],
            'ajuan lama' => [0, 0, null, true],
            'menunggu kasi' => [1, 0, 0, false],
            'revisi ke perusahaan' => [2, 2, 2, false],
            'revisi internal' => [1, 2, 2, false],
            'status kabid tidak konsisten' => [0, 0, 2, false],
            'selesai' => [8, 8, 1, false],
        ];
    }
}
