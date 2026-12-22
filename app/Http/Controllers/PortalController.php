<?php

namespace App\Http\Controllers;

use App\Models\EtamPortalLayanan;
use App\Models\EtamPortalSetting;

/** Halaman publik /portal. */
class PortalController extends Controller
{
    public function index()
    {
        $setting = EtamPortalSetting::current();
        $layanan = EtamPortalLayanan::aktif()->urut()->get();

        return view('portal.index', compact('setting', 'layanan'));
    }

    public function layanan(string $slug)
    {
        $item = EtamPortalLayanan::aktif()->where('slug', $slug)->firstOrFail();

        // Layanan tanpa landing page langsung diarahkan ke link tujuan.
        if (! $item->with_pages) {
            return redirect()->away($item->targetUrl());
        }

        $setting = EtamPortalSetting::current();

        return view('portal.layanan', compact('setting', 'item'));
    }
}
