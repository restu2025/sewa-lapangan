<?php

use App\Http\Controllers\Admin\MonitorController;
use App\Http\Controllers\Admin\OverviewController;
use App\Http\Controllers\Admin\PricingController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\VerificationController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CourtController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome', [
        'courts' => \App\Models\Court::where('status', 'aktif')->orderBy('name')->get(),
    ]);
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/lapangan', [CourtController::class, 'index'])->name('courts.index');
    Route::get('/lapangan/{court}', [CourtController::class, 'show'])->name('courts.show');

    Route::get('/pesanan', [BookingController::class, 'index'])->name('bookings.index');
    Route::post('/pesanan', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/pesanan/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::post('/pesanan/{booking}/bukti', [BookingController::class, 'uploadProof'])->name('bookings.proof.upload');
    Route::get('/pesanan/{booking}/bukti', [BookingController::class, 'proof'])->name('bookings.proof.show');
    Route::patch('/pesanan/{booking}/batal', [BookingController::class, 'cancel'])->name('bookings.cancel');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [OverviewController::class, 'index'])->name('dashboard');

    Route::get('/monitor', [MonitorController::class, 'index'])->name('monitor');
    Route::patch('/monitor/{court}/status', [MonitorController::class, 'toggle'])->name('monitor.toggle');

    Route::get('/verifikasi', [VerificationController::class, 'index'])->name('verifications.index');
    Route::post('/verifikasi/{booking}/setujui', [VerificationController::class, 'approve'])->name('verifications.approve');
    Route::post('/verifikasi/{booking}/tolak', [VerificationController::class, 'reject'])->name('verifications.reject');

    Route::get('/harga', [PricingController::class, 'edit'])->name('pricing');
    Route::patch('/harga', [PricingController::class, 'update'])->name('pricing.update');

    Route::get('/laporan', [ReportController::class, 'index'])->name('reports');
    Route::get('/laporan/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
});

require __DIR__.'/auth.php';