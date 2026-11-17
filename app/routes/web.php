<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\CourtController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvitationPlanController;
use App\Http\Controllers\AktivitasController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PemberitahuanController;
use App\Http\Controllers\PermainanController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('home');
Route::get('/lapangan', [CourtController::class, 'index'])->name('lapangan');
Route::get('/lapangan/{court}', [CourtController::class, 'show'])->whereNumber('court')->name('lapangan.show');
Route::redirect('/home', '/');

Route::middleware('guest')->group(function () {
    Route::view('/login', 'login')->name('login');
    Route::post('/proses_login', [AuthController::class, 'proses_login'])
        ->middleware('throttle:5,1')->name('proses_login');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/admin', [AdminController::class, 'index'])->middleware('level:admin')->name('admin');
    Route::get('/user', [UserController::class, 'index'])->middleware('level:user')->name('user');

    Route::get('/lapangan/buka', [CourtController::class, 'create'])->name('lapangan.create');
    Route::post('/lapangan', [CourtController::class, 'store'])->name('lapangan.store');
    Route::post('/lapangan/{court}/gabung', [CourtController::class, 'join'])->name('lapangan.join');
    Route::delete('/lapangan/{court}/gabung', [CourtController::class, 'cancel'])->name('lapangan.cancel');
    Route::post('/lapangan/{court}/permintaan/{entry}', [CourtController::class, 'decide'])->whereNumber('entry')->name('lapangan.decide');
    Route::get('/ajakan/{invitation}', [InvitationPlanController::class, 'show'])->name('ajakan.show');
    Route::post('/ajakan/{invitation}/pilih', [InvitationPlanController::class, 'vote'])->name('ajakan.vote');
    Route::post('/ajakan/{invitation}/lokasi', [InvitationPlanController::class, 'backup'])->name('ajakan.backup');

    Route::view('/profil', 'profil')->name('profil');
    Route::view('/menu', 'menu')->name('menu');
    Route::get('/permainan', [PermainanController::class, 'create'])->name('permainan');
    Route::post('/permainan', [PermainanController::class, 'store'])->name('permainan.store');
    Route::get('/aktivitas', [AktivitasController::class, 'index'])->name('aktivitas');

    Route::get('/pemberitahuan', [PemberitahuanController::class, 'index'])->name('pemberitahuan');
    Route::post('/pemberitahuan/{invitation}', [PemberitahuanController::class, 'respond'])
        ->name('pemberitahuan.respond');
    Route::redirect('/batal', '/pemberitahuan');
});
