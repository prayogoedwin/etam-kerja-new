<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Ak1Controller;
// Replace with your actual namespace
use App\Http\Controllers\Ak1PencariController;
use App\Http\Controllers\AlumniController;
use App\Http\Controllers\Api\Integrasi\AuthController as IntegrasiAuthController;
use App\Http\Controllers\Api\Integrasi\DokumentasiController as IntegrasiDokumentasiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackController;
use App\Http\Controllers\BkkAdminController;
use App\Http\Controllers\BkkController;
use App\Http\Controllers\BkkPenyediaController;
use App\Http\Controllers\BLK\BlkController;
use App\Http\Controllers\BLK\FormTemplateController;
use App\Http\Controllers\BLK\PelatihanController;
use App\Http\Controllers\BLK\PesertaController;
use App\Http\Controllers\BLK\PesertaFormController;
use App\Http\Controllers\BLK\TtdController;
use App\Http\Controllers\BLK\UserBlkController;
use App\Http\Controllers\BLK\WawancaraPetugasController;
use App\Http\Controllers\DashboardEksekutifController;
use App\Http\Controllers\DashboardEksekutifKabkotaController;
use App\Http\Controllers\DashboardPimpinanController;
use App\Http\Controllers\DepanController;
use App\Http\Controllers\DiterimaPencariController;
use App\Http\Controllers\Dokumentasi;
use App\Http\Controllers\EtamBeritaController;
use App\Http\Controllers\EtamFaqController;
use App\Http\Controllers\EtamGaleriController;
use App\Http\Controllers\EtamInfografisController;
use App\Http\Controllers\HI\PP\AdmBidangPpController;
use App\Http\Controllers\HI\PP\KabidBidangPpController;
use App\Http\Controllers\HI\PP\KasiBidangPpController;
use App\Http\Controllers\HI\PP\PenyediaPpController;
use App\Http\Controllers\HistoryLamaranPencariController;
use App\Http\Controllers\HistoryPelatihanPencariController;
use App\Http\Controllers\JobFairController;
use App\Http\Controllers\LowonganAdminController;
use App\Http\Controllers\LowonganController;
use App\Http\Controllers\LowonganPencariController;
use App\Http\Controllers\MagangDnController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PenempatanController;
use App\Http\Controllers\Pengawasan\K3\AdminBidangK3Controller;
use App\Http\Controllers\Pengawasan\K3\KabidK3Controller;
use App\Http\Controllers\Pengawasan\K3\KadisK3Controller;
use App\Http\Controllers\Pengawasan\K3\KasiK3Controller;
use App\Http\Controllers\Pengawasan\K3\MasterK3Controller;
use App\Http\Controllers\Pengawasan\K3\PenyediaK3Controller;
use App\Http\Controllers\Pengawasan\Pjk3\AdminPjk3Controller;
use App\Http\Controllers\Pengawasan\Pjk3\AdminSuketController;
use App\Http\Controllers\Pengawasan\Pjk3\PenyediaPjk3Controller;
use App\Http\Controllers\Pengawasan\Pjk3\PenyediaSuketController;
use App\Http\Controllers\PerusahaanController;
use App\Http\Controllers\PortalAdminController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ProfilBkkController;
use App\Http\Controllers\ProfilPencariController;
use App\Http\Controllers\ProfilPenyediaController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\StrukturController;
use App\Http\Controllers\TestMailController;
use App\Http\Controllers\Tte\TteController;
use App\Http\Controllers\UserBkkController;
use App\Http\Controllers\UserIntegrasiController;
use App\Http\Controllers\UserPencariController;
use App\Http\Controllers\UserPenyediaController;
use App\Http\Middleware\CheckUserRole;
use App\Http\Middleware\TrackVisitors;
use Illuminate\Support\Facades\Route;

// Route::get('/', function () {
//     return view('depan.depan_index');
// });

Route::get('/', [DepanController::class, 'index'])->middleware(TrackVisitors::class);

// Portal layanan (publik)
Route::get('/portal', [PortalController::class, 'index'])->name('portal.index');
Route::get('/portal/{slug}', [PortalController::class, 'layanan'])->name('portal.layanan');

Route::get('/test-mail', [TestMailController::class, 'send']);

Route::get('/depan/bkk', [DepanController::class, 'bkk']);
Route::get('/depan/login', [DepanController::class, 'login']);
Route::get('/depan/register', [DepanController::class, 'register']);
Route::get('depan/lowongan-kerja', [DepanController::class, 'lowongan_kerja'])->name('depan.lowongan-kerja');
Route::get('/depan/lowongan-kerja-disabilitas', [DepanController::class, 'lowongan_kerja_disabilitas']);
Route::get('depan/lowongan-magang', [DepanController::class, 'lowongan_magang'])->name('depan.lowongan-magang');
Route::get('depan/lowongan-magang-pemerintah', [DepanController::class, 'lowongan_magang_pemerintah'])->name('depan.lowongan-magang-pemerintah');
Route::get('/depan/lowongan-detail/{id}', [DepanController::class, 'lowongan_show'])->name('lowongan.show');
Route::get('/depan/lowongan-detail/{id}/daftar', [DepanController::class, 'lowongan_daftar'])->name('depan.lowongan.daftar');
Route::get('/depan/infografis', [DepanController::class, 'infografis']);
Route::get('/depan/galeri', [DepanController::class, 'galeri']);
Route::get('/depan/jobfair', [DepanController::class, 'jobfair']);
Route::get('/depan/jobfair/{id}', [DepanController::class, 'jobfair_show'])->name('jobfairfront.show');
Route::get('/depan/pelatihan', [DepanController::class, 'pelatihan'])->name('depan.pelatihan');
Route::get('/depan/pelatihan/{id}', [DepanController::class, 'pelatihan_show'])->name('depan.pelatihan.show');
Route::get('/depan/pelatihan/{id}/daftar', [DepanController::class, 'pelatihan_daftar'])->name('depan.pelatihan.daftar');
Route::get('/depan/pelatihan/{id}/wawancara-pertanyaan', [WawancaraPetugasController::class, 'pertanyaan'])->name('blk.wawancara.petugas.pertanyaan');
Route::get('/depan/pelatihan/{id}/wawancara-petugas', [WawancaraPetugasController::class, 'loginForm'])->name('blk.wawancara.petugas.login');
Route::post('/depan/pelatihan/{id}/wawancara-petugas', [WawancaraPetugasController::class, 'login'])->name('blk.wawancara.petugas.login.store');
Route::post('/depan/pelatihan/{id}/wawancara-petugas/logout', [WawancaraPetugasController::class, 'logout'])->name('blk.wawancara.petugas.logout');
Route::get('/depan/pelatihan/{id}/wawancara-petugas/form', [WawancaraPetugasController::class, 'form'])->name('blk.wawancara.petugas.form');
Route::post('/depan/pelatihan/{id}/wawancara-petugas/form', [WawancaraPetugasController::class, 'store'])->name('blk.wawancara.petugas.store');
Route::get('/depan/berita', [DepanController::class, 'berita']);
Route::get('/depan/berita/{id}', [DepanController::class, 'show'])->name('berita.show');
Route::post('/depan/daftar-akun', [DepanController::class, 'daftar_akun'])->name('daftar-akun');
Route::get('/depan/daftar', [DepanController::class, 'daftar']); // with role
Route::post('/depan/cek-awal-akun', [DepanController::class, 'cek_awal_akun'])->name('cek-awal-akun');
Route::post('/depan/cek-awal-otp', [DepanController::class, 'cek_awal_otp'])->name('cek-awal-otp');
Route::get('/depan/getkecamatanbyid/{kabkota_id}', [DepanController::class, 'getKecamatanByKabkota'])->name('get-kecamatan-bykabkota');
Route::get('/depan/getdesabyid/{kec_id}', [DepanController::class, 'getDesaByKec'])->name('get-desa-bykecamatan');
Route::get('/depan/getjurusanbyid/{pendidikan_id}', [DepanController::class, 'getJurusanByPendidikan'])->name('get-jurusan-bypendidikan');
Route::post('/depan/akhir_daftar-akun', [DepanController::class, 'akhir_daftar_akun'])->name('akhir-daftar-akun');
Route::post('/depan/akhir_daftar-akun-perush', [DepanController::class, 'akhir_daftar_akun_perush'])->name('akhir-daftar-akun-perush');
Route::post('/depan/akhir_daftar-akun-bkk', [DepanController::class, 'akhir_daftar_akun_bkk'])->name('akhir-daftar-akun-bkk');
Route::get('/depan/getkabkotabyid/{prov_id}', [DepanController::class, 'getKabkotaByProv'])->name('get-kabkota-byprov');
Route::get('/getpendidikans', function () {
    $pendidikan = getPendidikan(); // Panggil fungsi helper

    return response()->json($pendidikan); // Kembalikan data sebagai JSON
})->name('get-all-pendidikan');

