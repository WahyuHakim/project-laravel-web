<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\TiketPesawatController;
use App\Http\Controllers\TiketBusController;
use App\Http\Controllers\TiketKeretaController;
use App\Http\Controllers\HotelController;
use App\Http\Controllers\AtraksiWisataController;
use App\Http\Controllers\LayananAntarBandaraController;

// =====================================
// HALAMAN UTAMA
// =====================================

Route::get('/', [HomeController::class, 'index'])
    ->name('home');

// =====================================
// AUTENTIKASI
// =====================================

Route::view('/login', 'login')->name('login');
Route::view('/register', 'register')->name('register');

// =====================================
// PENCARIAN
// =====================================

Route::get('/search', [HomeController::class, 'search'])
    ->name('search');

// =====================================
// LAYANAN TIKET DAN HOTEL
// =====================================

Route::get('/pesawat', [TiketPesawatController::class, 'index'])
    ->name('pesawat.index');

Route::get('/pesawat/{id}', [TiketPesawatController::class, 'show'])
    ->whereNumber('id')->name('pesawat.show');

Route::get('/bus', [TiketBusController::class, 'index'])
    ->name('bus.index');

Route::get('/bus/{id}', [TiketBusController::class, 'show'])
    ->whereNumber('id')->name('bus.show');

Route::get('/kereta', [TiketKeretaController::class, 'index'])
    ->name('kereta.index');

Route::get('/kereta/{id}', [TiketKeretaController::class, 'show'])
    ->whereNumber('id')->name('kereta.show');

Route::get('/hotel', [HotelController::class, 'index'])
    ->name('hotel.index');

Route::get('/hotel/{id}', [HotelController::class, 'show'])
    ->whereNumber('id')->name('hotel.show');

Route::get('/wisata', [AtraksiWisataController::class, 'index'])
    ->name('wisata.index');

Route::get('/wisata/{id}', [AtraksiWisataController::class, 'show'])
    ->whereNumber('id')->name('wisata.show');

Route::get('/antar-bandara', [LayananAntarBandaraController::class, 'index'])
    ->name('antar-bandara.index');

Route::get('/antar-bandara/{id}', [LayananAntarBandaraController::class, 'show'])
    ->whereNumber('id')->name('antar-bandara.show');

// =====================================
// PEMESANAN
// =====================================

Route::middleware('auth')->group(function () {

    Route::get('/pesanan', [PesananController::class, 'index'])
        ->name('pesanan.index');

    Route::post('/pesanan', [PesananController::class, 'store'])
        ->name('pesanan.store');

    Route::get('/pesanan/{id}', [PesananController::class, 'show'])
        ->whereNumber('id')->name('pesanan.show');

    Route::view('/checkout', 'checkout')
        ->name('checkout');

    Route::view('/success', 'success')
        ->name('success');
});

// =====================================
// DETAIL LAYANAN
// =====================================

Route::view('/detail', 'detail')->name('detail');
