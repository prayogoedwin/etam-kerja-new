<?php

namespace App\Http\Controllers;

use App\Models\EtamPortalLayanan;
use App\Models\EtamPortalSetting;
use App\Support\PortalIcons;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

/** Pengaturan portal & CRUD layanan portal (super-admin & admin-provinsi). */
class PortalAdminController extends Controller
{
    /* =========================================================
       SETTING PORTAL
       ========================================================= */

    public function setting()
    {
        $setting = EtamPortalSetting::current();

        return view('backend.setting.portal.setting', compact('setting'));
    }

    public function updateSetting(Request $request)
    {
        $setting = EtamPortalSetting::current();

        $request->validate([
            'judul' => 'required|string|max:150',
            'judul_sorot' => 'nullable|string|max:150',
            'deskripsi' => 'nullable|string|max:1000',
            'bg_type' => 'required|in:youtube,link,upload',
            'bg_youtube' => 'required_if:bg_type,youtube|nullable|string|max:255',
            'bg_link' => 'required_if:bg_type,link|nullable|url:http,https|max:500',
            'bg_file' => [
                Rule::requiredIf(fn () => $request->bg_type === 'upload' && ! $setting->bg_file),
                'nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,mp4,webm', 'max:20480',
            ],
        ], [
            'bg_youtube.required_if' => 'Link / ID video YouTube wajib diisi.',
            'bg_link.required_if' => 'Link background wajib diisi.',
            'bg_link.url' => 'Link background harus berupa URL http/https.',
            'bg_file.required' => 'File background wajib diupload.',
            'bg_file.mimes' => 'File background harus berupa gambar (jpg, png, webp, gif) atau video (mp4, webm).',
            'bg_file.max' => 'Ukuran file background maksimal 20 MB.',
        ]);

        $youtubeId = null;
        if ($request->filled('bg_youtube')) {
            $youtubeId = EtamPortalSetting::extractYoutubeId($request->bg_youtube);
            if (! $youtubeId) {
                return back()->withInput()->withErrors(['bg_youtube' => 'Link / ID YouTube tidak valid.']);
            }
        }

        $data = [
            'judul' => $request->judul,
            'judul_sorot' => $request->judul_sorot,
            'deskripsi' => $request->deskripsi,
            'bg_type' => $request->bg_type,
            'bg_youtube' => $youtubeId ?? $setting->bg_youtube,
            'bg_link' => $request->filled('bg_link') ? $request->bg_link : $setting->bg_link,
            'updated_by' => auth()->id(),
        ];

        if ($request->hasFile('bg_file')) {
            if ($setting->bg_file) {
                Storage::disk('public')->delete($setting->bg_file);
            }
            $data['bg_file'] = $request->file('bg_file')->store('portal/background', 'public');
        }

        $setting->update($data);

        return redirect()->route('portal.setting')->with('success', 'Setting portal berhasil disimpan.');
    }

    /* =========================================================
       CRUD LAYANAN
       ========================================================= */

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $datas = EtamPortalLayanan::query()->select('etam_portal_layanan.*');

