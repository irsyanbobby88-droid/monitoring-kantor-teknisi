<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoAkunController;
use App\Http\Controllers\HdEvidenceController;
use App\Http\Controllers\HdTicketController;
use App\Http\Controllers\LapanganHalamanController;
use App\Http\Controllers\LapanganHdController;
use App\Http\Controllers\LapanganOrderController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\NotifikasiLapanganController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TechnicianController;
use App\Http\Controllers\TelegramController;
use App\Http\Controllers\UploadController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/ping', fn () => response()->json(['ok' => true]));
Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
    ]);
});

// Teknisi diarahkan ke daftar ordernya, tim HD ke antreannya, peran kantor
// melihat dashboard Fieldstats (controller yang sama yang mengarahkan).
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth:kantor', 'verified'])
    ->name('dashboard');

Route::middleware('auth:kantor')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Foto bukti disajikan lewat controller agar disk privat tidak terbuka umum.
// Bisa diakses dari portal kantor maupun portal teknisi.
Route::middleware('auth:kantor,teknisi')->group(function () {
    Route::get('/bukti/{evidence}', [HdEvidenceController::class, 'show'])->name('bukti.show');
});

// Aplikasi lapangan: hanya teknisi yang punya order.
Route::middleware(['auth:teknisi', 'peran:teknisi'])
    ->prefix('lapangan')
    ->name('lapangan.')
    ->group(function () {
        Route::get('/order', [LapanganOrderController::class, 'index'])->name('order');
        Route::get('/performance', [LapanganHalamanController::class, 'performance'])->name('performance');
        Route::get('/hd', [LapanganHalamanController::class, 'hd'])->name('hd');
        Route::get('/about', [LapanganHalamanController::class, 'about'])->name('about');
        Route::get('/profil', [LapanganHalamanController::class, 'profil'])->name('profil');
        Route::post('/order/{order}/tahap', [LapanganOrderController::class, 'advance'])->name('order.tahap');
        Route::post('/order/{order}/batal', [LapanganOrderController::class, 'cancel'])->name('order.batal');

        Route::post('/order/{order}/hd', [LapanganHdController::class, 'store'])->name('order.hd');
        Route::patch('/hd/{hd_ticket}/data', [LapanganHdController::class, 'updateData'])->name('hd.data');
        Route::post('/hd/{hd_ticket}/bukti', [LapanganHdController::class, 'uploadEvidence'])->name('hd.bukti');
        Route::post('/hd/{hd_ticket}/kirim', [LapanganHdController::class, 'submit'])->name('hd.kirim');
        Route::post('/hd/{hd_ticket}/draf', [LapanganHdController::class, 'cancelDraft'])->name('hd.draf');

        Route::get('/notifikasi', [NotifikasiLapanganController::class, 'daftar'])->name('notifikasi.daftar');
        Route::post('/notifikasi/{notification}/baca', [NotifikasiLapanganController::class, 'tandai'])->name('notifikasi.baca');
        Route::post('/notifikasi/baca-semua', [NotifikasiLapanganController::class, 'semua'])->name('notifikasi.semua');
    });

// Menu master Fieldstats (admin/operator/viewer).
Route::middleware(['auth:kantor', 'peran:admin,operator,viewer'])
    ->group(function () {
        Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');
        Route::get('/teknisi', [TechnicianController::class, 'index'])->name('teknisi.index');
        Route::get('/telegram', [TelegramController::class, 'index'])->name('telegram.index');
        Route::post('/telegram/uji', [TelegramController::class, 'uji'])->name('telegram.uji');
        Route::get('/unggah', [UploadController::class, 'index'])->name('upload.index');
    });

Route::middleware(['auth:kantor', 'peran:admin,operator'])
    ->group(function () {
        Route::post('/teknisi', [TechnicianController::class, 'store'])->name('teknisi.store');
        Route::patch('/teknisi/{technician}', [TechnicianController::class, 'update'])->name('teknisi.update');
        Route::patch('/monitoring/{order}', [MonitoringController::class, 'update'])->name('monitoring.update');
        Route::delete('/monitoring/{order}', [MonitoringController::class, 'destroy'])->name('monitoring.destroy');
        Route::post('/monitoring/{order}/kirim', [MonitoringController::class, 'send'])->name('monitoring.send');
        Route::post('/unggah', [UploadController::class, 'store'])->name('upload.store');
        Route::post('/unggah/korelasi', [UploadController::class, 'korelasi'])->name('upload.korelasi');
        Route::post('/unggah/reset', [UploadController::class, 'reset'])->name('upload.reset');
    });

Route::middleware(['auth:kantor', 'peran:admin'])
    ->group(function () {
        Route::get('/pengguna', [UserController::class, 'index'])->name('pengguna.index');
        Route::post('/pengguna', [UserController::class, 'store'])->name('pengguna.store');
        Route::patch('/pengguna/{user}', [UserController::class, 'update'])->name('pengguna.update');
    });

// Antrean HD diproses tim HD (admin/operator/HD PSB/HD DAMAN).
Route::middleware(['auth:kantor', 'peran:admin,operator,hd_psb,hd_daman'])
    ->prefix('hd')
    ->name('hd.')
    ->group(function () {
        Route::get('/', [HdTicketController::class, 'index'])->name('index');
        Route::get('/{jenis}', [HdTicketController::class, 'index'])
            ->whereIn('jenis', ['psb', 'logic', 'daman'])
            ->name('jenis');
        Route::get('/tiket/{hd_ticket}', [HdTicketController::class, 'show'])->name('show');
        Route::patch('/tiket/{hd_ticket}/data', [HdTicketController::class, 'updateData'])->name('data');
        Route::post('/{hd_ticket}/status', [HdTicketController::class, 'updateStatus'])->name('status');
        Route::post('/{hd_ticket}/status-hd', [HdTicketController::class, 'updateStatusHd'])->name('status-hd');
        Route::post('/{hd_ticket}/status_hd', [HdTicketController::class, 'updateStatusHd'])->name('status_hd');
        Route::post('/{hd_ticket}/statusHd', [HdTicketController::class, 'updateStatusHd'])->name('statusHd');
        Route::post('/{hd_ticket}/statushd', [HdTicketController::class, 'updateStatusHd'])->name('statushd');
    });

// Bantuan demo: hanya hidup di lingkungan lokal (controller menolak 404 di luar lokal).
Route::get('/demo-akun', [DemoAkunController::class, 'index'])->name('demo.akun');
Route::post('/demo-akun/{user}', [DemoAkunController::class, 'masuk'])->name('demo.akun.masuk');

require __DIR__.'/auth.php';
