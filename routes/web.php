<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\User\AkunController;
use App\Http\Controllers\User\BerandaController;
use App\Http\Controllers\User\DompetController;
use App\Http\Controllers\User\PromoGameController;
use App\Http\Controllers\User\TiketController;
use App\Http\Controllers\Webhook\MidtransWebhookController;
use Illuminate\Support\Facades\Route;

// ================= HALAMAN UTAMA & BERANDA =================
Route::get('/', [BerandaController::class, 'index'])->name('home');
Route::get('/beranda', [BerandaController::class, 'beranda'])->name('beranda');
Route::match(['get', 'post'], '/hubungi', [BerandaController::class, 'hubungi'])->name('hubungi');

// ================= AUTENTIKASI =================
Route::middleware('guest.only')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'handleLoginOrRegister']);
    Route::get('/lupa', [AuthController::class, 'showLupa'])->name('lupa');
    Route::post('/lupa', [AuthController::class, 'handleLupa']);
    Route::get('/reset', [AuthController::class, 'showReset'])->name('reset');
    Route::post('/reset', [AuthController::class, 'handleReset']);

    // Verifikasi OTP Admin (tahap 2 login admin)
    Route::get('/admin/otp', [AdminController::class, 'otpForm'])->name('admin.otp');
    Route::post('/admin/otp', [AdminController::class, 'otpPost']);
});
Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');

// ================= PENGGUNA (PUBLIK & LOGIN) =================
Route::match(['get', 'post'], '/kereta', [TiketController::class, 'kereta'])->name('kereta');
Route::match(['get', 'post'], '/tiket', [TiketController::class, 'tiket'])->name('tiket');
Route::match(['get', 'post'], '/promo', [PromoGameController::class, 'promo'])->name('promo');
Route::get('/game', [PromoGameController::class, 'game'])->name('game');
Route::post('/simpan_koin', [PromoGameController::class, 'simpanKoin'])->name('simpan_koin');
Route::get('/riwayat', [DompetController::class, 'riwayat'])->name('riwayat');
Route::match(['get', 'post'], '/akun', [AkunController::class, 'index'])->name('akun');

// ================= PENGGUNA (WAJIB LOGIN) =================
Route::middleware('auth.user')->group(function () {
    Route::get('/etiket', [TiketController::class, 'etiket'])->name('etiket');
    Route::match(['get', 'post'], '/bayar', [TiketController::class, 'bayar'])->name('bayar');
    Route::get('/bayar_selesai', [TiketController::class, 'bayarSelesai'])->name('bayar.selesai');
    Route::get('/bayar_status', [TiketController::class, 'bayarStatus'])->name('bayar.status');

    Route::match(['get', 'post'], '/topup', [DompetController::class, 'topup'])->name('topup');
    Route::match(['get', 'post'], '/topup_bayar', [DompetController::class, 'topupBayar'])->name('topup.bayar');
    Route::get('/topup_selesai', [DompetController::class, 'topupSelesai'])->name('topup.selesai');
    Route::get('/topup_status', [DompetController::class, 'topupStatus'])->name('topup.status');
    Route::get('/topup_sukses', [DompetController::class, 'topupSukses'])->name('topup.sukses');
    Route::match(['get', 'post'], '/tukar_poin', [DompetController::class, 'tukarPoin'])->name('tukar_poin');
});

// ================= PANEL ADMIN =================
Route::middleware('auth.admin')->group(function () {
    Route::get('/admin', [AdminController::class, 'dashboard'])->name('admin.dashboard');
    Route::post('/admin', [AdminController::class, 'prosesAcc']);
    Route::get('/admin/scan', [AdminController::class, 'scanForm'])->name('admin.scan');
    Route::post('/admin/scan', [AdminController::class, 'scanApi']);
});

// ================= WEBHOOK MIDTRANS =================
Route::post('/notifikasi', [MidtransWebhookController::class, 'handle'])->name('midtrans.notifikasi');
Route::post('/notifikasi.php', [MidtransWebhookController::class, 'handle']);

// ================= KOMPATIBILITAS URL .PHP LAMA =================
foreach ([
    'index.php'       => '/',
    'beranda.php'     => '/beranda',
    'login.php'       => '/login',
    'logout.php'      => '/logout',
    'lupa.php'        => '/lupa',
    'reset.php'       => '/reset',
    'kereta.php'      => '/kereta',
    'tiket.php'       => '/tiket',
    'etiket.php'      => '/etiket',
    'bayar.php'       => '/bayar',
    'bayar_selesai.php' => '/bayar_selesai',
    'bayar_status.php'  => '/bayar_status',
    'topup.php'       => '/topup',
    'topup_bayar.php' => '/topup_bayar',
    'topup_selesai.php' => '/topup_selesai',
    'topup_status.php'  => '/topup_status',
    'topup_sukses.php'  => '/topup_sukses',
    'tukar_poin.php'  => '/tukar_poin',
    'riwayat.php'     => '/riwayat',
    'promo.php'       => '/promo',
    'game.php'        => '/game',
    'simpan_koin.php' => '/simpan_koin',
    'akun.php'        => '/akun',
    'admin.php'       => '/admin',
    'admin_otp.php'   => '/admin/otp',
    'admin_scan.php'  => '/admin/scan',
] as $old => $new) {
    Route::get('/' . $old, fn () => redirect($new . (request()->getQueryString() ? '?' . request()->getQueryString() : '')));
}
