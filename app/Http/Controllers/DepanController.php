<?php

namespace App\Http\Controllers;

use App\Models\BLK\EtamBlk;
use App\Models\BLK\EtamBlkPelatihan;
use App\Models\EtamBerita;
use App\Models\EtamFaq;
use App\Models\EtamGaleri;
use App\Models\EtamInfografis;
use App\Models\EtamJobFair;
use App\Models\Lowongan;
use App\Models\User;
use App\Models\UserBkk;
use App\Models\UserPencari;
use App\Models\UserPenyedia;
use App\Models\HI\PP\EtamHiPpAjuan;
use App\Models\Pengawasan\K3\EtamPengawasanK3Ajuan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;

class DepanController extends Controller
{
    // index
    public function index()
    {
        if (config('app.site_maintenance')) {
            return view('depan.depan_maintenance');
        }

        $faq = EtamFaq::all();
        $beritaTerbaru = EtamBerita::select('id', 'name', 'cover', 'status')
            ->where('status', 1)
            ->whereNull('deleted_at')
            ->orderBy('id', 'desc')
            ->limit(4)
            ->get();

        // Query pencarian berdasarkan parameter
        $lowonganDisetujui15 = Lowongan::where('status_id', 1) // Lowongan yang disetujui
            ->where('deleted_at', null)
            ->where('tipe_lowongan', 0)
            // ->with('postedBy:id,name')
            ->with(['postedBy:id,name', 'postedBy.penyedia:user_id,name'])
            ->orderBy('tanggal_start', 'desc')
            ->limit(15)
            ->get();

        $pencari = UserPencari::whereNull('deleted_at')->count();
        $lowongan = Lowongan::where('status_id', 1)->whereNull('deleted_at')->count();
        $penyedia = UserPenyedia::whereNull('deleted_at')->count();

        // Mengirim faq ke view depan_index
        return view('depan.depan_index', compact('faq', 'beritaTerbaru', 'lowonganDisetujui15', 'pencari', 'lowongan', 'penyedia'));
    }

    public function bkk()
    {
        // Mengambil data yang kolom deleted_at nya NULL (belum di-soft delete)
        $data_bkk = UserBkk::whereNull('deleted_at')->get();

        // Melempar data ke view
        return view('depan.depan_bkk', ['data_bkk' => $data_bkk]);
        // echo json_encode($data_bkk);
    }

    public function login()
    {
        return view('depan.depan_login');
    }

    public function register()
    {
        // Mengambil data agama menggunakan model Depan
        $depanModel = new Depan;
        $data['agama'] = $depanModel->getAllAgama(); // Mendapatkan semua data agama
        $data['kabkota'] = $depanModel->getKabkotaByProvince();

        // Mengirim data agama ke view 'depan.depan_register'
        return view('depan.depan_register', $data);
        // echo json_encode($data);
    }

    public function lowongan_kerja(Request $request)
    {
        // Ambil parameter pencarian
        $judulLowongan = $request->input('judul_lowongan');
        $pendidikanId = $request->input('pendidikan_id');
        $lokasiId = $request->input('kabkota_id');

        // Query pencarian berdasarkan parameter
        $lowonganDisetujui = Lowongan::where('status_id', 1) // Lowongan yang disetujui
            ->where('is_lowongan_disabilitas', 0)
            ->where('deleted_at', null)
            ->where('tipe_lowongan', 0)
            ->when($judulLowongan, function ($query, $judulLowongan) {
                return $query->where('judul_lowongan', 'like', '%'.$judulLowongan.'%');
            })
            ->when($pendidikanId, function ($query, $pendidikanId) {
                return $query->where('pendidikan_id', $pendidikanId);
            })
            ->when($lokasiId, function ($query, $lokasiId) {
                return $query->where('kabkota_id', $lokasiId);
            })
            ->with(['postedBy:id,name', 'postedBy.penyedia:user_id,name'])
            ->orderBy('tanggal_start', 'desc')
            ->paginate(9); // Pagination with 10 items per page

        // Kirim data hasil pencarian dan filter ke view
        return view('depan.depan_lowongan_kerja', compact('lowonganDisetujui'));
        // echo json_encode($lowonganDisetujui);
    }

