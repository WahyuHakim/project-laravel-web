<?php

use App\Http\Controllers\Api\TripController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\UserProfileController;
use App\Http\Middleware\EnsureCustomer;
use App\Http\Middleware\EnsureTripAdministrator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\TiketPesawatController;
use App\Http\Controllers\TiketBusController;
use App\Http\Controllers\TiketKeretaController;
use App\Http\Controllers\HotelController;
use App\Http\Controllers\AtraksiWisataController;
use App\Http\Controllers\LayananAntarBandaraController;

<<<<<<< HEAD
// =====================================
// HALAMAN UTAMA
// =====================================
=======
$services = [
    'hotel' => [
        'name' => 'Hotel',
        'icon' => 'fa-hotel',
        'images' => [
            'https://img.cnt.traveloka.com/tvlk/apr-asset/dgXfoyh24ryQLRcGq00cIdKHRmotrWLNlvG-TxlcLxGkiDwaUSggleJNPRgIHCX6/hotel/asset/10004607-cd602b5d5dbc65d02fe83abffcca5585.jpeg?tr=q-40,c-at_max,w-960,h-600',
            'https://img.cnt.traveloka.com/tvlk/apr-asset/Ixf4aptF5N2Qdfmh4fGGYhTN274kJXuNMkUAzpL5HuD9jzSxIGG5kZNhhHY-p7nw/hotel/asset/10000126-cc968d77183bab6237a5c3b5de6332cd.png?tr=q-40,c-at_max,w-960,h-600',
            'https://img.cnt.traveloka.com/tvlk/apr-asset/dgXfoyh24ryQLRcGq00cIdKHRmotrWLNlvG-TxlcLxGkiDwaUSggleJNPRgIHCX6/hotel/asset/10013035-1200x845-FIT_AND_TRIM-affbbd70857894e2e5d0a3fbc7e91c67.jpeg?tr=q-40,c-at_max,w-960,h-600',
        ],
        'entity' => 'kamar_hotel',
        'description' => 'Temukan kamar yang pas untuk jeda santai, perjalanan bisnis, atau liburan panjang.',
        'headline' => 'Pulang ke tempat nyaman, di mana pun tujuanmu.',
        'section_title' => 'Kamar pilihan untuk perjalananmu',
        'title_key' => 'nama_hotel',
        'subtitle_key' => 'tipe_kamar',
        'price_key' => 'harga_per_malam',
        'price_unit' => '/ malam',
        'availability_key' => 'stok_kamar',
        'availability_label' => 'Kamar tersedia',
        'availability_unit' => 'kamar',
        'fields' => [
            ['key' => 'lokasi', 'label' => 'Lokasi'],
            ['key' => 'tipe_kamar', 'label' => 'Tipe kamar'],
            ['key' => 'maks_tamu', 'label' => 'Maks. tamu'],
            ['key' => 'fasilitas', 'label' => 'Fasilitas'],
        ],
        'items' => [],
    ],
    'pesawat' => [
        'name' => 'Pesawat',
        'icon' => 'fa-plane-departure',
        'images' => [
            'https://images.unsplash.com/photo-1436491865332-7a61a109cc05?auto=format&fit=crop&w=960&q=85',
            'https://img.cnt.traveloka.com/tvlk/image/imageResource/2024/06/24/1719219766281-3379704fe1a541197c597457608a3365.jpeg?tr=q-75',
            'https://img.cnt.traveloka.com/tvlk/image/imageResource/2024/08/21/1724222591331-ecaaf4eaa667de76ee8a1acd5f81113e.jpeg?tr=q-75',
        ],
        'entity' => 'tiket_pesawat',
        'description' => 'Bandingkan jadwal penerbangan dan temukan kursi untuk perjalanan berikutnya.',
        'headline' => 'Terbang lebih dekat ke cerita baru.',
        'section_title' => 'Jadwal penerbangan pilihan',
        'title_key' => 'maskapai',
        'subtitle_key' => 'kode_penerbangan',
        'price_key' => 'harga',
        'price_unit' => '/ orang',
        'availability_key' => 'stok_kursi',
        'availability_label' => 'Kursi tersedia',
        'availability_unit' => 'kursi',
        'fields' => [
            ['key' => 'bandara_asal', 'label' => 'Dari'],
            ['key' => 'bandara_tujuan', 'label' => 'Ke'],
            ['key' => 'waktu_berangkat', 'label' => 'Berangkat'],
        ],
        'items' => [],
    ],
    'kereta-api' => [
        'name' => 'Kereta Api',
        'icon' => 'fa-train',
        'images' => [
            'https://images.unsplash.com/photo-1474487548417-781cb71495f3?auto=format&fit=crop&w=960&q=85',
            'https://images.unsplash.com/photo-1532105956626-9569c03602f6?auto=format&fit=crop&w=960&q=85',
            'https://images.unsplash.com/photo-1515169067868-5387ec356754?auto=format&fit=crop&w=960&q=85',
        ],
        'entity' => 'tiket_kereta',
        'description' => 'Nikmati perjalanan antarkota yang nyaman dengan jadwal dan ketersediaan kursi yang jelas.',
        'headline' => 'Perjalanan seru dimulai dari stasiun.',
        'section_title' => 'Jadwal kereta pilihan',
        'title_key' => 'nama_kereta',
        'subtitle_key' => 'stasiun_asal',
        'price_key' => 'harga',
        'price_unit' => '/ orang',
        'availability_key' => 'stok_kursi',
        'availability_label' => 'Kursi tersedia',
        'availability_unit' => 'kursi',
        'fields' => [
            ['key' => 'stasiun_asal', 'label' => 'Dari'],
            ['key' => 'stasiun_tujuan', 'label' => 'Ke'],
            ['key' => 'waktu_berangkat', 'label' => 'Berangkat'],
        ],
        'items' => [],
    ],
    'bus-travel' => [
        'name' => 'Bus & Travel',
        'icon' => 'fa-bus',
        'images' => [
            'https://images.unsplash.com/photo-1570125909232-eb263c188f7e?auto=format&fit=crop&w=960&q=85',
            'https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?auto=format&fit=crop&w=960&q=85',
            'https://images.unsplash.com/photo-1513506003901-1e6a229e2d15?auto=format&fit=crop&w=960&q=85',
        ],
        'entity' => 'tiket_bus',
        'description' => 'Pilih jadwal bus antarkota dengan detail terminal, harga, dan stok kursi.',
        'headline' => 'Jelajahi kota-kota lewat perjalanan darat.',
        'section_title' => 'Rute bus & travel pilihan',
        'title_key' => 'nama_po',
        'subtitle_key' => 'terminal_asal',
        'price_key' => 'harga',
        'price_unit' => '/ orang',
        'availability_key' => 'stok_kursi',
        'availability_label' => 'Kursi tersedia',
        'availability_unit' => 'kursi',
        'fields' => [
            ['key' => 'terminal_asal', 'label' => 'Dari'],
            ['key' => 'terminal_tujuan', 'label' => 'Ke'],
            ['key' => 'waktu_berangkat', 'label' => 'Berangkat'],
        ],
        'items' => [],
    ],
    'antar-bandara' => [
        'name' => 'Antar Bandara',
        'icon' => 'fa-van-shuttle',
        'images' => [
            'https://images.unsplash.com/photo-1549317661-bd32c8ce0db2?auto=format&fit=crop&w=960&q=85',
            'https://images.unsplash.com/photo-1511919884226-fd3cad34687c?auto=format&fit=crop&w=960&q=85',
            'https://images.unsplash.com/photo-1500530855697-b586d89ba3ee?auto=format&fit=crop&w=960&q=85',
        ],
        'entity' => 'layanan_antar_bandara',
        'description' => 'Atur perjalanan lanjutan dari bandara dengan titik jemput dan tujuan yang terencana.',
        'headline' => 'Mendarat tenang, lanjut jalan dengan nyaman.',
        'section_title' => 'Layanan antar bandara pilihan',
        'title_key' => 'nama_layanan',
        'subtitle_key' => 'jenis_kendaraan',
        'price_key' => 'harga',
        'price_unit' => '/ perjalanan',
        'availability_key' => 'kapasitas',
        'availability_label' => 'Kapasitas kendaraan',
        'availability_unit' => 'orang',
        'fields' => [
            ['key' => 'bandara', 'label' => 'Bandara'],
            ['key' => 'lokasi_jemput', 'label' => 'Titik jemput'],
            ['key' => 'lokasi_tujuan', 'label' => 'Tujuan'],
            ['key' => 'waktu_penjemputan', 'label' => 'Waktu jemput'],
        ],
        'items' => [],
    ],
    'atraksi' => [
        'name' => 'Atraksi',
        'icon' => 'fa-ticket',
        'images' => [
            'https://img.cnt.traveloka.com/tvlk/xpe-asset/GZtqLuOqb-33qvDmG1FcMeN1eFEH7PVvlsdFr2AUBT39jzSxIGG5kZNhhHY-p7nw/2001807961267/Waterbom-Bali-Tickets-3b9ac052-4a0a-4013-b63b-9fb3386d9165.jpeg?tr=q-60,c-at_max,w-960,h-600',
            'https://img.cnt.traveloka.com/tvlk/xpe-asset/GZtqLuOqb-33qvDmG1FcMeN1eFEH7PVvlsdFr2AUBT39jzSxIGG5kZNhhHY-p7nw/2001162996890/Borobudur-Temple-Tickets-5be6ac98-f62b-4e1f-9900-b3c50d6ab5de.jpeg?tr=q-60,c-at_max,w-960,h-600',
            'https://img.cnt.traveloka.com/tvlk/xpe-asset/GZtqLuOqb-33qvDmG1FcMeN1eFEH7PVvlsdFr2AUBT39jzSxIGG5kZNhhHY-p7nw/2000068312783/Bali-Zoo-Tickets-e0706c2e-74bb-4471-8497-da4d0ae5612b.jpeg?tr=q-60,c-at_max,w-960,h-600',
        ],
        'entity' => 'atraksi_wisata',
        'description' => 'Isi perjalanan dengan aktivitas seru, lengkap dengan lokasi, harga tiket, dan tanggal operasional.',
        'headline' => 'Buat setiap hari libur punya cerita.',
        'section_title' => 'Atraksi wisata pilihan',
        'title_key' => 'nama_atraksi',
        'subtitle_key' => 'lokasi',
        'price_key' => 'harga_tiket',
        'price_unit' => '/ tiket',
        'availability_key' => 'stok_tiket',
        'availability_label' => 'Tiket tersedia',
        'availability_unit' => 'tiket',
        'fields' => [
            ['key' => 'lokasi', 'label' => 'Lokasi'],
            ['key' => 'deskripsi', 'label' => 'Tentang atraksi'],
            ['key' => 'tanggal_operasional', 'label' => 'Tanggal operasional'],
        ],
        'items' => [],
    ],
];
>>>>>>> backup-lokal-2026-12-7

