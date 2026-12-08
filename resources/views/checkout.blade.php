<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout Pemesanan - JalanYuk</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['"Plus Jakarta Sans"', 'sans-serif'] },
                    colors: {
                        brand: {
                            50: '#f0f9ff', 100: '#e0f2fe', 200: '#bae6fd', 300: '#7dd3fc',
                            400: '#38bdf8', 500: '#0ea5e9', 600: '#0284c7', 700: '#0369a1',
                            800: '#075985', 900: '#0c4a6e', accent: '#f97316'
                        }
                    },
                    boxShadow: { 'glass': '0 8px 32px 0 rgba(2, 132, 199, 0.08)' }
                }
            }
        }
    </script>

    <style>
        .glass-card {
            background: rgba(255, 255, 255, 0.75);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 10px 40px -10px rgba(2, 132, 199, 0.1);
        }
        .glass-input {
            background: rgba(255, 255, 255, 0.6);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.9);
            transition: all 0.3s ease;
        }
        .glass-input:focus-within {
            background: rgba(255, 255, 255, 0.95);
            border-color: #38bdf8;
            box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.15);
        }
        input[type="radio"]:checked + div {
            border-color: #0ea5e9;
            background-color: #f0f9ff;
        }
        input[type="radio"]:checked + div .radio-dot {
            background-color: #0ea5e9;
            border-color: #0ea5e9;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased selection:bg-brand-400 selection:text-white relative">
    <div class="fixed top-0 left-0 w-[500px] h-[500px] bg-brand-200/40 rounded-full blur-[100px] pointer-events-none -z-10"></div>
    <div class="fixed bottom-0 right-0 w-[600px] h-[600px] bg-blue-200/30 rounded-full blur-[120px] pointer-events-none -z-10"></div>

    <div class="sticky top-0 z-50 px-4 sm:px-6 lg:px-8 py-3 bg-white/80 backdrop-blur-md border-b border-slate-200 shadow-sm">
        <div class="max-w-7xl mx-auto flex items-center justify-between">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                <span class="text-2xl font-black text-slate-900 tracking-tight">JalanYuk<span class="text-brand-500">.</span></span>
            </a>
            <div class="flex items-center gap-2 sm:gap-3">
                <div class="hidden items-center gap-3 text-sm font-bold text-slate-500 sm:flex">
                    <span class="text-brand-600"><i class="fa-solid fa-circle-check mr-1"></i> Pesan</span>
                    <i class="fa-solid fa-chevron-right text-[10px] mx-1"></i>
                    <span>Bayar</span>
                    <i class="fa-solid fa-chevron-right text-[10px] mx-1"></i>
                    <span>Selesai</span>
                </div>
                <x-account-menu />
            </div>
        </div>
    </div>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-8">
            <h1 class="text-3xl font-black text-slate-900 tracking-tight">Selesaikan Pesananmu</h1>
            <p class="text-sm text-slate-500 font-medium mt-1">Pastikan detail perjalanan dan metode pembayaran sudah benar.</p>
        </div>

        @if (session('status'))
            <p class="mb-6 rounded-2xl border border-brand-100 bg-brand-50 px-5 py-4 text-sm font-bold text-brand-800" role="status">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-bold text-rose-700" role="alert">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            id="checkout-form"
            action="{{ auth()->check() ? route('checkout.pay') : route('checkout.continue') }}"
            method="POST"
            class="grid grid-cols-1 lg:grid-cols-3 gap-8"
            data-booking-type="{{ $bookingType }}"
            data-unit-price-cents="{{ (int) round((float) ($bookingType === 'flight' ? $flight->harga : ($bookingType === 'hotel' ? $room->harga_per_malam : $trip->{$serviceDefinition['price']})) * 100) }}"
            data-service-fee-cents="{{ (int) round($serviceFee * 100) }}"
            data-discount-percent="{{ $coupon?->diskon_persen ?? 0 }}"
            data-discount-max-cents="{{ $coupon ? (int) round((float) $coupon->maksimal_diskon * 100) : 0 }}"
        >
            @csrf
            <input type="hidden" name="checkout_token" value="{{ $state['checkout_token'] }}">
            @if ($bookingType === 'flight')
                <input type="hidden" name="flight_id" value="{{ $state['flight_id'] }}">
            @elseif ($bookingType === 'hotel')
                <input type="hidden" name="room_id" value="{{ $state['room_id'] }}">
            @else
                <input type="hidden" name="service_category" value="{{ $tripCategory }}">
                <input type="hidden" name="trip_id" value="{{ $state['trip_id'] }}">
            @endif

            <div class="lg:col-span-2 space-y-6">
                @auth
                    <section class="glass-card rounded-[2rem] p-6 sm:p-8">
                        <h2 class="text-xl font-black text-slate-900 mb-4 flex items-center gap-2">
                            <i class="fa-solid fa-user-check text-brand-500"></i> Akun Pemesan
                        </h2>
                        <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm font-bold text-slate-700">
                            <span><i class="fa-regular fa-user mr-2 text-slate-400"></i>{{ auth()->user()->nama }}</span>
                            <span><i class="fa-regular fa-envelope mr-2 text-slate-400"></i>{{ auth()->user()->email }}</span>
                            @if (auth()->user()->nomor_telepon)
                                <span><i class="fa-solid fa-phone mr-2 text-slate-400"></i>{{ auth()->user()->nomor_telepon }}</span>
                            @endif
                        </div>
                    </section>
                @else
                    <div class="rounded-2xl border border-brand-100 bg-brand-50 px-5 py-4 text-sm font-medium text-brand-800">
                        <i class="fa-solid fa-circle-info mr-2"></i> Anda dapat meninjau pesanan sekarang. Masuk diperlukan untuk melanjutkan pembayaran; detail checkout akan tetap tersimpan.
                    </div>
                @endauth

                <section class="glass-card rounded-[2rem] p-6 sm:p-8">
                    @if ($bookingType === 'flight')
                        <h2 class="text-xl font-black text-slate-900 mb-6 flex items-center gap-2">
                            <i class="fa-solid fa-plane text-brand-500"></i> Detail Penerbangan
                        </h2>

                        <div class="mb-6 flex items-center gap-4 border-b border-slate-200 pb-5">
                            <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-2xl text-brand-600">
                                <i class="fa-solid fa-plane-departure"></i>
                            </div>
                            <div>
                                <h3 class="font-black text-slate-900">{{ $flight->maskapai }}</h3>
                                <p class="mt-1 text-sm font-bold text-slate-500">{{ $flight->kode_penerbangan }}</p>
                                <p class="mt-1 text-xs font-medium text-slate-500">Penerbangan dari data database</p>
                            </div>
                        </div>

                        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="rounded-2xl bg-white/70 p-4">
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Bandara keberangkatan</p>
                                <p class="mt-1 font-black text-slate-900">{{ $flight->bandara_asal }}</p>
                            </div>
                            <div class="rounded-2xl bg-white/70 p-4">
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Bandara tujuan</p>
                                <p class="mt-1 font-black text-slate-900">{{ $flight->bandara_tujuan }}</p>
                            </div>
                            <div class="rounded-2xl bg-white/70 p-4 sm:col-span-2">
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Tanggal dan waktu keberangkatan</p>
                                <p class="mt-1 font-black text-slate-900">{{ $flight->waktu_berangkat?->format('d M Y, H.i') }}</p>
                            </div>
                        </div>

                        <label class="block max-w-xs">
                            <span class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-500">Jumlah penumpang</span>
                            <input id="passenger-count" type="number" name="passengers" min="1" max="{{ min(100, (int) $flight->stok_kursi) }}" value="{{ $state['passengers'] }}" required class="glass-input w-full rounded-2xl px-4 py-3 text-sm font-bold text-slate-800 outline-none">
                        </label>
                        <p class="mt-2 text-xs font-medium text-slate-500">{{ $flight->stok_kursi }} kursi tersedia.</p>
                    @elseif ($bookingType === 'hotel')
                        <h2 class="text-xl font-black text-slate-900 mb-6 flex items-center gap-2">
                            <i class="fa-solid fa-bed text-brand-500"></i> Detail Pesanan
                        </h2>

                        <div class="mb-6 flex items-center gap-4 border-b border-slate-200 pb-5">
                            <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-2xl text-brand-600">
                                <i class="fa-solid fa-hotel"></i>
                            </div>
                            <div>
                                <h3 class="font-black text-slate-900">{{ $room->nama_hotel }}</h3>
                                <p class="mt-1 text-sm font-bold text-slate-500">{{ $room->tipe_kamar }}</p>
                                <p class="mt-1 text-xs font-medium text-slate-500">Rp {{ number_format((float) $room->harga_per_malam, 0, ',', '.') }} / malam</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <label class="block">
                                <span class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-500">Check-in</span>
                                <input id="check-in" type="date" name="check_in" min="{{ $today }}" value="{{ $state['check_in'] }}" required class="glass-input w-full rounded-2xl px-4 py-3 text-sm font-bold text-slate-800 outline-none">
                            </label>
                            <label class="block">
                                <span class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-500">Check-out</span>
                                <input id="check-out" type="date" name="check_out" min="{{ $state['check_in'] ?: $today }}" value="{{ $state['check_out'] }}" required class="glass-input w-full rounded-2xl px-4 py-3 text-sm font-bold text-slate-800 outline-none">
                            </label>
                            <label class="block">
                                <span class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-500">Jumlah tamu</span>
                                <input type="number" name="guests" min="1" max="100" value="{{ $state['guests'] }}" required class="glass-input w-full rounded-2xl px-4 py-3 text-sm font-bold text-slate-800 outline-none">
                            </label>
                        </div>
                    @else
                        <h2 class="text-xl font-black text-slate-900 mb-6 flex items-center gap-2">
                            <i class="fa-solid {{ $tripCategory === 'kereta-api' ? 'fa-train' : ($tripCategory === 'bus-travel' ? 'fa-bus' : ($tripCategory === 'antar-bandara' ? 'fa-van-shuttle' : 'fa-ticket')) }} text-brand-500"></i>
                            Detail {{ $serviceDefinition['label'] }}
                        </h2>
                        <div class="mb-6 flex items-center gap-4 border-b border-slate-200 pb-5">
                            <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-2xl text-brand-600">
                                <i class="fa-solid {{ $tripCategory === 'kereta-api' ? 'fa-train' : ($tripCategory === 'bus-travel' ? 'fa-bus' : ($tripCategory === 'antar-bandara' ? 'fa-van-shuttle' : 'fa-ticket')) }}"></i>
                            </div>
                            <div>
                                <h3 class="font-black text-slate-900">{{ $trip->{$serviceDefinition['name']} }}</h3>
                                @if ($tripCategory === 'bus-travel')
                                    <p class="mt-1 text-sm font-bold text-slate-500">Operator Bus / Travel</p>
                                @elseif ($tripCategory === 'antar-bandara')
                                    <p class="mt-1 text-sm font-bold text-slate-500">{{ $trip->jenis_kendaraan }} · {{ $trip->bandara }}</p>
                                @elseif ($tripCategory === 'atraksi')
                                    <p class="mt-1 text-sm font-bold text-slate-500">{{ $trip->lokasi }}</p>
                                @endif
                                <p class="mt-1 text-xs font-medium text-slate-500">Rp {{ number_format((float) $trip->{$serviceDefinition['price']}, 0, ',', '.') }} / {{ $tripCategory === 'atraksi' ? 'tiket' : 'orang' }}</p>
                            </div>
                        </div>
                        @if ($tripCategory === 'atraksi')
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="rounded-2xl bg-white/70 p-4">
                                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Lokasi wisata</p>
                                    <p class="mt-1 font-black text-slate-900">{{ $trip->lokasi }}</p>
                                </div>
                                <div class="rounded-2xl bg-white/70 p-4">
                                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Jenis tiket</p>
                                    <p class="mt-1 font-black text-slate-900">Tiket masuk</p>
                                    <p class="mt-1 text-xs text-slate-500">Jenis tiket mengikuti data harga yang tersedia.</p>
                                </div>
                            </div>
                        @elseif ($tripCategory === 'antar-bandara')
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="rounded-2xl bg-white/70 p-4"><p class="text-xs font-bold uppercase tracking-wider text-slate-500">Lokasi penjemputan</p><p class="mt-1 font-black text-slate-900">{{ $trip->lokasi_jemput }}</p></div>
                                <div class="rounded-2xl bg-white/70 p-4"><p class="text-xs font-bold uppercase tracking-wider text-slate-500">Tujuan</p><p class="mt-1 font-black text-slate-900">{{ $trip->lokasi_tujuan }}</p></div>
                                <div class="rounded-2xl bg-white/70 p-4"><p class="text-xs font-bold uppercase tracking-wider text-slate-500">Waktu penjemputan</p><p class="mt-1 font-black text-slate-900">{{ $trip->waktu_penjemputan?->format('d M Y, H.i') }}</p></div>
                                <div class="rounded-2xl bg-white/70 p-4"><p class="text-xs font-bold uppercase tracking-wider text-slate-500">Jenis kendaraan</p><p class="mt-1 font-black text-slate-900">{{ $trip->jenis_kendaraan }}</p></div>
                            </div>
                        @else
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="rounded-2xl bg-white/70 p-4"><p class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ $tripCategory === 'kereta-api' ? 'Stasiun keberangkatan' : 'Titik keberangkatan' }}</p><p class="mt-1 font-black text-slate-900">{{ $trip->{$serviceDefinition['origin']} }}</p></div>
                                <div class="rounded-2xl bg-white/70 p-4"><p class="text-xs font-bold uppercase tracking-wider text-slate-500">Tujuan</p><p class="mt-1 font-black text-slate-900">{{ $trip->{$serviceDefinition['destination']} }}</p></div>
                                <div class="rounded-2xl bg-white/70 p-4 sm:col-span-2"><p class="text-xs font-bold uppercase tracking-wider text-slate-500">Tanggal dan waktu keberangkatan</p><p class="mt-1 font-black text-slate-900">{{ $trip->{$serviceDefinition['schedule']}?->format('d M Y, H.i') }}</p></div>
                            </div>
                        @endif
                        @if ($tripCategory === 'atraksi')
                            <label class="mt-5 block max-w-xs">
                                <span class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-500">Tanggal kunjungan</span>
                                <input id="visit-date" type="date" name="visit_date" min="{{ $minimumVisitDate }}" @if ($maximumVisitDate) max="{{ $maximumVisitDate }}" @endif value="{{ $state['visit_date'] }}" required class="glass-input w-full rounded-2xl px-4 py-3 text-sm font-bold text-slate-800 outline-none">
                            </label>
                        @endif
                        <label class="mt-5 block max-w-xs">
                            <span class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-500">{{ $serviceDefinition['quantity_label'] }}</span>
                            <input id="service-count" type="number" name="quantity" min="1" max="{{ min(100, (int) $trip->{$serviceDefinition['capacity']}) }}" value="{{ $state['quantity'] }}" required class="glass-input w-full rounded-2xl px-4 py-3 text-sm font-bold text-slate-800 outline-none">
                        </label>
                        <p class="mt-2 text-xs font-medium text-slate-500">{{ $trip->{$serviceDefinition['capacity']} }} {{ $tripCategory === 'atraksi' ? 'tiket' : 'kapasitas / kursi' }} tersedia.</p>
                    @endif
                </section>

                @if (in_array($bookingType, ['flight', 'kereta-api', 'bus-travel'], true))
                    <section class="glass-card rounded-[2rem] p-6 sm:p-8">
                        <h2 class="text-xl font-black text-slate-900 mb-4 flex items-center gap-2">
                            <i class="fa-solid fa-id-card text-brand-500"></i> Data Penumpang
                        </h2>
                        <p class="mb-4 text-sm text-slate-500">Isi nama sesuai identitas setiap penumpang.</p>
                        <div id="passenger-fields" class="grid gap-4 sm:grid-cols-2">
                            @foreach ($state['passenger_names'] as $index => $passengerName)
                                <label class="block">
                                    <span class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-500">Penumpang {{ $index + 1 }}</span>
                                    <input type="text" name="passenger_names[]" value="{{ $passengerName }}" required maxlength="255" class="glass-input w-full rounded-2xl px-4 py-3 text-sm font-bold text-slate-800 outline-none">
                                </label>
                            @endforeach
                        </div>
                    </section>
                @endif

                <section class="glass-card rounded-[2rem] p-6 sm:p-8">
                    @if ($bookingType === 'flight')
                        <h2 class="text-xl font-black text-slate-900 mb-4 flex items-center gap-2">
                            <i class="fa-solid fa-bell-concierge text-brand-500"></i> Kebutuhan Khusus (Opsional)
                        </h2>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2" for="special-request-note">Catatan untuk penerbangan</label>
                        <textarea id="special-request-note" name="special_request_note" rows="3" maxlength="1000" placeholder="Tulis kebutuhan khusus penumpang jika ada..." class="glass-input w-full rounded-2xl p-4 text-sm font-bold text-slate-900 placeholder-slate-400 outline-none resize-none">{{ $state['special_request_note'] }}</textarea>
                    @elseif ($bookingType === 'hotel')
                        <h2 class="text-xl font-black text-slate-900 mb-6 flex items-center gap-2">
                            <i class="fa-solid fa-bell-concierge text-brand-500"></i> Permintaan Khusus (Opsional)
                        </h2>
                        <p class="text-xs text-slate-500 mb-4 font-medium">Permintaan akan diteruskan ke pihak hotel dan bergantung pada ketersediaan.</p>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 mb-5">
                            @foreach ($specialRequests as $key => $label)
                                <label class="flex items-center gap-3 p-3 rounded-2xl border border-slate-200 bg-white/50 cursor-pointer hover:border-brand-300 transition">
                                    <input type="checkbox" name="special_requests[]" value="{{ $key }}" @checked(in_array($key, $state['special_requests'], true)) class="w-4 h-4 rounded text-brand-600 focus:ring-brand-500">
                                    <span class="text-sm font-bold text-slate-700">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>

                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2" for="special-request-note">Catatan tambahan</label>
                        <textarea id="special-request-note" name="special_request_note" rows="3" maxlength="1000" placeholder="Tulis permintaan lainnya di sini..." class="glass-input w-full rounded-2xl p-4 text-sm font-bold text-slate-900 placeholder-slate-400 outline-none resize-none">{{ $state['special_request_note'] }}</textarea>
                    @endif
                </section>

                <section class="glass-card rounded-[2rem] p-6 sm:p-8">
                    <h2 class="text-xl font-black text-slate-900 mb-6 flex items-center gap-2">
                        <i class="fa-solid fa-wallet text-brand-500"></i> Pilih Metode Pembayaran
                    </h2>

                    <div class="space-y-3">
                        @foreach ($paymentMethods as $value => $label)
                            <label class="relative block cursor-pointer group">
                                <input type="radio" name="payment_method" value="{{ $value }}" @checked($state['payment_method'] === $value) required class="peer sr-only">
                                <div class="glass-input rounded-[1.5rem] p-4 flex items-center gap-4 border-2 border-transparent transition-all">
                                    <div class="w-5 h-5 rounded-full border-2 border-slate-300 radio-dot flex items-center justify-center transition-colors">
                                        <div class="w-2 h-2 rounded-full bg-white"></div>
                                    </div>
                                    <div class="w-10 h-10 rounded-xl bg-slate-100 flex items-center justify-center text-slate-600 flex-shrink-0">
                                        <i class="fa-solid {{ $value === 'virtual_account' ? 'fa-building-columns' : ($value === 'e_wallet' ? 'fa-mobile-screen' : 'fa-credit-card') }}"></i>
                                    </div>
                                    <div class="flex-1">
                                        <h4 class="font-black text-slate-900 text-sm">{{ $label }}</h4>
                                        <p class="text-[11px] text-slate-500 font-medium">
                                            {{ $value === 'virtual_account' ? 'BCA, Mandiri, BNI, BRI, Permata' : ($value === 'e_wallet' ? 'GoPay, OVO, DANA' : 'Visa, Mastercard, JCB, Amex') }}
                                        </p>
                                    </div>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </section>
            </div>

            <aside class="lg:col-span-1">
                <div class="sticky top-24 space-y-6">
                    <section class="glass-card rounded-[2rem] p-6">
                        @if ($bookingType === 'flight')
                            <h3 class="font-black text-slate-900 mb-4 text-lg">Detail Penerbangan</h3>
                            <div class="flex gap-4 mb-4 pb-4 border-b border-slate-200">
                                <div class="w-16 h-16 shrink-0 rounded-[1rem] bg-brand-50 flex items-center justify-center text-2xl text-brand-600">
                                    <i class="fa-solid fa-plane"></i>
                                </div>
                                <div>
                                    <h4 class="font-black text-slate-900 text-sm leading-tight">{{ $flight->maskapai }}</h4>
                                    <p class="text-[10px] text-slate-500 font-bold mt-1">{{ $flight->kode_penerbangan }}</p>
                                    <p class="text-xs text-slate-700 font-bold mt-2">{{ $flight->bandara_asal }} → {{ $flight->bandara_tujuan }}</p>
                                    <p class="text-[10px] text-slate-500 font-medium mt-1">{{ $flight->waktu_berangkat?->format('d M Y, H.i') }}</p>
                                </div>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="text-slate-500">Penumpang</span>
                                <span id="summary-passengers" class="font-bold text-slate-800">{{ $state['passengers'] }}</span>
                            </div>
                        @elseif ($bookingType === 'hotel')
                            <h3 class="font-black text-slate-900 mb-4 text-lg">Detail Pesanan</h3>
                            <div class="flex gap-4 mb-4 pb-4 border-b border-slate-200">
                                <div class="w-20 h-20 rounded-[1rem] bg-brand-50 flex items-center justify-center text-2xl text-brand-600">
                                    <i class="fa-solid fa-hotel"></i>
                                </div>
                                <div>
                                    <h4 class="font-black text-slate-900 text-sm leading-tight">{{ $room->nama_hotel }}</h4>
                                    <p class="text-[10px] text-slate-500 font-bold mt-1">{{ $room->tipe_kamar }}</p>
                                    <p class="text-xs text-slate-500 font-medium mt-1">Maks. stok saat ini: {{ $room->stok_kamar }} kamar</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-4 text-sm">
                                <div>
                                    <p class="text-[10px] font-bold text-slate-400 uppercase">Check-in</p>
                                    <p id="summary-check-in" class="font-bold text-slate-800">{{ $state['check_in'] ?: 'Pilih tanggal' }}</p>
                                </div>
                                <div>
                                    <p class="text-[10px] font-bold text-slate-400 uppercase">Check-out</p>
                                    <p id="summary-check-out" class="font-bold text-slate-800">{{ $state['check_out'] ?: 'Pilih tanggal' }}</p>
                                </div>
                            </div>
                        @else
                            <h3 class="font-black text-slate-900 mb-4 text-lg">Detail {{ $serviceDefinition['label'] }}</h3>
                            <div class="mb-4 border-b border-slate-200 pb-4">
                                <h4 class="font-black text-slate-900 text-sm">{{ $trip->{$serviceDefinition['name']} }}</h4>
                                @if ($tripCategory === 'atraksi')
                                    <p class="mt-1 text-xs font-bold text-slate-700">{{ $trip->lokasi }}</p>
                                    <p class="mt-1 text-xs text-slate-500">Tanggal: <span id="summary-visit-date">{{ $state['visit_date'] ?: 'Pilih tanggal' }}</span></p>
                                @else
                                    <p class="mt-1 text-xs font-bold text-slate-700">{{ $trip->{$serviceDefinition['origin']} }} → {{ $trip->{$serviceDefinition['destination']} }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $trip->{$serviceDefinition['schedule']}?->format('d M Y, H.i') }}</p>
                                @endif
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="text-slate-500">{{ $serviceDefinition['quantity_label'] }}</span>
                                <span id="summary-service-quantity" class="font-bold text-slate-800">{{ $state['quantity'] }}</span>
                            </div>
                        @endif
                    </section>

                    <section class="glass-card rounded-[2rem] p-6">
                        <h3 class="font-black text-slate-900 mb-4 text-lg">Rincian Harga</h3>

                        <div class="space-y-2 text-sm text-slate-600 font-medium pb-4 border-b border-slate-200 mb-4">
                            @if ($bookingType === 'flight')
                                <div class="flex justify-between gap-3">
                                    <span>Harga tiket per orang</span>
                                    <span>Rp {{ number_format((float) $flight->harga, 0, ',', '.') }}</span>
                                </div>
                            @elseif ($bookingType !== 'hotel')
                                <div class="flex justify-between gap-3">
                                    <span>Harga per {{ $tripCategory === 'atraksi' ? 'tiket' : 'orang' }}</span>
                                    <span>Rp {{ number_format((float) $trip->{$serviceDefinition['price']}, 0, ',', '.') }}</span>
                                </div>
                            @endif
                            <div class="flex justify-between gap-3">
                                @if ($bookingType === 'flight')
                                    <span>Subtotal tiket (<span id="summary-quantity">{{ $state['passengers'] }}</span> penumpang)</span>
                                @elseif ($bookingType === 'hotel')
                                    <span>Harga kamar (<span id="summary-nights">{{ $quote['nights'] ?? 0 }}</span> malam)</span>
                                @else
                                    <span>Subtotal (<span id="summary-quantity">{{ $state['quantity'] }}</span> {{ strtolower($serviceDefinition['quantity_label']) }})</span>
                                @endif
                                <span id="summary-subtotal">{{ $quote ? 'Rp '.number_format((float) $quote['subtotal'], 0, ',', '.') : 'Pilih tanggal' }}</span>
                            </div>
                            @if ($serviceFee > 0)
                                <div class="flex justify-between">
                                    <span>Pajak &amp; biaya layanan</span>
                                    <span>Rp {{ number_format($serviceFee, 0, ',', '.') }}</span>
                                </div>
                            @endif
                            <div class="flex justify-between text-emerald-700">
                                <span>Diskon promo</span>
                                <span id="summary-discount">{{ $quote && (float) $quote['discount'] > 0 ? '- Rp '.number_format((float) $quote['discount'], 0, ',', '.') : 'Rp 0' }}</span>
                            </div>
                        </div>

                        <div class="mb-5">
                            <label for="promo-code" class="mb-2 block text-xs font-bold text-slate-500">Kode promo</label>
                            <div class="flex items-center gap-2">
                                <input id="promo-code" type="text" name="promo_code" value="{{ $state['promo_code'] }}" placeholder="Masukkan kode promo" maxlength="50" class="glass-input flex-1 min-w-0 rounded-xl px-3 py-2 text-sm font-bold uppercase text-slate-900 placeholder-slate-400 outline-none">
                                <button type="submit" formaction="{{ route('checkout.coupon') }}" class="px-4 py-2 bg-slate-900 text-white font-bold rounded-xl text-sm hover:bg-brand-600 transition">Pakai</button>
                            </div>
                            @if ($state['promo_code'] && ! $coupon)
                                <p class="mt-2 text-xs font-bold text-rose-600">Kode promo belum valid atau sudah kedaluwarsa.</p>
                            @endif
                        </div>

                        <div class="flex justify-between items-end mb-6">
                            <span class="block text-xs font-bold text-slate-500 uppercase">Total pembayaran</span>
                            <span id="summary-total" class="font-black text-brand-accent text-2xl">
                                {{ $quote ? 'Rp '.number_format((float) $quote['total'], 0, ',', '.') : 'Pilih tanggal' }}
                            </span>
                        </div>

                        <button type="submit" class="block text-center w-full py-4 rounded-2xl bg-brand-accent hover:bg-orange-600 text-white font-black text-base shadow-lg shadow-brand-accent/30 transition-transform hover:-translate-y-0.5">
                            Bayar Sekarang <i class="fa-solid fa-arrow-right ml-2"></i>
                        </button>

                        <p class="text-[10px] text-center text-slate-400 font-medium mt-4">Pembayaran akan berstatus menunggu sampai dikonfirmasi melalui proses pembayaran yang sah.</p>
                    </section>
                </div>
            </aside>
        </form>
    </main>

    <script>
        (() => {
            const form = document.getElementById('checkout-form');
            const bookingType = form.dataset.bookingType;
            const unitPriceCents = Number(form.dataset.unitPriceCents);
            const serviceFeeCents = Number(form.dataset.serviceFeeCents);
            const discountPercent = Number(form.dataset.discountPercent);
            const discountMaxCents = Number(form.dataset.discountMaxCents);

            const formatCurrency = (cents) => (cents / 100).toLocaleString('id-ID', {
                style: 'currency',
                currency: 'IDR',
                maximumFractionDigits: 0,
            });

            const discountFor = (subtotalCents) => Math.min(
                Math.floor(subtotalCents * discountPercent / 100),
                discountMaxCents
            );

            if (bookingType !== 'hotel') {
                const quantityInput = document.getElementById(bookingType === 'flight' ? 'passenger-count' : 'service-count');
                const passengerFields = document.getElementById('passenger-fields');
                const updateSummary = () => {
                    const count = Number(quantityInput.value);
                    document.getElementById('summary-quantity').textContent = String(count || 0);
                    const passengerSummary = document.getElementById('summary-passengers');
                    if (passengerSummary) passengerSummary.textContent = String(count || 0);
                    const serviceQuantitySummary = document.getElementById('summary-service-quantity');
                    if (serviceQuantitySummary) serviceQuantitySummary.textContent = String(count || 0);

                    if (passengerFields && Number.isInteger(count) && count >= 0 && count <= 100) {
                        while (passengerFields.children.length > count) passengerFields.lastElementChild.remove();
                        while (passengerFields.children.length < count) {
                            const index = passengerFields.children.length + 1;
                            const label = document.createElement('label');
                            label.className = 'block';
                            const caption = document.createElement('span');
                            caption.className = 'mb-2 block text-xs font-bold uppercase tracking-wider text-slate-500';
                            caption.textContent = `Penumpang ${index}`;
                            const input = document.createElement('input');
                            input.type = 'text';
                            input.name = 'passenger_names[]';
                            input.required = true;
                            input.maxLength = 255;
                            input.className = 'glass-input w-full rounded-2xl px-4 py-3 text-sm font-bold text-slate-800 outline-none';
                            label.append(caption, input);
                            passengerFields.append(label);
                        }
                    }

                    if (!Number.isInteger(count) || count < 1 || count > Number(quantityInput.max)) {
                        document.getElementById('summary-subtotal').textContent = 'Periksa jumlah';
                        document.getElementById('summary-discount').textContent = 'Rp 0';
                        document.getElementById('summary-total').textContent = 'Periksa jumlah';
                        return;
                    }

                    const subtotalCents = unitPriceCents * count;
                    const discountCents = discountFor(subtotalCents);
                    document.getElementById('summary-subtotal').textContent = formatCurrency(subtotalCents);
                    document.getElementById('summary-discount').textContent = discountCents > 0
                        ? `- ${formatCurrency(discountCents)}`
                        : 'Rp 0';
                    document.getElementById('summary-total').textContent = formatCurrency(
                        Math.max(0, subtotalCents + serviceFeeCents - discountCents)
                    );
                };

                quantityInput.addEventListener('input', updateSummary);
                updateSummary();
                const visitDate = document.getElementById('visit-date');
                if (visitDate) {
                    visitDate.addEventListener('change', () => {
                        document.getElementById('summary-visit-date').textContent = visitDate.value || 'Pilih tanggal';
                    });
                }
                return;
            }

            const checkIn = document.getElementById('check-in');
            const checkOut = document.getElementById('check-out');
            const updateHotelSummary = () => {
                const start = Date.parse(`${checkIn.value}T00:00:00Z`);
                const end = Date.parse(`${checkOut.value}T00:00:00Z`);
                const nights = Number.isFinite(start) && Number.isFinite(end)
                    ? Math.round((end - start) / 86400000)
                    : 0;

                document.getElementById('summary-check-in').textContent = checkIn.value || 'Pilih tanggal';
                document.getElementById('summary-check-out').textContent = checkOut.value || 'Pilih tanggal';
                document.getElementById('summary-nights').textContent = nights > 0 ? String(nights) : '0';

                if (nights < 1 || nights > 365) {
                    document.getElementById('summary-subtotal').textContent = 'Pilih tanggal';
                    document.getElementById('summary-discount').textContent = 'Rp 0';
                    document.getElementById('summary-total').textContent = 'Pilih tanggal';
                    return;
                }

                const subtotalCents = unitPriceCents * nights;
                const discountCents = discountFor(subtotalCents);
                document.getElementById('summary-subtotal').textContent = formatCurrency(subtotalCents);
                document.getElementById('summary-discount').textContent = discountCents > 0
                    ? `- ${formatCurrency(discountCents)}`
                    : 'Rp 0';
                document.getElementById('summary-total').textContent = formatCurrency(
                    Math.max(0, subtotalCents + serviceFeeCents - discountCents)
                );
            };

            checkIn.addEventListener('change', () => {
                checkOut.min = checkIn.value || checkOut.min;
                updateHotelSummary();
            });
            checkOut.addEventListener('change', updateHotelSummary);
            updateHotelSummary();
        })();
    </script>
</body>
</html>