// Route::get('/captcha', function () {
//     return response()->json(['captcha' => captcha_src()]);
// });

Route::middleware(['auth'])->group(function () {

    // Notification routes
    Route::get('/notifications', [App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/get', [App\Http\Controllers\NotificationController::class, 'getNotifications'])->name('notifications.get');
    Route::post('/notifications/read/{id}', [App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('notifications.readAll');
    Route::delete('/notifications/{id}', [App\Http\Controllers\NotificationController::class, 'destroy'])->name('notifications.destroy');
});

Route::get('/captcha', function () {
    // Menghasilkan gambar CAPTCHA baru
    $captcha = captcha_src(); // Mendapatkan URL gambar CAPTCHA

    return response()->json(['captcha' => $captcha]); // Mengembalikan URL gambar sebagai JSON
});

Route::prefix('dapur')->middleware('auth')->group(function () {

    Route::get('/lowongan/pending-count', [NotificationController::class, 'getPendingLowonganCount'])->name('lowongan.pending.count')->middleware('auth');

    Route::get('/rekap31', [RekapController::class, 'ak3titik1'])->name('rekap.ak31');
    Route::get('/rekap32', [RekapController::class, 'ak3titik2'])->name('rekap.ak32');
    Route::get('/rekap33', [RekapController::class, 'ak3titik3'])->name('rekap.ak33');
    Route::get('/rekap34', [RekapController::class, 'ak3titik4'])->name('rekap.ak34');
    Route::get('/rekap35', [RekapController::class, 'ak3titik5'])->name('rekap.ak35');
    Route::get('/rekap36', [RekapController::class, 'ak3titik6'])->name('rekap.ak36');
    Route::get('/rekap37', [RekapController::class, 'ak3titik7'])->name('rekap.ak37');
    Route::get('/rekap38', [RekapController::class, 'ak3titik8'])->name('rekap.ak38');

    // Job Fair Routes
    Route::get('/jobfair', [JobFairController::class, 'index'])->name('jobfair.index');
    Route::post('/jobfair', [JobFairController::class, 'store'])->name('jobfair.store');
    Route::get('/jobfair/{id}', [JobFairController::class, 'show'])->name('jobfair.show');
    Route::put('/jobfair/{id}', [JobFairController::class, 'update'])->name('jobfair.update');
    Route::delete('/jobfair/{id}', [JobFairController::class, 'destroy'])->name('jobfair.destroy');

    // Additional Routes
    Route::post('/jobfair/{id}/verifikasi', [JobFairController::class, 'verifikasi'])->name('jobfair.verifikasi');
    Route::post('/jobfair/{id}/unverifikasi', [JobFairController::class, 'unverifikasi'])->name('jobfair.unverifikasi');
    Route::post('/jobfair/{id}/toggle-status', [JobFairController::class, 'toggleStatus'])->name('jobfair.toggle-status');
    Route::get('/jobfair-users', [JobFairController::class, 'getUsers'])->name('jobfair.users');

    Route::get('/jobfair-penyedia-kerja', [JobFairController::class, 'getPenyediaKerja'])->name('jobfair.penyedia-kerja');

    // Routes untuk Perusahaan Job Fair
    Route::get('/jobfair/{jobfair}/perusahaan', [JobFairController::class, 'perusahaan'])->name('jobfair.perusahaan');
    Route::post('/jobfair/{jobfair}/perusahaan', [JobFairController::class, 'storePerusahaan'])->name('jobfair.perusahaan.store');
    Route::post('/jobfair/{jobfair}/join', [JobFairController::class, 'joinJobFair'])->name('jobfair.join'); // untuk perusahaan daftar sendiri
    Route::get('/jobfair/{jobfair}/perusahaan/{id}', [JobFairController::class, 'showPerusahaan'])->name('jobfair.perusahaan.show');
    Route::put('/jobfair/{jobfair}/perusahaan/{id}', [JobFairController::class, 'updatePerusahaan'])->name('jobfair.perusahaan.update');
    Route::delete('/jobfair/{jobfair}/perusahaan/{id}', [JobFairController::class, 'destroyPerusahaan'])->name('jobfair.perusahaan.destroy');
    Route::post('/jobfair/{jobfair}/perusahaan/{id}/change-status', [JobFairController::class, 'changeStatusPerusahaan'])->name('jobfair.perusahaan.change-status');

    Route::get('jobfair/{jobfairId}/perusahaan/{userId}/lowongan', [JobFairController::class, 'lowongan'])->name('jobfair.lowongan');
    Route::post('jobfair/{jobfairId}/perusahaan/{userId}/lowongan', [JobFairController::class, 'storeLowongan'])->name('jobfair.lowongan.store');
    Route::get('jobfair/{jobfairId}/perusahaan/{userId}/lowongan/{id}', [JobFairController::class, 'showLowongan'])->name('jobfair.lowongan.show');
    Route::post('jobfair/{jobfairId}/perusahaan/{userId}/lowongan/{id}', [JobFairController::class, 'updateLowongan'])->name('jobfair.lowongan.update');
    Route::delete('jobfair/{jobfairId}/perusahaan/{userId}/lowongan/{id}', [JobFairController::class, 'destroyLowongan'])->name('jobfair.lowongan.destroy');

    // Helper Routes
    Route::get('api/jobfair/get-all-pendidikan', [JobFairController::class, 'getAllPendidikan'])->name('jobfair.get-all-pendidikan');
    Route::get('get-jurusan-bypendidikan/{id}', [JobFairController::class, 'getJurusanByPendidikan'])->name('get-jurusan-bypendidikan-jobfair');

    Route::get('/api/get-penyedia-kerja', [JobFairController::class, 'getPenyediaKerjaList'])->name('api.penyedia-kerja');

    // Magang Dn Routes
    Route::get('/magang_dn', [MagangDnController::class, 'index'])->name('magang_dn.index');
    Route::post('/magang_dn', [MagangDnController::class, 'store'])->name('magang_dn.store');
    Route::get('/magang_dn/{id}', [MagangDnController::class, 'show'])->name('magang_dn.show');
    Route::put('/magang_dn/{id}', [MagangDnController::class, 'update'])->name('magang_dn.update');
    Route::delete('/magang_dn/{id}', [MagangDnController::class, 'destroy'])->name('magang_dn.destroy');

    // Additional Magang Dn Routes
    Route::post('/magang_dn/{id}/verifikasi', [MagangDnController::class, 'verifikasi'])->name('magang_dn.verifikasi');
    Route::post('/magang_dn/{id}/unverifikasi', [MagangDnController::class, 'unverifikasi'])->name('magang_dn.unverifikasi');
    Route::post('/magang_dn/{id}/toggle-status', [MagangDnController::class, 'toggleStatus'])->name('magang_dn.toggle-status');
    Route::get('/magang_dn-users', [MagangDnController::class, 'getUsers'])->name('magang_dn.users');
    Route::get('/magang_dn-penyedia-kerja', [MagangDnController::class, 'getPenyediaKerja'])->name('magang_dn.penyedia-kerja');

    // Routes untuk Perusahaan Magang Dn
    Route::get('/magang_dn/{magang}/perusahaan', [MagangDnController::class, 'perusahaan'])->name('magang_dn.perusahaan');
    Route::post('/magang_dn/{magang}/perusahaan', [MagangDnController::class, 'storePerusahaan'])->name('magang_dn.perusahaan.store');
    Route::post('/magang_dn/{magang}/join', [MagangDnController::class, 'joinMagang'])->name('magang_dn.join'); // untuk perusahaan daftar sendiri
    Route::get('/magang_dn/{magang}/perusahaan/{id}', [MagangDnController::class, 'showPerusahaan'])->name('magang_dn.perusahaan.show');
    Route::put('/magang_dn/{magang}/perusahaan/{id}', [MagangDnController::class, 'updatePerusahaan'])->name('magang_dn.perusahaan.update');
    Route::delete('/magang_dn/{magang}/perusahaan/{id}', [MagangDnController::class, 'destroyPerusahaan'])->name('magang_dn.perusahaan.destroy');
    Route::post('/magang_dn/{magang}/perusahaan/{id}/change-status', [MagangDnController::class, 'changeStatusPerusahaan'])->name('magang_dn.perusahaan.change-status');

    Route::get('magang_dn/{magangId}/perusahaan/{userId}/lowongan', [MagangDnController::class, 'lowongan'])->name('magang_dn.lowongan');
    Route::post('magang_dn/{magangId}/perusahaan/{userId}/lowongan', [MagangDnController::class, 'storeLowongan'])->name('magang_dn.lowongan.store');
    // Route::get('magang_dn/{magangId}/perusahaan/{userId}/lowongan/{id}', [MagangDnController::class, 'showLowongan'])->name('jobfair.lowongan.show');
    Route::post('magang_dn/{magangId}/perusahaan/{userId}/lowongan/{id}', [MagangDnController::class, 'updateLowongan'])->name('magang_dn.lowongan.update');
    // Route::delete('magang_dn/{magangId}/perusahaan/{userId}/lowongan/{id}', [MagangDnController::class, 'destroyLowongan'])->name('jobfair.lowongan.destroy');

    // route untuk admin
    Route::get('/dashboard', [BackController::class, 'index'])->name('dashboard');
    Route::get('/sample', [BackController::class, 'sample'])->name('sample');
    Route::get('/dashboard/sample-suket/draft/{dok}', [BackController::class, 'sampleSuketDraft'])->name('dashboard.sample-suket.draft');
    Route::get('/dashboard/sample-suket/ds-pdf/{dok}', [BackController::class, 'sampleSuketDsPdf'])->name('dashboard.sample-suket.ds-pdf');
    Route::prefix('setting')->middleware(CheckUserRole::class.':super-admin,admin-provinsi')->group(function () {
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::get('/struktur', [StrukturController::class, 'index'])->name('struktur.index');
        Route::get('/struktur/{id}', [StrukturController::class, 'show'])->name('struktur.show');
        Route::put('/struktur/{id}', [StrukturController::class, 'update'])->name('struktur.update');

        Route::get('/faqs', [EtamFaqController::class, 'index'])->name('faq.index');
        Route::post('/faq/add', [EtamFaqController::class, 'store'])->name('faq.add');
        Route::get('/faq/get/{id}', [EtamFaqController::class, 'getData'])->name('faq.detail');
        Route::delete('/faq/delete/{id}', [EtamFaqController::class, 'softdelete'])->name('faq.softdelete');
        Route::put('/faq/update/{id}', [EtamFaqController::class, 'update'])->name('faq.update');

        Route::get('/infografis', [EtamInfografisController::class, 'index'])->name('infografis.index');
        Route::post('/infografis/add', [EtamInfografisController::class, 'store'])->name('infografis.add');
        Route::get('/infografis/{id}', [EtamInfografisController::class, 'edit'])->name('infografis.edit');
        Route::put('/infografis/update/{id}', [EtamInfografisController::class, 'update'])->name('infografis.update');
        Route::delete('/infografis/delete/{id}', [EtamInfografisController::class, 'destroy'])->name('infografis.destroy');

        Route::get('/galeri', [EtamGaleriController::class, 'index'])->name('galeri.index');
        Route::post('/galeri/add', [EtamGaleriController::class, 'store'])->name('galeri.add');
        Route::get('/galeri/{id}', [EtamGaleriController::class, 'edit'])->name('galeri.edit');
        Route::put('/galeri/update/{id}', [EtamGaleriController::class, 'update'])->name('galeri.update');
        Route::delete('/galeri/delete/{id}', [EtamGaleriController::class, 'destroy'])->name('galeri.destroy');

        Route::get('/berita', [EtamBeritaController::class, 'index'])->name('berita.index');
        Route::post('/berita/add', [EtamBeritaController::class, 'store'])->name('berita.add');
        Route::get('/berita/{id}/edit', [EtamBeritaController::class, 'edit'])->name('berita.edit');
        Route::put('/berita/{id}', [EtamBeritaController::class, 'update'])->name('berita.update');
        Route::delete('/berita/delete/{id}', [EtamBeritaController::class, 'destroy'])->name('berita.destroy');
    });

    // Setting portal & layanan portal: super-admin & admin-provinsi
    Route::prefix('setting/portal')->middleware(CheckUserRole::class.':super-admin,admin-provinsi')->group(function () {
        Route::get('/', [PortalAdminController::class, 'setting'])->name('portal.setting');
        Route::put('/', [PortalAdminController::class, 'updateSetting'])->name('portal.setting.update');
        Route::get('/layanan', [PortalAdminController::class, 'index'])->name('portal.layanan.index');
        Route::post('/layanan', [PortalAdminController::class, 'store'])->name('portal.layanan.store');
        Route::get('/layanan/{id}', [PortalAdminController::class, 'show'])->name('portal.layanan.show');
        Route::put('/layanan/{id}', [PortalAdminController::class, 'update'])->name('portal.layanan.update');
        Route::delete('/layanan/{id}', [PortalAdminController::class, 'destroy'])->name('portal.layanan.destroy');
    });

    // Route::prefix('users')->group(function () {
    Route::prefix('users')->middleware(CheckUserRole::class.':super-admin,admin-provinsi,admin-kabkota,admin-kabkota-officer')->group(function () {

        Route::get('/admin', [AdminController::class, 'index'])->name('admin.index');
        Route::get('/struktur-by-lokasi', [AdminController::class, 'strukturByLokasi'])->name('admin.struktur-by-lokasi');
        Route::post('/admin/add', [AdminController::class, 'store'])->name('admin.add');
        Route::get('/admin/get/{id}', [AdminController::class, 'getAdmin'])->name('admin.detail');
        Route::put('/admin/update/{id}', [AdminController::class, 'update'])->name('admin.update');
        Route::delete('/admin/delete/{id}', [AdminController::class, 'softdelete'])->name('admin.softdelete');
        Route::put('/admin/reset/{id}', [AdminController::class, 'reset'])->name('admin.reset');

        Route::get('/pencari', [UserPencariController::class, 'index'])->name('userpencari.index');
        Route::delete('/pencari/delete/{id}', [UserPencariController::class, 'softdelete'])->name('userpencari.softdelete');
        Route::put('/pencari/reset/{id}', [UserPencariController::class, 'reset'])->name('userpencari.reset');

        Route::get('/penyedia', [UserPenyediaController::class, 'index'])->name('userpenyedia.index');
        Route::delete('/penyedia/delete/{id}', [UserPenyediaController::class, 'softdelete'])->name('userpenyedia.softdelete');
        Route::put('/penyedia/reset/{id}', [UserPenyediaController::class, 'reset'])->name('userpenyedia.reset');

        Route::get('/bkk', [UserBkkController::class, 'index'])->name('userbkk.index');
        Route::put('/bkk/reset/{id}', [UserBkkController::class, 'reset'])->name('userbkk.reset');
        Route::delete('/bkk/delete/{id}', [UserBkkController::class, 'softdelete'])->name('userbkk.softdelete');

        Route::get('/integrasi', [UserIntegrasiController::class, 'index'])->name('userintegrasi.index');
        Route::get('/integrasi/generate', [UserIntegrasiController::class, 'generateCredentials'])->name('userintegrasi.generate');
        Route::post('/integrasi/add', [UserIntegrasiController::class, 'store'])->name('userintegrasi.add');
        Route::get('/integrasi/get/{id}', [UserIntegrasiController::class, 'show'])->name('userintegrasi.detail');
        Route::put('/integrasi/update/{id}', [UserIntegrasiController::class, 'update'])->name('userintegrasi.update');
        Route::put('/integrasi/regen-key/{id}', [UserIntegrasiController::class, 'regenerateKey'])->name('userintegrasi.regen');
        Route::delete('/integrasi/delete/{id}', [UserIntegrasiController::class, 'destroy'])->name('userintegrasi.delete');
    });

    Route::prefix('datas')->middleware(CheckUserRole::class.':super-admin,admin-provinsi,admin-kabkota,admin-kabkota-officer')->group(function () {

        Route::get('/pencari', [UserPencariController::class, 'data'])->name('datapencari.index');
        Route::get('/pencari-extambang', [UserPencariController::class, 'dataExtambang'])->name('datapencariextambang.index'); // ex tambang
        Route::get('/pencari-disabilitas', [UserPencariController::class, 'dataDisabilitas'])->name('datapencaridisabilitas.index');
        Route::get('/datapencari/export-csv', [UserPencariController::class, 'exportCsv'])->name('datapencari.exportCsv');
        Route::get('/datapencari-disabilitas/export-csv', [UserPencariController::class, 'exportCsvDisabilitas'])->name('datapencaridisabilitas.exportCsv');

        Route::get('/pencari-unfinish', [UserPencariController::class, 'data_unfinish'])->name('datapencariunfinish.index');
        Route::post('/pencari-unfinish/bulk_deletepencari', [UserPencariController::class, 'bulk_deletepencariunfinish'])->name('bulkdelete.pencariunfinish');

        Route::get('/penyedia', [UserPenyediaController::class, 'data'])->name('datapenyedia.index');
        Route::get('/datapenyedia/export-csv', [UserPenyediaController::class, 'exportCsv'])->name('datapenyedia.exportCsv');

        Route::get('/penyedia-unfinish', [UserPenyediaController::class, 'data_unfinish'])->name('datapenyediaunfinish.index');
        Route::post('/penyedia-unfinish/bulk_deletepenyedia', [UserPenyediaController::class, 'bulk_deletepenyediaunfinish'])->name('bulkdelete.penyediaunfinish');

        Route::get('/bkk', [BkkAdminController::class, 'index'])->name('bkk.admin.index');
        Route::get('/bkk/export-csv', [BkkAdminController::class, 'exportCsv'])->name('databkk.exportCsv');
        Route::get('/bkk/alumni/{id}', [BkkAdminController::class, 'data_alumni'])->name('bkk.adminalumni.index');

        Route::get('/bkk-unfinish', [BkkAdminController::class, 'data_unfinish'])->name('databkkunfinish.index');
        Route::post('/bkk-unfinish/bulk_deletepenyedia', [BkkAdminController::class, 'bulk_deletebkkunfinish'])->name('bulkdelete.bkkunfinish');
    });

    Route::prefix('penyedias')->middleware(CheckUserRole::class.':super-admin,admin-provinsi,admin-kabkota,admin-kabkota-officer,penyedia-kerja')->group(function () {
        Route::get('/lowongan', [LowonganController::class, 'index'])->name('lowongan.index');
        Route::post('/lowongan/add', [LowonganController::class, 'store'])->name('lowongan.add');
        Route::get('/lowongan/detail/{id}', [LowonganController::class, 'show'])->name('lowongan.detail');
        Route::put('/lowongan/update/{id}', [LowonganController::class, 'update'])->name('lowongan.update');
        Route::get('/lowongan/pelamar/{id}', [LowonganController::class, 'pelamar'])->name('lowongan.pelamar');
        // Route::get('/lowongan/pelamar/{id}', [LowonganController::class, 'pelamar'])->name('lowongan.pelamar');
        Route::get('/lowongan/download-pelamar/{id}', [LowonganController::class, 'downloadPelamar'])->name('lowongan.download-pelamar');
        Route::get('/lowongan/detail_pelamar/{id}', [LowonganController::class, 'detailpelamar'])->name('lowongan.detailpelamar');

        // Route::post('/lowongan/bulk_updatepelamar', [LowonganController::class, 'bulkupdatepelamar'])->middleware('check.role:penyedia-kerja')->name('bulk.update.pelamar');
        Route::post('/lowongan/bulk_updatepelamar', [LowonganController::class, 'bulkupdatepelamar'])->name('bulk.update.pelamar');
        Route::delete('/lowongan/delete/{id}', [LowonganController::class, 'softdelete'])->name('lowongan.softdelete');

        Route::get('/profil', [ProfilPenyediaController::class, 'index'])->name('profil.penyedia.index');
        Route::put('/profil/update/{id}', [ProfilPenyediaController::class, 'update'])->name('profil.penyedia.update');
        Route::get('/bkk', [BkkPenyediaController::class, 'index'])->name('bkk.penyedia.index');
        Route::get('/pencari_diterima', [DiterimaPencariController::class, 'index'])->name('pencari_diterima.index');

        // HI
        // modul PP

        // Route::get('/peraturan-perusahaan', [PenyediaPpController::class, 'index'])->name('hi.pp.penyedia.index');
        // Route::get('/peraturan-perusahaan/tambah', [PenyediaPpController::class, 'create'])->name('hi.pp.penyedia.tambah');
        // Route::post('/peraturan-perusahaan/store', [PenyediaPpController::class, 'store'])->name('hi.pp.penyedia.store');
        // Route::get('/peraturan-perusahaan/edit/{id}',   [PenyediaPpController::class, 'edit'])->name('hi.pp.penyedia.edit');
        // Route::post('/peraturan-perusahaan/update/{id}', [PenyediaPpController::class, 'update'])->name('hi.pp.penyedia.update');
        // Route::delete('/peraturan-perusahaan/destroy/{id}', [PenyediaPpController::class, 'destroy'])->name('hi.pp.penyedia.destroy');

        Route::prefix('peraturan-perusahaan')->name('hi.pp.penyedia.')->group(function () {
            Route::get('/', [PenyediaPpController::class, 'index'])->name('index');
            Route::get('/tambah', [PenyediaPpController::class, 'create'])->name('tambah');
            Route::post('/store', [PenyediaPpController::class, 'store'])->name('store');
            Route::get('/edit/{id}', [PenyediaPpController::class, 'editForm'])->name('edit');
            Route::post('/update/{id}', [PenyediaPpController::class, 'update'])->name('update');
            Route::get('/revisi/{id}', [PenyediaPpController::class, 'revisiForm'])->name('revisi');
            Route::post('/update-revisi/{id}', [PenyediaPpController::class, 'updateRevisi'])->name('updaterevisi');
            Route::delete('/destroy/{id}', [PenyediaPpController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('pengawasan-k3')->name('pengawasan.k3.penyedia.')->group(function () {
            Route::get('/', [PenyediaK3Controller::class, 'index'])->name('index');
            Route::post('/store', [PenyediaK3Controller::class, 'store'])->name('store');
            Route::get('/get-jenis/{kategori_id}', [PenyediaK3Controller::class, 'getJenisByKategori'])->name('get-jenis');
            Route::get('/edit/{id}', [PenyediaK3Controller::class, 'edit'])->name('edit');
            Route::post('/update/{id}', [PenyediaK3Controller::class, 'update'])->name('update');
            Route::delete('/destroy/{id}', [PenyediaK3Controller::class, 'destroy'])->name('destroy');

        });

        Route::prefix('pendaftaran-pjk3')->name('pengawasan.pjk3.penyedia.')->group(function () {
            Route::get('/', [PenyediaPjk3Controller::class, 'index'])->name('index');
            Route::get('/create', [PenyediaPjk3Controller::class, 'create'])->name('create');
            Route::post('/', [PenyediaPjk3Controller::class, 'store'])->name('store');
            Route::get('/{id}/file/{key}', [PenyediaPjk3Controller::class, 'file'])->name('file');
            Route::get('/{id}/revisi', [PenyediaPjk3Controller::class, 'revisi'])->name('revisi');
            Route::get('/{id}', [PenyediaPjk3Controller::class, 'show'])->name('show');
            Route::post('/{id}', [PenyediaPjk3Controller::class, 'update'])->name('update');
        });

        Route::prefix('pengajuan-suket-k3')->name('pengawasan.suket.penyedia.pengajuan.')->group(function () {
            Route::get('/', [PenyediaSuketController::class, 'pengajuanIndex'])->name('index');
            Route::get('/create', [PenyediaSuketController::class, 'create'])->name('create');
            Route::post('/', [PenyediaSuketController::class, 'store'])->name('store');
            Route::post('/cari', [PenyediaSuketController::class, 'cariPerusahaan'])->name('cari');
            Route::get('/jenis/{kategoriId}', [PenyediaSuketController::class, 'jenisByKategori'])->name('jenis');
            Route::get('/{id}', [PenyediaSuketController::class, 'showPengajuan'])->name('show');
        });

        Route::prefix('kode-suket-k3')->name('pengawasan.suket.penyedia.kode.')->group(function () {
            Route::get('/', [PenyediaSuketController::class, 'kodeIndex'])->name('index');
            Route::post('/', [PenyediaSuketController::class, 'kodeStore'])->name('store');
        });

        Route::prefix('suket-layak-k3')->name('pengawasan.suket.penyedia.terbit.')->group(function () {
            Route::get('/', [PenyediaSuketController::class, 'terbitIndex'])->name('index');
            Route::get('/{id}', [PenyediaSuketController::class, 'showTerbit'])->name('show');
        });

        Route::get('/suket-k3/{id}/file/{key}', [PenyediaSuketController::class, 'file'])->name('pengawasan.suket.penyedia.file');
        Route::get('/suket-k3/{id}/cetak-lhpp', [AdminSuketController::class, 'cetakLhpp'])->name('pengawasan.suket.penyedia.cetak-lhpp');
        Route::get('/suket-k3/{id}/cetak-suket/{perangkatId?}', [AdminSuketController::class, 'cetakSuket'])->name('pengawasan.suket.penyedia.cetak-suket');
    });

    Route::prefix('bidang-hi')->group(function () {
        Route::get('/data-pp/detail/{id}', [AdmBidangPpController::class, 'detail'])
            ->middleware(CheckUserRole::class.':super-admin,admin-provinsi,admin-bidang,eksekutif-provinsi')
            ->name('hi.pp.admbidang.detail');

        Route::middleware(CheckUserRole::class.':super-admin,admin-provinsi,admin-bidang')->group(function () {
            Route::get('/data-pp', [AdmBidangPpController::class, 'index'])->name('hi.pp.admbidang.index');
            Route::get('/data-pp/export', [AdmBidangPpController::class, 'export'])->name('hi.pp.admbidang.export');
            Route::get('/data-pp/verifikasi/{id}', [AdmBidangPpController::class, 'formVerifikasi'])->name('hi.pp.admbidang.verifikasi');
            Route::post('/data-pp/verifikasi/{id}', [AdmBidangPpController::class, 'submitVerifikasi'])->name('hi.pp.admbidang.verifikasi.submit');
            Route::get('/data-pp/cetak/{id}', [AdmBidangPpController::class, 'cetak'])->name('hi.pp.admbidang.cetak');

            Route::get('/data-pp/sk/{id}', [AdmBidangPpController::class, 'formSk'])->name('hi.pp.admbidang.formSk');
            Route::post('/data-pp/sk/{id}', [AdmBidangPpController::class, 'submitSk'])->name('hi.pp.admbidang.submitSk');
            Route::get('/data-pp/cetak-sk/{id}', [AdmBidangPpController::class, 'cetakSk'])->name('hi.pp.admbidang.cetakSk');
            Route::get('/data-pp/unggah-sk/{id}', [AdmBidangPpController::class, 'formUnggahSk'])->name('hi.pp.admbidang.formUnggahSk');
            Route::post('/data-pp/unggah-sk/{id}', [AdmBidangPpController::class, 'submitUnggahSk'])->name('hi.pp.admbidang.submitUnggahSk');

            Route::get('/data-pp/final-konsep/{id}', [AdmBidangPpController::class, 'formFinalKonsep'])->name('hi.pp.admbidang.formFinalKonsep');
            Route::post('/data-pp/final-konsep/{id}', [AdmBidangPpController::class, 'submitFinalKonsep'])->name('hi.pp.admbidang.submitFinalKonsep');

            Route::get('/data-pp-expired', [AdmBidangPpController::class, 'expired'])->name('hi.pp.admbidang.expired');

            Route::get('/data-pp-report', [AdmBidangPpController::class, 'report'])->name('hi.pp.admbidang.report');
            Route::get('/data-pp-report/data', [AdmBidangPpController::class, 'reportData'])->name('hi.pp.admbidang.report.data');
        });

        Route::middleware(CheckUserRole::class.':super-admin,admin-provinsi,kepala-seksi')->group(function () {
            Route::get('/data-pp-kasi', [KasiBidangPpController::class, 'index'])->name('hi.pp.kasibidang.index');
            Route::get('/data-pp-kasi/detail/{id}', [KasiBidangPpController::class, 'detail'])->name('hi.pp.kasibidang.detail');
            Route::get('/data-pp-kasi/verifikasi/{id}', [KasiBidangPpController::class, 'formVerifikasi'])->name('hi.pp.kasibidang.verifikasi');
            Route::post('/data-pp-kasi/verifikasi/{id}', [KasiBidangPpController::class, 'submitVerifikasi'])->name('hi.pp.kasibidang.verifikasi.submit');
        });

        Route::middleware(CheckUserRole::class.':super-admin,admin-provinsi,kepala-bidang')->prefix('data-pp-kabid')->name('hi.pp.kabid.')->group(function () {
            Route::get('/', [KabidBidangPpController::class, 'index'])->name('index');
            Route::get('/detail/{id}', [KabidBidangPpController::class, 'detail'])->name('detail');
            Route::get('/detail/{id}/preview-sk', [KabidBidangPpController::class, 'previewSk'])->name('preview-sk');
            Route::get('/verifikasi/{id}', [KabidBidangPpController::class, 'formVerifikasi'])->name('verifikasi');
            Route::post('/verifikasi/{id}', [KabidBidangPpController::class, 'submitVerifikasi'])->name('verifikasi.submit');
        });
    });

    Route::prefix('pengawasan-k3/kabid')->name('pengawasan.k3.kabid.')->group(function () {
        Route::middleware(CheckUserRole::class.':super-admin,admin-provinsi,kepala-bidang')->group(function () {
            Route::get('/', [KabidK3Controller::class, 'index'])->name('index');
            Route::get('/show/{id}', [KabidK3Controller::class, 'show'])->name('show');
            Route::post('/disposisi/{id}', [KabidK3Controller::class, 'updateDisposisi'])->name('disposisi');
        });
    });

    Route::prefix('pengawasan-k3/kasi')->name('pengawasan.k3.kasi.')->group(function () {
        Route::middleware(CheckUserRole::class.':super-admin,admin-provinsi,kepala-seksi')->group(function () {
            Route::get('/', [KasiK3Controller::class, 'index'])->name('index');
            Route::get('/show/{id}', [KasiK3Controller::class, 'show'])->name('show');
            Route::post('/disposisi/{id}', [KasiK3Controller::class, 'updateDisposisi'])->name('disposisi');
        });

    });

    Route::prefix('pengawasan-k3/admin-bidang')->name('pengawasan.k3.admin_bidang.')->group(function () {
        Route::middleware(CheckUserRole::class.':super-admin,admin-provinsi,admin-bidang')->group(function () {
            Route::get('/', [AdminBidangK3Controller::class, 'index'])->name('index');
            Route::get('/spt/{id}', [AdminBidangK3Controller::class, 'createSpt'])->name('create_spt');
            Route::post('/spt/store/{id}', [AdminBidangK3Controller::class, 'storeSpt'])->name('store_spt');
        });
    });

    Route::prefix('pendaftaran-pjk3')->name('pengawasan.pjk3.admin.')->middleware(CheckUserRole::class.':super-admin,admin-provinsi,kepala-bidang,kepala-seksi,admin-bidang,petugas-bidang,sekretaris,kepala-sub-bidang,kepala-sub-bagian,eksekutif-provinsi')->group(function () {
        Route::get('/', [AdminPjk3Controller::class, 'index'])->name('index');
        Route::get('/export', [AdminPjk3Controller::class, 'exportExcel'])->name('export');
        Route::get('/{id}/file/{key}', [AdminPjk3Controller::class, 'file'])->name('file');
        Route::get('/{id}', [AdminPjk3Controller::class, 'show'])->name('show');
        Route::post('/{id}/verifikasi', [AdminPjk3Controller::class, 'verifikasi'])->name('verifikasi');
    });

    Route::prefix('layanan-k3')->middleware(CheckUserRole::class.':super-admin,admin-provinsi,kepala-bidang,kepala-seksi,admin-bidang,petugas-bidang,eksekutif-provinsi')->group(function () {
        Route::get('/pengajuan-suket', [AdminSuketController::class, 'pengajuanIndex'])->name('pengawasan.suket.admin.pengajuan');
        Route::get('/pengajuan-suket/export', [AdminSuketController::class, 'exportZip'])->name('pengawasan.suket.admin.pengajuan.export');
        Route::get('/suket-layak-k3', [AdminSuketController::class, 'terbitIndex'])->name('pengawasan.suket.admin.terbit');
        Route::get('/suket/{id}/file/{key}', [AdminSuketController::class, 'file'])->name('pengawasan.suket.admin.file');
        Route::get('/suket/{id}/cetak-lhpp', [AdminSuketController::class, 'cetakLhpp'])->name('pengawasan.suket.admin.cetak-lhpp');
        Route::get('/suket/{id}/cetak-suket/{perangkatId?}', [AdminSuketController::class, 'cetakSuket'])->name('pengawasan.suket.admin.cetak-suket');
        Route::get('/suket/{id}/preview-draft/{dok}/{perangkatId?}', [AdminSuketController::class, 'previewDraft'])->name('pengawasan.suket.admin.preview-draft');
        Route::get('/suket/{id}/preview-ds/{dok}/{perangkatId?}', [AdminSuketController::class, 'previewDs'])->name('pengawasan.suket.admin.preview-ds');
        Route::get('/suket/{id}', [AdminSuketController::class, 'show'])->name('pengawasan.suket.admin.show');
        Route::post('/suket/{id}/disposisi', [AdminSuketController::class, 'disposisi'])->name('pengawasan.suket.admin.disposisi');
        Route::post('/suket/{id}/analisis', [AdminSuketController::class, 'analisis'])->name('pengawasan.suket.admin.analisis');
        Route::post('/suket/{id}/ajukan-kasi', [AdminSuketController::class, 'ajukanKasi'])->name('pengawasan.suket.admin.ajukan-kasi');
        Route::post('/suket/{id}/ajukan-kabid', [AdminSuketController::class, 'ajukanKabid'])->name('pengawasan.suket.admin.ajukan-kabid');
        Route::post('/suket/{id}/acc-kabid', [AdminSuketController::class, 'accKabid'])->name('pengawasan.suket.admin.acc-kabid');
    });

    Route::prefix('layanan-k3/master')->middleware(CheckUserRole::class.':super-admin,admin-provinsi,admin-bidang')->group(function () {
        Route::get('/kategori', [MasterK3Controller::class, 'kategoriIndex'])->name('pengawasan.k3.master.kategori.index');
        Route::post('/kategori', [MasterK3Controller::class, 'kategoriStore'])->name('pengawasan.k3.master.kategori.store');
        Route::get('/kategori/{id}', [MasterK3Controller::class, 'kategoriShow'])->name('pengawasan.k3.master.kategori.show');
        Route::put('/kategori/{id}', [MasterK3Controller::class, 'kategoriUpdate'])->name('pengawasan.k3.master.kategori.update');
        Route::delete('/kategori/{id}', [MasterK3Controller::class, 'kategoriDestroy'])->name('pengawasan.k3.master.kategori.destroy');
        Route::get('/jenis', [MasterK3Controller::class, 'jenisIndex'])->name('pengawasan.k3.master.jenis.index');
        Route::post('/jenis', [MasterK3Controller::class, 'jenisStore'])->name('pengawasan.k3.master.jenis.store');
        Route::get('/jenis/{id}', [MasterK3Controller::class, 'jenisShow'])->name('pengawasan.k3.master.jenis.show');
        Route::put('/jenis/{id}', [MasterK3Controller::class, 'jenisUpdate'])->name('pengawasan.k3.master.jenis.update');
        Route::delete('/jenis/{id}', [MasterK3Controller::class, 'jenisDestroy'])->name('pengawasan.k3.master.jenis.destroy');
    });

    Route::prefix('tte')->middleware(CheckUserRole::class.':super-admin,admin-provinsi,eksekutif-provinsi,kepala-balai,petugas-bidang')->group(function () {
        Route::get('/menunggu', [TteController::class, 'menunggu'])->name('tte.menunggu');
        Route::get('/sudah', [TteController::class, 'sudah'])->name('tte.sudah');
        Route::get('/log', [TteController::class, 'log'])->name('tte.log');
        Route::post('/tandatangani', [TteController::class, 'tandatangani'])->name('tte.tandatangani');
        Route::get('/{id}/preview', [TteController::class, 'previewBefore'])->name('tte.preview')->whereNumber('id');
        Route::post('/{id}/tarik', [TteController::class, 'tarik'])->name('tte.tarik')->whereNumber('id');
    });

    Route::prefix('blk')->group(function () {
        Route::middleware(CheckUserRole::class.':eksekutif-provinsi,kepala-balai')->group(function () {
            Route::get('/pelatihan/ttd/menunggu', [TteController::class, 'menunggu'])->name('blk.ttd.menunggu');
            Route::get('/pelatihan/ttd/sudah', [TteController::class, 'sudah'])->name('blk.ttd.sudah');
            Route::post('/pelatihan/ttd/tte', [TteController::class, 'tandatangani'])->name('blk.ttd.tte');
            Route::get('/pelatihan/ttd/maintenance', [TtdController::class, 'maintenance'])->name('blk.ttd.maintenance');
        });

        Route::middleware(CheckUserRole::class.':super-admin,admin-provinsi')->group(function () {
            Route::get('/lembaga', [BlkController::class, 'index'])->name('blk.lembaga.index');
            Route::post('/lembaga', [BlkController::class, 'store'])->name('blk.lembaga.store');
            Route::get('/lembaga/{id}', [BlkController::class, 'show'])->name('blk.lembaga.show');
            Route::put('/lembaga/{id}', [BlkController::class, 'update'])->name('blk.lembaga.update');
            Route::delete('/lembaga/{id}', [BlkController::class, 'destroy'])->name('blk.lembaga.destroy');
        });

        Route::middleware(CheckUserRole::class.':super-admin,admin-provinsi,admin-blk,admin-balai')->group(function () {
            Route::get('/users', [UserBlkController::class, 'index'])->name('blk.users.index');
            Route::post('/users', [UserBlkController::class, 'store'])->name('blk.users.store');
            Route::get('/users/{id}', [UserBlkController::class, 'show'])->name('blk.users.show');
            Route::put('/users/{id}', [UserBlkController::class, 'update'])->name('blk.users.update');
            Route::delete('/users/{id}', [UserBlkController::class, 'destroy'])->name('blk.users.destroy');
            Route::put('/users/{id}/reset', [UserBlkController::class, 'reset'])->name('blk.users.reset');
        });

        Route::middleware(CheckUserRole::class.':super-admin,admin-provinsi,admin-blk,kepala-balai,admin-balai,petugas-balai')->group(function () {
            Route::prefix('{jenis}')->whereIn('jenis', ['wawancara', 'pretest', 'cbt'])->group(function () {
                Route::get('/', [FormTemplateController::class, 'index'])->name('blk.form.index');
                Route::get('/create', [FormTemplateController::class, 'create'])->name('blk.form.create');
                Route::post('/', [FormTemplateController::class, 'store'])->name('blk.form.store');
                Route::get('/{id}/edit', [FormTemplateController::class, 'edit'])->name('blk.form.edit');
                Route::get('/{id}/pdf', [FormTemplateController::class, 'pdf'])->name('blk.form.pdf');
                Route::put('/{id}', [FormTemplateController::class, 'update'])->name('blk.form.update');
                Route::delete('/{id}', [FormTemplateController::class, 'destroy'])->name('blk.form.destroy');
            });

            Route::get('/pelatihan/create', [PelatihanController::class, 'create'])->name('blk.pelatihan.create');
            Route::get('/pelatihan/export', [PelatihanController::class, 'exportExcel'])->name('blk.pelatihan.export');
            Route::post('/pelatihan', [PelatihanController::class, 'store'])->name('blk.pelatihan.store');
            Route::get('/pelatihan/{id}/edit', [PelatihanController::class, 'edit'])->name('blk.pelatihan.edit');
            Route::put('/pelatihan/{id}', [PelatihanController::class, 'update'])->name('blk.pelatihan.update');
            Route::delete('/pelatihan/{id}', [PelatihanController::class, 'destroy'])->name('blk.pelatihan.destroy');
            Route::get('/pelatihan/{id}/peserta', [PesertaController::class, 'index'])->name('blk.pelatihan.peserta');
            Route::get('/pelatihan/{id}/peserta/export', [PesertaController::class, 'exportExcel'])->name('blk.pelatihan.peserta.export');
            Route::get('/pelatihan/{id}/peserta/export-zip', [PesertaController::class, 'exportZip'])->name('blk.pelatihan.peserta.export-zip');
            Route::post('/pelatihan/{id}/peserta/ajukan-ttd', [PesertaController::class, 'ajukanTtdMassal'])->name('blk.pelatihan.peserta.ajukan-ttd.massal');
            Route::get('/pelatihan/{id}/peserta/{pesertaId}', [PesertaController::class, 'show'])->name('blk.pelatihan.peserta.show');
            Route::put('/pelatihan/{id}/peserta/{pesertaId}/status', [PesertaController::class, 'updateStatus'])->name('blk.pelatihan.peserta.status');
            Route::post('/pelatihan/{id}/peserta/{pesertaId}/ajukan-ttd', [PesertaController::class, 'ajukanTtd'])->name('blk.pelatihan.peserta.ajukan-ttd');
            Route::get('/pelatihan/{id}/peserta/{pesertaId}/wawancara', [PesertaFormController::class, 'wawancara'])->name('blk.pelatihan.peserta.wawancara');
            Route::post('/pelatihan/{id}/peserta/{pesertaId}/wawancara', [PesertaFormController::class, 'storeWawancara'])->name('blk.pelatihan.peserta.wawancara.store');
            Route::get('/pelatihan/{id}/peserta/{pesertaId}/pretest', [PesertaFormController::class, 'lihatPretest'])->name('blk.pelatihan.peserta.pretest');
            Route::get('/pelatihan/{id}/cbt/hasil', [PesertaFormController::class, 'hasilCbt'])->name('blk.pelatihan.cbt.hasil');
            Route::get('/pelatihan/{id}/peserta/{pesertaId}/cbt', [PesertaFormController::class, 'lihatCbt'])->name('blk.pelatihan.peserta.cbt');
        });

        Route::middleware(CheckUserRole::class.':super-admin,admin-provinsi,admin-blk,kepala-balai,admin-balai,petugas-balai,eksekutif-provinsi')->group(function () {
            Route::get('/pelatihan/{id}/peserta/{pesertaId}/sertifikat/{halaman?}', [PesertaController::class, 'sertifikat'])
                ->whereIn('halaman', ['sertifikat', 'kompetensi'])
                ->name('blk.pelatihan.peserta.sertifikat');
            Route::get('/pelatihan/{id}/peserta/{pesertaId}/unduh/{halaman}', [PesertaController::class, 'unduhBerkasTte'])
                ->whereIn('halaman', ['sertifikat', 'kompetensi'])
                ->name('blk.pelatihan.peserta.unduh');
        });

        Route::middleware(CheckUserRole::class.':super-admin')->group(function () {
            Route::get('/pelatihan/{id}/peserta/{pesertaId}/preview-ds/{halaman}', [PesertaController::class, 'previewDs'])
                ->whereIn('halaman', ['sertifikat', 'kompetensi'])
                ->name('blk.pelatihan.peserta.preview-ds');
        });

        Route::get('/pelatihan', [PelatihanController::class, 'index'])->name('blk.pelatihan.index');
        Route::get('/pelatihan/{id}/daftar', [PesertaController::class, 'formDaftar'])->name('blk.pelatihan.daftar');
        Route::post('/pelatihan/{id}/daftar', [PesertaController::class, 'daftar'])->name('blk.pelatihan.daftar.store');
        Route::get('/pelatihan/{id}/pretest', [PesertaFormController::class, 'pretest'])->name('blk.pelatihan.pretest');
        Route::post('/pelatihan/{id}/pretest', [PesertaFormController::class, 'storePretest'])->name('blk.pelatihan.pretest.store');
        Route::get('/pelatihan/{id}/cbt', [PesertaFormController::class, 'cbt'])->name('blk.pelatihan.cbt');
        Route::post('/pelatihan/{id}/cbt/kode', [PesertaFormController::class, 'unlockCbt'])->name('blk.pelatihan.cbt.kode');
        Route::post('/pelatihan/{id}/cbt', [PesertaFormController::class, 'storeCbt'])->name('blk.pelatihan.cbt.store');
    });

    Route::prefix('ak1')->group(function () {
        Route::post('/daftar-akun', [Ak1Controller::class, 'daftar_akun'])->name('daftar-akun-ak1');
        Route::get('/daftar-by-admin', [Ak1Controller::class, 'daftar_by_admin']); // with role
        Route::post('/cek-awal-akun', [Ak1Controller::class, 'cek_awal_akun'])->name('cek-awal-akun-ak1');
        Route::post('/cek-awal-otp', [Ak1Controller::class, 'cek_awal_otp'])->name('cek-awal-otp-ak1');
        Route::post('/akhir_daftar-akun', [Ak1Controller::class, 'akhir_daftar_akun'])->name('akhir-daftar-akun-ak1');

        Route::get('/data', [Ak1Controller::class, 'dataAk1'])->name('ak1.data');

        Route::get('/existing', [Ak1Controller::class, 'cetakExisting'])->name('ak1.existing');
        Route::get('/print/{id}', [Ak1Controller::class, 'printAk1'])->name('ak1.print');
        Route::put('/update/{id}', [Ak1Controller::class, 'updateUser'])->name('ak1.update');
    });

    Route::prefix('admins')->middleware(CheckUserRole::class.':super-admin,admin-provinsi,admin-kabkota,admin-kabkota-officer')->group(function () {
        Route::get('/lowongan', [LowonganAdminController::class, 'index'])->name('lowongan.admin.index');
        Route::get('/lowongan/get/{id}', [LowonganAdminController::class, 'show'])->name('lowongan.admin.detail');
        Route::put('/lowongan/update/{id}', [LowonganAdminController::class, 'update'])->name('lowongan.admin.update');

        Route::get('/penempatan', [PenempatanController::class, 'index'])->name('penempatan.admin.index');

        Route::get('/lowongan_bkk', [LowonganAdminController::class, 'indexbkk'])->name('lowonganbkk.admin.index');
    });

    Route::prefix('pencaris')->group(function () {
        Route::get('/lowongan', [LowonganPencariController::class, 'index'])->name('lowongan.pencari.index');
        Route::get('/lowongan/get/{id}', [LowonganPencariController::class, 'show'])->name('lowongan.pencari.detail');
        Route::put('/lowongan/lamar/{id}', [LowonganPencariController::class, 'lamar'])->name('lowongan.pencari.lamar');

        Route::get('/profil', [ProfilPencariController::class, 'index'])->name('profil.pencari.index');
        Route::put('/profil/update/{id}', [ProfilPencariController::class, 'update'])->name('profil.pencari.update');
        Route::get('/profil/pendidikan_formal', [ProfilPencariController::class, 'pendidikanformal'])->name('profilpendidikanformal.pencari.index');
        Route::post('/profil/add_pendidikanformal', [ProfilPencariController::class, 'store_pendidikanformal'])->name('profilpendidikanformal.pencari.store');
        Route::delete('/profil/delete_pendidikanformal/{id}', [ProfilPencariController::class, 'delete_pendidikanformal'])->name('profilpendidikanformal.pencari.destroy');

        Route::get('/profil/keahlian', [ProfilPencariController::class, 'keahlian'])->name('profilkeahlian.pencari.index');
        Route::post('/profil/add_keahlian', [ProfilPencariController::class, 'store_keahlian'])->name('profilkeahlian.pencari.store');
        Route::delete('/profil/delete_keahlian/{id}', [ProfilPencariController::class, 'delete_keahlian'])->name('profilkeahlian.pencari.destroy');

        Route::get('/ak1', [Ak1PencariController::class, 'index'])->name('ak1.index');
        Route::get('/ak1/print', [Ak1PencariController::class, 'printAk1'])->name('ak1.pencari.print');

        Route::get('/history_lamaran', [HistoryLamaranPencariController::class, 'index'])->name('historylamaran.pencari.index');
        Route::get('/history_pelatihan', [HistoryPelatihanPencariController::class, 'index'])->name('historypelatihan.pencari.index');
        Route::get('/history_pelatihan/{pesertaId}/sertifikat/{halaman}', [HistoryPelatihanPencariController::class, 'unduhSertifikat'])
            ->whereIn('halaman', ['sertifikat', 'kompetensi'])
            ->name('historypelatihan.pencari.sertifikat');

        Route::get('/lowongan_bkk', [LowonganPencariController::class, 'indexbkk'])->name('lowonganbkk.pencari.index');
    });

    Route::prefix('bkks')->group(function () {
        Route::get('/profil', [ProfilBkkController::class, 'index'])->name('profil.bkk.index');
        Route::put('/profil/update/{id}', [ProfilBkkController::class, 'update'])->name('profil.bkk.update');

        Route::get('/alumni', [AlumniController::class, 'index'])->name('alumni.index');
        Route::get('/alumni/detail/{id}', [AlumniController::class, 'show'])->name('alumni.detail');

        Route::get('/perusahaan', [PerusahaanController::class, 'index'])->name('perusahaan.index');
        Route::get('/daftar-perusahaan-by-bkk', [PerusahaanController::class, 'daftarperusahaan'])->name('daftarperusahaan.index');
        Route::post('/akhir_daftar-akun-perush', [PerusahaanController::class, 'akhir_daftar_akun_perush_bybkk'])->name('akhir-daftar-akun-perush-bybkk');
        Route::delete('/perusahaan/delete/{id}', [PerusahaanController::class, 'softdelete'])->name('perusahaan.softdelete');
        Route::get('/perusahaan_lowongan/{id}', [PerusahaanController::class, 'perusahaan_lowongan'])->name('perusahaan.lowongan');
        Route::post('/perusahaan_lowongan/add', [PerusahaanController::class, 'store_lowongan'])->name('perusahaanlowongan.add');
        Route::delete('/perusahaan_lowongan/delete/{id}', [PerusahaanController::class, 'softdelete_lowongan'])->name('perusahaanlowongan.softdelete');

        Route::get('/bkk', [BkkController::class, 'index'])->name('bkk.index');
        Route::get('/cekaja', [PerusahaanController::class, 'cekaja']);
    });

    // ubah password
    Route::post('/ubah-password', [BackController::class, 'ubahPassword'])->name('ubah-password');
});

// Route::prefix('eksekutif')->group(function () {
//     Route::get('/dashboard', [DashboardEksekutifController::class, 'index'])->name('dashboard.eksekutif');
//     Route::get('dashboard-pimpinan', [DashboardPimpinanController::class, 'index'])->name('dashboard.pimpinan.index');
// });

// Tambahkan middleware auth dan CheckUserRole pada prefix eksekutif
Route::prefix('eksekutif')->middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardEksekutifController::class, 'index'])->middleware(CheckUserRole::class.':super-admin,admin-provinsi,eksekutif-provinsi')->name('dashboard.eksekutif');
    Route::get('dashboard-pimpinan', [DashboardPimpinanController::class, 'index'])->name('dashboard.pimpinan.index');

    Route::prefix('pengawasan-k3/kadis')->name('pengawasan.k3.kadis.')->group(function () {
        Route::get('/', [KadisK3Controller::class, 'index'])->name('index');
        Route::get('/show/{id}', [KadisK3Controller::class, 'show'])->name('show');
        Route::post('/disposisi/{id}', [KadisK3Controller::class, 'updateDisposisi'])->name('disposisi');
        Route::post('/setujui-sk/{id}', [KadisK3Controller::class, 'setujuiSuratKeterangan'])->name('setujui_sk');
    });
});

// Route::get('dashboard-pimpinan', [DashboardPimpinanController::class, 'index'])->name('dashboard.pimpinan.index');

Route::prefix('eksekutif-kabkota')->middleware('auth')->group(function () {
    Route::get('/dashboard/{kabkotaId?}', [DashboardEksekutifKabkotaController::class, 'index'])
        ->middleware(CheckUserRole::class.':super-admin,admin-provinsi,eksekutif-provinsi,admin-kabkota,eksekutif-kabkota')
        ->name('dashboard.eksekutif.kabkota');
});

Route::middleware('guest')->get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/act_login', [AuthController::class, 'login'])->name('login.action');
Route::get('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/get-kecamatan', [BackController::class, 'getKecamatan']);

// Route::name('setting')->prefix('setting')->group(function () {
//     Route::get('/banner', [BackController::class, 'settingBanner'])->name('banner');
//   });

Route::get('ak1/cek/{unik_kode}', [Ak1Controller::class, 'viewAk1'])->name('ak1.view');
Route::get('verifikasi/tte/{modul}/{kode}', [TteController::class, 'verifikasi'])
    ->name('tte.verifikasi')
    ->where(['modul' => '[A-Za-z0-9_-]+', 'kode' => '[A-Za-z0-9]+']);
Route::get('verifikasi/tte/{modul}/{kode}/berkas', [TteController::class, 'berkasAsli'])
    ->name('tte.verifikasi.berkas')
    ->where(['modul' => '[A-Za-z0-9_-]+', 'kode' => '[A-Za-z0-9]+']);
Route::get('verifikasi/tte/{token}', [TteController::class, 'berkas'])->name('tte.berkas');

Route::get('/docs', [Dokumentasi::class, 'index'])->name('docs.index');
Route::prefix('docs')->group(function () {
    Route::get('/penempatan-kerja', [Dokumentasi::class, 'penempatan_kerja'])->name('docs.penempatan');
    Route::get('/magang-pemerintah', [Dokumentasi::class, 'magang_pemerintah'])->name('docs.magang.pemerintah');
    Route::get('/magang-mandiri', [Dokumentasi::class, 'magang_mandiri'])->name('docs.magang.mandiri');
    Route::get('/jobfair', [Dokumentasi::class, 'job_fair'])->name('docs.job.fair');

    Route::get('/api', [IntegrasiDokumentasiController::class, 'loginForm'])->name('docs.api.login');
    Route::post('/api/login', [IntegrasiAuthController::class, 'docsLogin'])->name('docs.api.login.post');
    Route::post('/api/logout', [IntegrasiAuthController::class, 'docsLogout'])->name('docs.api.logout');
    Route::get('/api/dokumentasi', [IntegrasiDokumentasiController::class, 'index'])->name('docs.api.index');
    Route::get('/api/openapi.json', [IntegrasiDokumentasiController::class, 'openapi'])->name('docs.api.openapi');
});

// Route publik untuk Pengawasan PJK3 dan HI Pengesahan Peraturan
Route::get('/depan/pengawasan-pjk3', [DepanController::class, 'pengawasanPjk3'])->name('depan.pengawasan-pjk3');
Route::get('/depan/hi-pengesahan-peraturan', [DepanController::class, 'hiPengesahanPeraturan'])->name('depan.hi-pengesahan-peraturan');