Route::get('/', [HomeController::class, 'index'])
    ->name('home');

<<<<<<< HEAD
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
=======
Route::get('/', function () {
    return view('home');
})->name('home');

Route::get('/layanan/{service}', function (string $service) use ($services, $orderPreview) {
    abort_unless(isset($services[$service]), 404);
    $services[$service]['items'] = app(TripController::class)->serviceItems($service);

    return view('service', [
        'service' => $services[$service],
        'serviceSlug' => $service,
        'services' => $services,
        'orderPreview' => $orderPreview,
    ]);
})->name('services.show');

Route::prefix('api/trips')->name('api.trips.')->group(function () {
    Route::get('/', [TripController::class, 'index'])->name('index');
    Route::get('/flight-destinations', [TripController::class, 'flightDestinations'])->name('flight-destinations');
    Route::get('/{category}/{id}', [TripController::class, 'show'])->whereNumber('id')->name('show');

    Route::middleware(EnsureTripAdministrator::class)->group(function () {
        Route::post('/{category}', [TripController::class, 'store'])->name('store');
        Route::put('/{category}/{id}', [TripController::class, 'update'])->whereNumber('id')->name('update');
        Route::delete('/{category}/{id}', [TripController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });
});

Route::get('/search', function (Request $request) use ($services) {
    $response = app(TripController::class)->index($request);
    $results = $response->getData(true);

    return response()->view('search-results', [
        'trips' => $results['data'] ?? [],
        'total' => $results['total'] ?? 0,
        'filters' => $request->query(),
        'services' => $services,
        'errorMessage' => $results['message'] ?? null,
    ], $response->getStatusCode());
})->name('trips.search');

Route::get('/login', function () {
    return view('login');
})->name('login');

Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/register', function () {
    return view('register');
})->name('register');

Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');

Route::get('/detail', function () {
    return view('detail');
});

Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
Route::post('/checkout/continue', [CheckoutController::class, 'continueAsGuest'])->name('checkout.continue');
Route::post('/checkout/coupon', [CheckoutController::class, 'applyCoupon'])->name('checkout.coupon');

Route::middleware(['auth', EnsureCustomer::class])->group(function () {
    Route::post('/checkout/pay', [CheckoutController::class, 'pay'])->name('checkout.pay');
    Route::get('/success/{pesanan}', [CheckoutController::class, 'success'])->whereNumber('pesanan')->name('checkout.success');
    Route::get('/profil', [UserProfileController::class, 'show'])->name('profile.show');
    Route::get('/profil/edit', [UserProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [UserProfileController::class, 'update'])->name('profile.update');
    Route::get('/pengaturan-akun', [UserProfileController::class, 'settings'])->name('account.settings');
    Route::put('/pengaturan-akun/password', [UserProfileController::class, 'updatePassword'])->name('account.password.update');
    Route::get('/pesanan', [UserProfileController::class, 'orders'])->name('orders.index');
});
>>>>>>> backup-lokal-2026-12-7