            return DataTables::of($datas)
                ->addIndexColumn()
                ->addColumn('logo', function ($d) {
                    if ($d->logoUrl()) {
                        return '<img src="'.e($d->logoUrl()).'" alt="" style="width:40px;height:40px;object-fit:contain;border-radius:10px">';
                    }

                    return '<span style="width:40px;height:40px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;color:#fff;background:'.e($d->warna).'"><span style="width:20px;height:20px;display:inline-flex">'.$d->iconSvg().'</span></span>';
                })
                ->addColumn('tujuan', function ($d) {
                    $mode = $d->with_pages
                        ? '<span class="badge bg-info">Landing page</span>'
                        : '<span class="badge bg-secondary">Langsung</span>';
                    $type = $d->link_type === 'internal' ? 'Internal' : 'Eksternal';

                    return $mode.'<br><small>'.$type.': '.e($d->link ?: '-').'</small>';
                })
                ->editColumn('status', fn ($d) => $d->status
                    ? '<span class="badge bg-success">Aktif</span>'
                    : '<span class="badge bg-danger">Nonaktif</span>')
                ->addColumn('options', function ($d) {
                    return '
                        <button class="btn btn-primary btn-sm" onclick="editLayanan('.$d->id.')">Edit</button>
                        <button class="btn btn-danger btn-sm" onclick="deleteLayanan('.$d->id.')">Hapus</button>
                    ';
                })
                ->rawColumns(['logo', 'tujuan', 'status', 'options'])
                ->make(true);
        }

        $icons = PortalIcons::ICONS;

        return view('backend.setting.portal.layanan', compact('icons'));
    }

    public function show($id)
    {
        $data = EtamPortalLayanan::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => array_merge($data->toArray(), ['logo_url' => $data->logoUrl()]),
        ]);
    }

    public function store(Request $request)
    {
        $validator = $this->validator($request);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()]);
        }

        $data = $this->payload($request);
        $data['slug'] = EtamPortalLayanan::uniqueSlug($request->singkatan ?: $request->nama);
        $data['created_by'] = auth()->id();

        if ($request->logo_type === 'upload' && $request->hasFile('logo_file')) {
            $data['logo_file'] = $request->file('logo_file')->store('portal/logo', 'public');
        }

        EtamPortalLayanan::create($data);

        return response()->json(['success' => true, 'message' => 'Layanan berhasil ditambahkan.']);
    }

    public function update(Request $request, $id)
    {
        $item = EtamPortalLayanan::findOrFail($id);

        $validator = $this->validator($request, $item);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()]);
        }

        $data = $this->payload($request);
        if ($item->nama !== $request->nama || $item->singkatan !== $request->singkatan) {
            $data['slug'] = EtamPortalLayanan::uniqueSlug($request->singkatan ?: $request->nama, $item->id);
        }

        if ($request->logo_type === 'upload' && $request->hasFile('logo_file')) {
            if ($item->logo_file) {
                Storage::disk('public')->delete($item->logo_file);
            }
            $data['logo_file'] = $request->file('logo_file')->store('portal/logo', 'public');
        }

        $item->update($data);

        return response()->json(['success' => true, 'message' => 'Layanan berhasil diperbarui.']);
    }

    public function destroy($id)
    {
        $item = EtamPortalLayanan::findOrFail($id);
        $item->delete();

        return response()->json(['success' => true, 'message' => 'Layanan berhasil dihapus.']);
    }

    /* ---------------------------------------------------------- */

    private function validator(Request $request, ?EtamPortalLayanan $item = null)
    {
        $validator = Validator::make($request->all(), [
            'nama' => 'required|string|max:150',
            'singkatan' => 'nullable|string|max:50',
            'deskripsi' => 'nullable|string|max:5000',
            'logo_type' => 'required|in:icon,upload',
            'icon' => ['required_if:logo_type,icon', 'nullable', Rule::in(PortalIcons::keys())],
            'warna' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'logo_file' => [
                Rule::requiredIf(fn () => $request->logo_type === 'upload' && ! ($item && $item->logo_file)),
                'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048',
            ],
            'with_pages' => 'required|in:0,1',
            'link_type' => 'required|in:internal,external',
            'link' => 'required_if:with_pages,0|nullable|string|max:500',
            'urutan' => 'nullable|integer|min:0',
            'status' => 'required|in:0,1',
        ], [
            'nama.required' => 'Nama layanan wajib diisi.',
            'icon.required_if' => 'Pilih ikon layanan.',
            'logo_file.required' => 'Logo wajib diupload.',
            'logo_file.image' => 'Logo harus berupa gambar.',
            'logo_file.max' => 'Ukuran logo maksimal 2 MB.',
            'link.required_if' => 'Link wajib diisi bila tanpa landing page.',
            'warna.regex' => 'Format warna harus #RRGGBB.',
        ]);

        $validator->after(function ($v) use ($request) {
            $link = trim((string) $request->link);
            if ($link === '') {
                return;
            }
            if ($request->link_type === 'external' && ! preg_match('~^https?://~i', $link)) {
                $v->errors()->add('link', 'Link eksternal harus diawali http:// atau https://');
            }
            if ($request->link_type === 'internal' && (preg_match('~^[a-z][a-z0-9+.-]*:~i', $link) || str_starts_with($link, '//'))) {
                $v->errors()->add('link', 'Link internal cukup path di aplikasi ini, contoh: /login atau /depan/lowongan');
            }
        });

        return $validator;
    }

    private function payload(Request $request): array
    {
        $link = trim((string) $request->link);
        if ($link !== '' && $request->link_type === 'internal') {
            $link = '/'.ltrim($link, '/');
        }

        return [
            'nama' => $request->nama,
            'singkatan' => $request->singkatan,
            'deskripsi' => $request->deskripsi,
            'logo_type' => $request->logo_type,
            'icon' => $request->icon ?: 'grid',
            'warna' => $request->warna ?: '#0b2a4a',
            'with_pages' => (bool) $request->with_pages,
            'link_type' => $request->link_type,
            'link' => $link ?: null,
            'urutan' => (int) $request->urutan,
            'status' => (bool) $request->status,
            'updated_by' => auth()->id(),
        ];
    }
}