    public function lowongan_magang(Request $request)
    {
        // Ambil parameter pencarian
        $judulLowongan = $request->input('judul_lowongan');
        $pendidikanId = $request->input('pendidikan_id');
        $lokasiId = $request->input('kabkota_id');

        // Query pencarian berdasarkan parameter
        $lowonganDisetujui = Lowongan::where('status_id', 1) // Lowongan yang disetujui
            ->where('is_lowongan_disabilitas', 0)
            ->where('tipe_lowongan', 3)
            ->where('deleted_at', null)
            ->when($judulLowongan, function ($query, $judulLowongan) {
                return $query->where('judul_lowongan', 'like', '%'.$judulLowongan.'%');
            })
            ->when($pendidikanId, function ($query, $pendidikanId) {
                return $query->where('pendidikan_id', $pendidikanId);
            })
            ->when($lokasiId, function ($query, $lokasiId) {
                return $query->where('kabkota_id', $lokasiId);
            })
            ->with(['postedBy:id,name', 'postedBy.penyedia:user_id,name'])
            ->orderBy('tanggal_start', 'desc')
            ->paginate(9); // Pagination with 10 items per page

        // Kirim data hasil pencarian dan filter ke view
        return view('depan.depan_lowongan_kerja', compact('lowonganDisetujui'));
    }

    public function lowongan_magang_pemerintah(Request $request)
    {
        // Ambil parameter pencarian
        $judulLowongan = $request->input('judul_lowongan');
        $pendidikanId = $request->input('pendidikan_id');
        $lokasiId = $request->input('kabkota_id');

        // Query pencarian berdasarkan parameter
        $lowonganDisetujui = Lowongan::where('status_id', 1) // Lowongan yang disetujui
            ->where('is_lowongan_disabilitas', 0)
            ->where('tipe_lowongan', 4)
            ->where('deleted_at', null)
            ->when($judulLowongan, function ($query, $judulLowongan) {
                return $query->where('judul_lowongan', 'like', '%'.$judulLowongan.'%');
            })
            ->when($pendidikanId, function ($query, $pendidikanId) {
                return $query->where('pendidikan_id', $pendidikanId);
            })
            ->when($lokasiId, function ($query, $lokasiId) {
                return $query->where('kabkota_id', $lokasiId);
            })
            ->with(['postedBy:id,name', 'postedBy.penyedia:user_id,name'])
            ->orderBy('tanggal_start', 'desc')
            ->paginate(9); // Pagination with 10 items per page

        // Kirim data hasil pencarian dan filter ke view
        return view('depan.depan_lowongan_kerja', compact('lowonganDisetujui'));
    }

    public function lowongan_kerja_disabilitas(Request $request)
    {
        // Ambil parameter pencarian
        $judulLowongan = $request->input('judul_lowongan');
        $pendidikanId = $request->input('pendidikan_id');
        $lokasiId = $request->input('kabkota_id');

        // Query pencarian berdasarkan parameter
        $lowonganDisetujui = Lowongan::where('status_id', 1) // Lowongan yang disetujui
            ->where('is_lowongan_disabilitas', 1)
            ->where('deleted_at', null)
            ->when($judulLowongan, function ($query, $judulLowongan) {
                return $query->where('judul_lowongan', 'like', '%'.$judulLowongan.'%');
            })
            ->when($pendidikanId, function ($query, $pendidikanId) {
                return $query->where('pendidikan_id', $pendidikanId);
            })
            ->when($lokasiId, function ($query, $lokasiId) {
                return $query->where('kabkota_id', $lokasiId);
            })
            ->orderBy('tanggal_start', 'desc')
            ->paginate(9); // Pagination with 10 items per page

        // Kirim data hasil pencarian dan filter ke view
        return view('depan.depan_lowongan_kerja_disabilitas', compact('lowonganDisetujui'));
    }

    public function infografis()
    {
        $infografis = EtamInfografis::whereNull('deleted_at')
            ->where('status', 1)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('depan.depan_infografis', compact('infografis'));
    }

    public function galeri()
    {
        $galeris = EtamGaleri::whereNull('deleted_at')
            ->where('status', 1)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('depan.depan_galeri', compact('galeris'));
    }

    public function jobfair()
    {
        $jobfair = EtamJobFair::whereNull('deleted_at')
            ->where('status', 1)
            ->where('status_verifikasi', 1)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('depan.depan_jobfair', compact('jobfair'));
    }

    public function jobfair_show($id)
    {
        $id = decode_url($id);
        $berita = EtamJobFair::findOrFail($id);

        // Query pencarian berdasarkan parameter
        $lowongan = Lowongan::where('jobfair_id', $id) // Lowongan yang disetujui
            ->where('status_id', 1)
            ->where('tipe_lowongan', 1)
            ->where('deleted_at', null)
            ->with(['postedBy:id,name', 'postedBy.penyedia:user_id,name'])
            ->orderBy('tanggal_start', 'desc')
            ->limit(100)
            ->get();

        return view('depan.depan_jobfair_detail', compact('berita', 'lowongan'));
    }

    public function pelatihan(Request $request)
    {
        $nama = $request->input('nama_pelatihan');
        $kabkotaId = $request->input('kabkota_id');
        $blkId = $request->input('blk_id');

        $pelatihan = EtamBlkPelatihan::query()
            ->with(['blk.kabkota'])
            ->whereNull('deleted_at')
            ->where('status', EtamBlkPelatihan::STATUS_AKTIF)
            ->where('pelatihan_untuk', EtamBlkPelatihan::UNTUK_PENCARI)
            ->when($nama, fn ($q) => $q->where('nama_pelatihan', 'like', '%'.$nama.'%'))
            ->when($blkId, fn ($q) => $q->where('blk_id', $blkId))
            ->when($kabkotaId, function ($q) use ($kabkotaId) {
                $q->whereHas('blk', fn ($blk) => $blk->where('kabkota_id', $kabkotaId));
            })
            ->orderByDesc('tanggal_pendaftaran')
            ->paginate(9)
            ->withQueryString();

        $daftarBlk = EtamBlk::query()
            ->whereNull('deleted_at')
            ->orderBy('nama_lembaga')
            ->get(['id', 'nama_lembaga', 'kabkota_id']);

        return view('depan.depan_pelatihan', compact('pelatihan', 'daftarBlk'));
    }

    public function pelatihan_show(string $id)
    {
        $id = decode_url($id);
        $pelatihan = EtamBlkPelatihan::query()
            ->with(['blk.kabkota', 'syarat', 'fasilitas', 'kompetensiInti', 'kompetensiPenunjang'])
            ->whereNull('deleted_at')
            ->where('status', EtamBlkPelatihan::STATUS_AKTIF)
            ->findOrFail($id);

        return view('depan.depan_pelatihan_detail', compact('pelatihan'));
    }

    public function pelatihan_daftar(string $id)
    {
        $id = decode_url($id);
        EtamBlkPelatihan::query()
            ->whereNull('deleted_at')
            ->where('status', EtamBlkPelatihan::STATUS_AKTIF)
            ->findOrFail($id);

        $target = route('blk.pelatihan.daftar', $id);

        if (! Auth::check()) {
            return redirect()->guest(route('login'));
        }

        return redirect()->to($target);
    }

    public function berita()
    {
        $beritas = EtamBerita::select('id', 'name', 'cover', 'status', 'created_at')
            ->where('status', 1)
            ->whereNull('deleted_at')
            ->orderBy('id', 'desc')
            ->get();

        $data['beritas'] = $beritas;

        // echo json_encode($data);
        // die();
        return view('depan.depan_berita', $data);
    }

    public function show($id)
    {
        $id = decode_url($id);
        $berita = EtamBerita::findOrFail($id);

        return view('depan.depan_berita_detail', compact('berita'));
    }

    public function lowongan_show($id)
    {
        $id = decode_url($id);
        // $lowongan = Lowongan::findOrFail($id);
        // $lowongan = Lowongan::with('userPenyedia')->findOrFail($id); // Eager loading relasi userPenyedia
        $lowongan = Lowongan::findOrFail($id);

        // Lazy loading relasi userPenyedia
        $userPenyedia = $lowongan->userPenyedia;

        // echo json_encode($lowongan);
        // die();

        return view('depan.depan_lowongan_detail', compact('lowongan', 'userPenyedia'));
    }

    public function lowongan_daftar(string $id)
    {
        $id = decode_url($id);
        Lowongan::query()
            ->whereNull('deleted_at')
            ->where('status_id', 1)
            ->findOrFail($id);

        $target = route('lowongan.pencari.index', ['lamar' => $id]);

        if (! Auth::check()) {
            return redirect()->guest(route('login'));
        }

        return redirect()->to($target);
    }

    public function daftar_akun(Request $request)
    {
        // dd($request->all());
        $request->validate([
            'role_dipilih' => 'required',
        ]);

        $url_role = encode_url($request->role_dipilih);
        // dd($url_role);

        return redirect()->to('depan/daftar?rl='.$url_role);
    }

    public function daftar(Request $request)
    {
        // Tangkap parameter rl dari URL
        $rl = $request->input('rl'); // atau bisa juga menggunakan $request->query('rl')
        // echo 'Parameter rl: ' . $rl;
        $decode_rl = decode_url($rl);
        if ($decode_rl != 'pencari-kerja' && $decode_rl != 'penyedia-kerja' && $decode_rl != 'admin-bkk') {
            return abort(404);
        }

        $nm_role = '';
        if ($decode_rl == 'pencari-kerja') {
            $nm_role = 'Pencari Kerja';
        } elseif ($decode_rl == 'penyedia-kerja') {
            $nm_role = 'Penyedia Kerja';
        } elseif ($decode_rl == 'admin-bkk') {
            $nm_role = 'Bursa Kerja Khusus';
        }

        $data['agama'] = getAgama(); // Mendapatkan semua data agama
        $data['kabkota'] = getKabkota();
        $data['jabatans'] = getJabatan();

        $data['dt'] = [
            'role' => $decode_rl,
            'role_name' => $nm_role,
        ];

        session()->forget('email_registered');
        // dd(session('email_registered'));

        // dd($data);
        return view('depan.depan_registerbaru', $data);
        // echo json_encode($data);
    }

    public function cek_awal_akun(Request $request)
    {
        // return response()->json([
        //     'email' => $request->email,
        //     'wa' => $request->wa,
        // ]);

        // start handling unfinish register (pencaker, penyedia, bkk)
        $role = Role::where('name', $request->role)->first();
        if ($role->table_name == 'users_pencari') {
            $sql = "
                SELECT *
                FROM users
                WHERE email = ?
                AND is_finished = '0'
                LIMIT 1
            ";
            $unfinish = DB::selectOne($sql, [$request->email]);
            if ($unfinish) {
                $unfinish_id = $unfinish->id;

                $sqlcek =
                'SELECT *
                FROM users_pencari
                WHERE user_id = ?
                AND ktp = ?';

                $cekPencari = DB::selectOne($sqlcek, [$unfinish_id, $unfinish_id]);
                if ($cekPencari) {
                    session(['email_registered' => $request->email]);
                    session(['user_id_registered' => $unfinish_id]);

                    User::where('id', $unfinish_id)
                        ->update([
                            'password' => Hash::make($request->password),
                        ]);

                    return response()->json([
                        'status' => 6,
                        'message' => 'Proses registrasi akun pencari kerja anda belum selesai, silahkan lanjutkan pengisian profil',
                    ]);
                }
            }
        }

        if ($role->table_name == 'users_penyedia') {
            $sql = "
                SELECT *
                FROM users
                WHERE email = ?
                AND is_finished = '0'
                LIMIT 1
            ";
            $unfinish = DB::selectOne($sql, [$request->email]);
            if ($unfinish) {
                $unfinish_id = $unfinish->id;

                $sqlcek =
                'SELECT *
                FROM users_penyedia
                WHERE user_id = ?
                AND name = ?';

                $cekPenyedia = DB::selectOne($sqlcek, [$unfinish_id, $unfinish_id]);
                if ($cekPenyedia) {
                    session(['email_registered' => $request->email]);
                    session(['user_id_registered' => $unfinish_id]);

                    User::where('id', $unfinish_id)
                        ->update([
                            'password' => Hash::make($request->password),
                        ]);

                    return response()->json([
                        'status' => 6,
                        'message' => 'Proses registrasi akun perusahaan anda belum selesai, silahkan lanjutkan pengisian profil',
                    ]);
                }
            }
        }

        if ($role->table_name == 'users_bkk') {
            $sql = "
                SELECT *
                FROM users
                WHERE email = ?
                AND is_finished = '0'
                LIMIT 1
            ";
            $unfinish = DB::selectOne($sql, [$request->email]);
            if ($unfinish) {
                $unfinish_id = $unfinish->id;

                $sqlcek =
                'SELECT *
                FROM users_bkk
                WHERE user_id = ?
                AND name = ?';

                $cekBkk = DB::selectOne($sqlcek, [$unfinish_id, $unfinish_id]);
                if ($cekBkk) {
                    session(['email_registered' => $request->email]);
                    session(['user_id_registered' => $unfinish_id]);

                    User::where('id', $unfinish_id)
                        ->update([
                            'password' => Hash::make($request->password),
                        ]);

                    return response()->json([
                        'status' => 6,
                        'message' => 'Proses registrasi akun BKK anda belum selesai, silahkan lanjutkan pengisian profil',
                    ]);
                }
            }
        }
        // end handling unfinish register (pencaker, penyedia, bkk)

        // $unfinish = User::where('email', $request->email)
        //     ->where('is_finished', 0)
        //     ->first();

        $userEmail = User::where('email', $request->email)->first();
        if ($userEmail) {
            return response()->json([
                'status' => 5,
                'message' => 'Email sudah pernah terdaftar',
            ]);
        }

        $userWa = User::where('whatsapp', $request->wa)
            ->whereNull('deleted_at')
            ->first();

        if ($userWa) {
            return response()->json([
                'status' => 0,
                'message' => 'Nomor whatsapp sudah pernah terdaftar',
            ]);
        }

        // create users
        $user = User::create([
            'name' => $request->email,
            'email' => $request->email,
            'whatsapp' => $request->wa,
            'password' => $request->password,
        ]);
        $userId = $user->id;
        $user->syncRoles($role->name);

        $otp = generateOtp();
        $user->update([
            'otp' => $otp,
            // 'otp_created_at' => now()
        ]);

        if ($role->table_name == 'users_pencari') {
            UserPencari::create([
                'user_id' => $userId,
                'ktp' => $userId,
                'name' => $userId,
                'tempat_lahir' => $userId,
                'tanggal_lahir' => now(),
                'gender' => 0,
                'id_provinsi' => $userId,
                'id_kota' => $userId,
                'id_kecamatan' => $userId,
                // 'id_desa' => $request->desa_id,
                'alamat' => $userId,
                'kodepos' => $userId,
                'id_pendidikan' => $userId,
                'id_jurusan' => $userId,
                'tahun_lulus' => $userId,
                'id_status_perkawinan' => 0,
                'id_agama' => $userId,
                'id_jabatan_harapan' => null,
                'foto' => null,
                'status_id' => 1,
                'is_alumni_bkk' => 0,
                'bkk_id' => null,
                'toket' => null,
                'disabilitas' => null,
                'jenis_disabilitas' => null,
                'keterangan_disabilitas' => null,
                'posted_by' => $userId,
                'updated_at' => now(), // Update the timestamp
                'is_diterima' => 0,
                'medsos' => null,
            ]);
        }

        if ($role->table_name == 'users_penyedia') {
            UserPenyedia::create([
                'user_id' => $userId,
                'name' => $userId,
                'luar_negri' => 0,
                'deskripsi' => null,
                'jenis_perusahaan' => 0,
                'nomor_sip3mi' => null,
                'nib' => $userId,
                'id_sektor' => $userId,
                'id_provinsi' => $userId,
                'id_kota' => $userId,
                'id_kecamatan' => $userId,
                // 'id_desa' => $request->desa_id,
                'alamat' => $userId,
                'kodepos' => $userId,
                'telpon' => $userId,
                'jabatan' => $userId,
                'website' => null,
                'status_id' => 1,
                'foto' => null,
                'shared_by_id' => null,
                'posted_by' => $userId,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        if ($role->table_name == 'users_bkk') {
            UserBkk::create([
                'user_id' => $userId,
                'no_sekolah' => $userId,
                'id_sekolah' => 1,
                'name' => $userId,
                'website' => $userId,
                'id_provinsi' => $userId,
                'id_kota' => $userId,
                'id_kecamatan' => $userId,
                'alamat' => $userId,
                'kodepos' => $userId,
                // 'no_bkk' => $request->no_bkk,
                'tanggal_aktif_bkk' => date('Y-m-d H:i:s'),
                'tanggal_non_aktif_bkk' => null,
                'telpon' => $userId,
                'hp' => $userId,
                'contact_person' => $userId,
                'jabatan' => $userId,
                'foto' => null,
                'status_id' => 1,
                'tanggal_register' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        // dd($userWa);
        // sendWa($user->whatsapp, 'Lanjutkan pendaftaran dengan memasukkan Kode OTP berikut : *' . $otp . '*');

        session(['email_registered' => $request->email]);
        session(['user_id_registered' => $userId]);

        // dd(session('email_registered'));

        return response()->json([
            'status' => 1,
            'message' => 'Email dan nomor Whatsapp dapat digunakan',
            'data' => $user,
        ]);
    }

    public function cek_awal_otp(Request $request)
    {

        // $cek = User::where([
        //     ['email', '=', $request->email_registered],
        //     ['otp', '=', $request->otp]
        // ])->first();

        // if (!$cek) {
        //     return response()->json([
        //         'status' => 0,
        //         'message' => 'Kode OTP salah'
        //     ]);
        // }

        return response()->json([
            'status' => 1,
            'message' => 'Verifikasi kode OTP berhasil',
            'session_email' => session('email_registered'),
        ]);
    }

    public function akhir_daftar_akun_bak(Request $request)
    {

        $imel = session('email_registered');
        $user_id_registered = session('user_id_registered');
        $user = User::where('email', $imel)->first();

        // dd($user->id);

        DB::beginTransaction();
        try {
            // create affiliator
            UserPencari::create([
                'user_id' => $user->id,
                'ktp' => $request->nik,
                'name' => $request->nama_lengkap,
                'tempat_lahir' => $request->tempat_lahir,
                'tanggal_lahir' => $request->tanggal_lahir,
                'gender' => $request->gender_id,
                'id_provinsi' => '64',
                'id_kota' => $request->kabkota_id,
                'id_kecamatan' => $request->kecamatan_id,
                // 'id_desa' => $request->desa_id,
                'alamat' => $request->alamat,
                'kodepos' => $request->kodepos,
                'id_pendidikan' => $request->pendidikan_id,
                'id_jurusan' => $request->jurusan_id,
                'tahun_lulus' => $request->tahun_lulus,
                'id_status_perkawinan' => $request->status_perkawinan_id,
                'id_agama' => $request->agama_id,
                'id_jabatan_harapan' => $request->jabatan_harapan_id,
                'foto' => null,
                'status_id' => 1,
                'is_alumni_bkk' => 0,
                'bkk_id' => null,
                'toket' => null,
                'disabilitas' => $request->disabilitas,
                'jenis_disabilitas' => $request->jenis_disabilitas,
                'keterangan_disabilitas' => $request->keterangan_disabilitas,
                'posted_by' => $user->id,
                'created_at' => date('Y-m-d H:i:s'),
                // 'updated_at',
                // 'deleted_at',
                'is_diterima' => 0,
                'medsos' => $request->medsos,
            ]);

            DB::commit();

            return redirect()->to('login')->with('success', 'Berhasil membuat akun silahkan login');
        } catch (\Throwable $th) {
            // DB::rollBack();
            // return back()->with('error', $th->getMessage());
            DB::rollBack();
            Log::error($th);

            // return back()->with('error', $th->getMessage());
            return response()->json([
                'status' => 0,
                'message' => $th->getMessage(),
            ]);
        }
    }

    public function akhir_daftar_akun(Request $request)
    {

        $imel = session('email_registered');
        $user_id_registered = session('user_id_registered');
        $user = User::where('email', $imel)->first();

        // dd($user->id);

        $bkk_id = null;
        $is_alumni_bkk = 0;
        $bkkParam = $request->input('bkk');

        if ($bkkParam !== null && $bkkParam !== '') {
            $bkk_id = short_decode_url($request->input('bkk'));
            $is_alumni_bkk = 1;
        }

        $ex_tambang = '0';
        $exTambangParam = $request->input('ex_tbg');
        if (short_decode_url($exTambangParam) == '1') {
            $ex_tambang = 1;
        }

        // echo json_encode([
        //     'ex_tambang' => $ex_tambang,
        //     'exTambangParam' => $exTambangParam,
        //     'short_decode_urlExTambang' => short_decode_url($exTambangParam),
        // ]);
        // die();

        DB::beginTransaction();
        try {
            // create
            UserPencari::where('user_id', $user->id)
                ->update([
                    'ktp' => $request->nik,
                    'name' => $request->nama_lengkap,
                    'tempat_lahir' => $request->tempat_lahir,
                    'tanggal_lahir' => $request->tanggal_lahir,
                    'gender' => $request->gender_id,
                    'id_provinsi' => '64',
                    'id_kota' => $request->kabkota_id,
                    'id_kecamatan' => $request->kecamatan_id,
                    // 'id_desa' => $request->desa_id,
                    'alamat' => $request->alamat,
                    'kodepos' => $request->kodepos,
                    'id_pendidikan' => $request->pendidikan_id,
                    'id_jurusan' => $request->jurusan_id,
                    'tahun_lulus' => $request->tahun_lulus,
                    'id_status_perkawinan' => $request->status_perkawinan_id,
                    'id_agama' => $request->agama_id,
                    'id_jabatan_harapan' => $request->jabatan_harapan_id,
                    'foto' => null,
                    'status_id' => 1,
                    'is_alumni_bkk' => $is_alumni_bkk,
                    'bkk_id' => $bkk_id,
                    'toket' => null,
                    'disabilitas' => $request->disabilitas,
                    'jenis_disabilitas' => $request->jenis_disabilitas,
                    'keterangan_disabilitas' => $request->keterangan_disabilitas,
                    'posted_by' => $user->id,
                    'updated_at' => now(), // Update the timestamp
                    'is_diterima' => 0,
                    'medsos' => $request->medsos,
                    'ex_tambang' => $ex_tambang,
                ]);

            User::where('id', $user->id)
                ->update([
                    'is_finished' => 1,
                ]);

            DB::commit();

            return redirect()->to('login')->with('success', 'Berhasil membuat akun silahkan login');
        } catch (\Throwable $th) {
            // DB::rollBack();
            // return back()->with('error', $th->getMessage());
            DB::rollBack();
            Log::error($th);

            // return back()->with('error', $th->getMessage());
            return response()->json([
                'status' => 0,
                'message' => $th->getMessage(),
            ]);
        }
    }

    public function akhir_daftar_akun_perush(Request $request)
    {
        $imel = session('email_registered');
        $user = User::where('email', $imel)->first();

        // dd($user->id);

        $bkk_id = null;
        // $is_alumni_bkk = 0;
        $bkkParam = $request->input('bkk');

        if ($bkkParam !== null && $bkkParam !== '') {
            $bkk_id = short_decode_url($request->input('bkk'));
            // $is_alumni_bkk = 1;
        }

        DB::beginTransaction();
        try {
            // create affiliator
            // UserPenyedia::create([
            UserPenyedia::where('user_id', $user->id)
                ->update([
                    // 'user_id' => $user->id,
                    'name' => $request->nama_perusahaan,
                    'luar_negri' => $request->luar_negri,
                    'deskripsi' => $request->deskripsi,
                    'jenis_perusahaan' => $request->jenis_perusahaan,
                    'nomor_sip3mi' => null,
                    'nib' => $request->nib,
                    'id_sektor' => $request->sektor_id,
                    'id_provinsi' => $request->provinsi_id,
                    'id_kota' => $request->kabkota_id,
                    'id_kecamatan' => $request->kecamatan_id,
                    // 'id_desa' => $request->desa_id,
                    'alamat' => $request->alamat,
                    'kodepos' => $request->kodepos,
                    'telpon' => $request->telpon,
                    'jabatan' => $request->jabatan,
                    'website' => $request->website,
                    'status_id' => 1,
                    'foto' => null,
                    'by_bkk_id' => $bkk_id,
                    'shared_by_id' => null,
                    'posted_by' => $user->id,
                    'created_at' => date('Y-m-d H:i:s'),
                    // 'updated_at',
                    // 'deleted_at',
                ]);

            User::where('id', $user->id)
                ->update([
                    'is_finished' => 1,
                ]);

            DB::commit();

            return redirect()->to('login')->with('success', 'Berhasil membuat akun perusahaan silahkan login');
        } catch (\Throwable $th) {
            // DB::rollBack();
            // return back()->with('error', $th->getMessage());
            DB::rollBack();
            Log::error($th);

            // return back()->with('error', $th->getMessage());
            return response()->json([
                'status' => 0,
                'message' => $th->getMessage(),
            ]);
        }
    }

    public function akhir_daftar_akun_bkk(Request $request)
    {
        $imel = session('email_registered');
        $user = User::where('email', $imel)->first();

        // dd($user->id);

        DB::beginTransaction();
        try {
            // create affiliator
            // UserBkk::create([
            UserBkk::where('user_id', $user->id)
                ->update([
                    // 'user_id' => $user->id,
                    'no_sekolah' => $request->no_sekolah,
                    'id_sekolah' => $request->id_sekolah,
                    'name' => $request->name,
                    'website' => $request->website,
                    'id_provinsi' => $request->provinsi_id,
                    'id_kota' => $request->kabkota_id,
                    'id_kecamatan' => $request->kecamatan_id,
                    'alamat' => $request->alamat,
                    'kodepos' => $request->kodepos,
                    // 'no_bkk' => $request->no_bkk,
                    'tanggal_aktif_bkk' => date('Y-m-d H:i:s'),
                    'tanggal_non_aktif_bkk' => null,
                    'telpon' => $request->telpon,
                    'hp' => $request->hp,
                    'contact_person' => $request->contact_person,
                    'jabatan' => $request->jabatan,
                    'foto' => null,
                    'status_id' => 1,
                    'tanggal_register' => date('Y-m-d H:i:s'),
                    'created_at' => date('Y-m-d H:i:s'),
                    // 'updated_at',
                    // 'deleted_at',
                ]);

            User::where('id', $user->id)
                ->update([
                    'is_finished' => 1,
                ]);

            DB::commit();

            return redirect()->to('login')->with('success', 'Berhasil membuat akun BKK silahkan login');
        } catch (\Throwable $th) {
            // DB::rollBack();
            // return back()->with('error', $th->getMessage());
            DB::rollBack();
            Log::error($th);

            // return back()->with('error', $th->getMessage());
            return response()->json([
                'status' => 0,
                'message' => $th->getMessage(),
            ]);
        }
    }

    public function getKabkotaByProv($prov_id)
    {
        $kabkota = DB::table('etam_kabkota')->where('province_id', $prov_id)->get();

        return response()->json($kabkota);
    }

    public function getKecamatanByKabkota($kabkota_id)
    {
        // Misal mengambil data dari tabel 'etam_kecamatan' berdasarkan kabkota_id
        $kecamatan = DB::table('etam_kecamatan')->where('regency_id', $kabkota_id)->get();

        return response()->json($kecamatan);
    }

    public function getDesaByKec($kec_id)
    {
        $desa = DB::table('etam_desa')->where('district_id', $kec_id)->get();

        return response()->json($desa);
    }

    public function getJurusanByPendidikan($pendidikan_id)
    {
        $pendidikan = DB::table('etam_jurusan')->where('id_pendidikans', $pendidikan_id)->get();

        return response()->json($pendidikan);
    }

    public function pengawasanPjk3(Request $request)
    {
        $namaAlat = $request->input('nama_alat');

        $pengawasan = EtamPengawasanK3Ajuan::query()
            ->with(['penyedia.penyedia', 'kategori', 'jenis'])
            ->whereNull('deleted_at')
            ->when($namaAlat, fn ($query) => $query->where('nama_alat', 'like', '%' . $namaAlat . '%'))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('depan.depan_pengawasan_pjk3', compact('pengawasan'));
    }

    public function hiPengesahanPeraturan(Request $request)
    {
        $nomor = $request->input('nomor');

        $ajuan = EtamHiPpAjuan::query()
            ->with(['jenisAjuan', 'perusahaan.penyedia'])
            ->whereNull('deleted_at')
            ->when($nomor, fn ($query) => $query->where(function ($query) use ($nomor) {
                $query->where('nomor', 'like', '%' . $nomor . '%')
                    ->orWhere('nomor_sk', 'like', '%' . $nomor . '%');
            }))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('depan.depan_hi_pengesahan_peraturan', compact('ajuan'));
    }
}
