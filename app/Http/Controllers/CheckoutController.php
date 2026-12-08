<?php

namespace App\Http\Controllers;

use App\Models\AtraksiWisata;
use App\Models\KamarHotel;
use App\Models\KuponPromo;
use App\Models\LayananAntarBandara;
use App\Models\Pesanan;
use App\Models\TiketBus;
use App\Models\TiketKereta;
use App\Models\TiketPesawat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    private const SERVICE_FEE_CENTS = 2850000;

    private const PAYMENT_METHODS = [
        'virtual_account' => 'Transfer Bank Virtual Account',
        'e_wallet' => 'E-Wallet (GoPay, OVO, DANA)',
        'card' => 'Kartu Kredit / Debit',
    ];

    private const SPECIAL_REQUESTS = [
        'smoke_free' => 'Kamar bebas asap rokok',
        'upper_floor' => 'Kamar di lantai atas',
        'large_bed' => 'Ranjang ukuran besar',
        'early_checkin' => 'Check-in lebih awal',
    ];

    private const BOOKABLE_SERVICES = [
        'kereta-api' => ['model' => TiketKereta::class, 'name' => 'nama_kereta', 'price' => 'harga', 'capacity' => 'stok_kursi', 'origin' => 'stasiun_asal', 'destination' => 'stasiun_tujuan', 'schedule' => 'waktu_berangkat', 'type' => 'tiket_kereta', 'label' => 'Kereta Api', 'quantity_label' => 'Penumpang'],
        'bus-travel' => ['model' => TiketBus::class, 'name' => 'nama_po', 'price' => 'harga', 'capacity' => 'stok_kursi', 'origin' => 'terminal_asal', 'destination' => 'terminal_tujuan', 'schedule' => 'waktu_berangkat', 'type' => 'tiket_bus', 'label' => 'Bus dan Travel', 'quantity_label' => 'Penumpang'],
        'antar-bandara' => ['model' => LayananAntarBandara::class, 'name' => 'nama_layanan', 'price' => 'harga', 'capacity' => 'kapasitas', 'origin' => 'lokasi_jemput', 'destination' => 'lokasi_tujuan', 'schedule' => 'waktu_penjemputan', 'type' => 'layanan_antar_bandara', 'label' => 'Antar Bandara', 'quantity_label' => 'Penumpang'],
        'atraksi' => ['model' => AtraksiWisata::class, 'name' => 'nama_atraksi', 'price' => 'harga_tiket', 'capacity' => 'stok_tiket', 'origin' => 'lokasi', 'destination' => null, 'schedule' => null, 'type' => 'atraksi_wisata', 'label' => 'Atraksi Wisata', 'quantity_label' => 'Tiket'],
    ];

    public function show(Request $request): View|RedirectResponse
    {
        $state = array_merge(
            (array) $request->session()->get('checkout.draft', []),
            (array) $request->session()->get('checkout.pending', [])
        );
        $queryState = array_intersect_key(
            $request->query(),
            array_flip(['room_id', 'check_in', 'check_out', 'guests', 'flight_id', 'passengers', 'service_category', 'trip_id', 'visit_date', 'quantity'])
        );

        if (isset($queryState['flight_id'])) {
            $activeType = $state['booking_type'] ?? (isset($state['flight_id']) ? 'flight' : 'hotel');
            if ($activeType !== 'flight' || (int) $queryState['flight_id'] !== (int) ($state['flight_id'] ?? 0)) {
                $state = [];
                $request->session()->forget(['checkout.draft', 'checkout.pending', 'checkout.token']);
            }
            $queryState['booking_type'] = 'flight';
        } elseif (isset($queryState['room_id'])) {
            $activeType = $state['booking_type'] ?? (isset($state['flight_id']) ? 'flight' : 'hotel');
            if ($activeType !== 'hotel' || (int) $queryState['room_id'] !== (int) ($state['room_id'] ?? 0)) {
                $state = [];
                $request->session()->forget(['checkout.draft', 'checkout.pending', 'checkout.token']);
            }
            $queryState['booking_type'] = 'hotel';
        }

        if (isset($queryState['service_category']) && isset($queryState['trip_id'])) {
            $requestedCategory = (string) $queryState['service_category'];
            $activeType = $state['booking_type'] ?? 'hotel';
            if (
                ! isset(self::BOOKABLE_SERVICES[$requestedCategory])
                || $activeType !== $requestedCategory
                || (int) $queryState['trip_id'] !== (int) ($state['trip_id'] ?? 0)
            ) {
                $state = [];
                $request->session()->forget(['checkout.draft', 'checkout.pending', 'checkout.token']);
            }
            $queryState['booking_type'] = $requestedCategory;
        }

        if (
            (isset($queryState['flight_id']) && isset($queryState['room_id']))
            || (isset($queryState['service_category']) && (isset($queryState['flight_id']) || isset($queryState['room_id'])))
        ) {
            $state = [];
            $request->session()->forget(['checkout.draft', 'checkout.pending', 'checkout.token']);

            return redirect()->route('home')->with('status', 'Pilih satu jenis perjalanan untuk melanjutkan checkout.');
        }

        $state = array_merge($state, $queryState);
        $oldInput = $request->session()->getOldInput();
        foreach (['check_in', 'check_out', 'visit_date', 'payment_method', 'promo_code', 'special_request_note'] as $field) {
            if (array_key_exists($field, $oldInput) && is_scalar($oldInput[$field])) {
                $state[$field] = (string) $oldInput[$field];
            }
        }
        if (isset($oldInput['guests']) && is_numeric($oldInput['guests'])) {
            $state['guests'] = (int) $oldInput['guests'];
        }
        if (isset($oldInput['special_requests']) && is_array($oldInput['special_requests'])) {
            $state['special_requests'] = array_values(array_intersect(
                array_filter($oldInput['special_requests'], 'is_string'),
                array_keys(self::SPECIAL_REQUESTS)
            ));
        }
        if (isset($oldInput['passengers']) && is_numeric($oldInput['passengers'])) {
            $state['passengers'] = (int) $oldInput['passengers'];
        }
        if (isset($oldInput['quantity']) && is_numeric($oldInput['quantity'])) {
            $state['quantity'] = (int) $oldInput['quantity'];
        }
        if (isset($oldInput['passenger_names']) && is_array($oldInput['passenger_names'])) {
            $state['passenger_names'] = array_values(array_filter($oldInput['passenger_names'], 'is_string'));
        }

        $bookingType = $state['booking_type'] ?? (isset($state['flight_id']) ? 'flight' : 'hotel');
        if ($bookingType === 'flight') {
            return $this->showFlight($request, $state);
        }
        if (isset(self::BOOKABLE_SERVICES[$bookingType])) {
            return $this->showBookableService($request, $state);
        }

        $roomId = filter_var($state['room_id'] ?? null, FILTER_VALIDATE_INT);
        $room = $roomId ? KamarHotel::query()->find($roomId) : null;

        if (! $room || ! $this->roomHasStock($room)) {
            return redirect()
                ->route('services.show', ['service' => 'hotel'])
                ->with('status', 'Pilih kamar yang tersedia sebelum melanjutkan checkout.');
        }

        $token = $request->session()->get('checkout.token');
        if (! is_string($token) || ! Str::isUuid($token)) {
            $token = (string) Str::uuid();
            $request->session()->put('checkout.token', $token);
        }

        $state['booking_type'] = 'hotel';
        $state['room_id'] = $room->id;
        $state['checkout_token'] = $token;
        $state['check_in'] = $this->normalizeDate($state['check_in'] ?? null);
        $state['check_out'] = $this->normalizeDate($state['check_out'] ?? null);
        $state['guests'] = max(1, (int) ($state['guests'] ?? 1));
        $state['payment_method'] = in_array($state['payment_method'] ?? null, array_keys(self::PAYMENT_METHODS), true)
            ? $state['payment_method']
            : 'virtual_account';
        $state['promo_code'] = strtoupper(trim((string) ($state['promo_code'] ?? '')));
        $state['special_requests'] = array_values(array_intersect(
            (array) ($state['special_requests'] ?? []),
            array_keys(self::SPECIAL_REQUESTS)
        ));
        $state['special_request_note'] = (string) ($state['special_request_note'] ?? '');
        $request->session()->put('checkout.draft', $state);

        $coupon = $this->activeCouponForDisplay($state['promo_code']);
        $quote = $this->quoteForDisplay($room, $state, $coupon);

        return view('checkout', [
            'room' => $room,
            'flight' => null,
            'bookingType' => 'hotel',
            'state' => $state,
            'quote' => $quote,
            'coupon' => $coupon,
            'paymentMethods' => self::PAYMENT_METHODS,
            'specialRequests' => self::SPECIAL_REQUESTS,
            'serviceFee' => self::SERVICE_FEE_CENTS / 100,
            'today' => now()->toDateString(),
        ]);
    }

    private function showFlight(Request $request, array $state): View|RedirectResponse
    {
        $flightId = filter_var($state['flight_id'] ?? null, FILTER_VALIDATE_INT);
        $flight = $flightId ? TiketPesawat::query()->find($flightId) : null;

        if (! $flight || ! $this->flightHasSeats($flight)) {
            return redirect()
                ->route('trips.search', ['category' => 'pesawat'])
                ->with('status', 'Penerbangan yang dipilih sudah tidak tersedia. Silakan pilih penerbangan lain.');
        }

        $token = $request->session()->get('checkout.token');
        if (! is_string($token) || ! Str::isUuid($token)) {
            $token = (string) Str::uuid();
            $request->session()->put('checkout.token', $token);
        }

        $state['booking_type'] = 'flight';
        $state['flight_id'] = $flight->id;
        $state['checkout_token'] = $token;
        $state['passengers'] = max(1, min(100, (int) ($state['passengers'] ?? 1)));
        $state['passenger_names'] = array_slice(
            array_pad((array) ($state['passenger_names'] ?? []), $state['passengers'], ''),
            0,
            $state['passengers']
        );
        $state['payment_method'] = in_array($state['payment_method'] ?? null, array_keys(self::PAYMENT_METHODS), true)
            ? $state['payment_method']
            : 'virtual_account';
        $state['promo_code'] = strtoupper(trim((string) ($state['promo_code'] ?? '')));
        $state['special_request_note'] = (string) ($state['special_request_note'] ?? '');
        $state['special_requests'] = [];
        $request->session()->put('checkout.draft', $state);

        $coupon = $this->activeCouponForDisplay($state['promo_code']);

        return view('checkout', [
            'room' => null,
            'flight' => $flight,
            'bookingType' => 'flight',
            'state' => $state,
            'quote' => $this->quoteForFlightDisplay($flight, $state, $coupon),
            'coupon' => $coupon,
            'paymentMethods' => self::PAYMENT_METHODS,
            'specialRequests' => [],
            'serviceFee' => 0,
            'today' => now()->toDateString(),
        ]);
    }

    private function showBookableService(Request $request, array $state): View|RedirectResponse
    {
        $category = $state['booking_type'];
        $definition = self::BOOKABLE_SERVICES[$category];
        $tripId = filter_var($state['trip_id'] ?? null, FILTER_VALIDATE_INT);
        $trip = $tripId ? $definition['model']::query()->find($tripId) : null;

        if (! $trip || ! $this->serviceHasCapacity($category, $trip)) {
            return redirect()
                ->route('services.show', ['service' => $category])
                ->with('status', 'Layanan yang dipilih sudah tidak tersedia. Silakan pilih layanan lain.');
        }

        $token = $request->session()->get('checkout.token');
        if (! is_string($token) || ! Str::isUuid($token)) {
            $token = (string) Str::uuid();
            $request->session()->put('checkout.token', $token);
        }

        $quantity = max(1, min(100, (int) ($state['quantity'] ?? $state['passengers'] ?? 1)));
        $state['booking_type'] = $category;
        $state['trip_id'] = $trip->id;
        $state['checkout_token'] = $token;
        $state['quantity'] = $quantity;
        $state['passengers'] = $quantity;
        $state['passenger_names'] = array_slice(
            array_pad((array) ($state['passenger_names'] ?? []), $quantity, ''),
            0,
            $quantity
        );
        $state['payment_method'] = in_array($state['payment_method'] ?? null, array_keys(self::PAYMENT_METHODS), true)
            ? $state['payment_method']
            : 'virtual_account';
        $state['promo_code'] = strtoupper(trim((string) ($state['promo_code'] ?? '')));
        $state['visit_date'] = $category === 'atraksi'
            ? $this->normalizeDate($state['visit_date'] ?? null)
            : '';
        $state['special_request_note'] = (string) ($state['special_request_note'] ?? '');
        $state['special_requests'] = [];
        $request->session()->put('checkout.draft', $state);

        $coupon = $this->activeCouponForDisplay($state['promo_code']);

        return view('checkout', [
            'room' => null,
            'flight' => null,
            'trip' => $trip,
            'tripCategory' => $category,
            'serviceDefinition' => $definition,
            'bookingType' => $category,
            'state' => $state,
            'quote' => $this->quoteForServiceDisplay($category, $trip, $quantity, $coupon),
            'coupon' => $coupon,
            'paymentMethods' => self::PAYMENT_METHODS,
            'specialRequests' => [],
            'serviceFee' => 0,
            'today' => now()->toDateString(),
            'minimumVisitDate' => $category === 'atraksi' && Schema::hasColumn('atraksi_wisata', 'tanggal_mulai')
                ? ($trip->tanggal_mulai?->toDateString() ?? now()->toDateString())
                : now()->toDateString(),
            'maximumVisitDate' => $category === 'atraksi' && Schema::hasColumn('atraksi_wisata', 'tanggal_selesai')
                ? $trip->tanggal_selesai?->toDateString()
                : null,
        ]);
    }

    public function continueAsGuest(Request $request): RedirectResponse
    {
        $state = $this->validatedCheckout($request);
        $this->assertSessionToken(
            $request,
            $state['checkout_token'],
            $state['booking_type'],
            $this->bookingSelectionId($state)
        );
        $this->validateSelectedBooking($state);
        $this->couponFromCode($state['promo_code'] ?? null);

        $request->session()->put([
            'checkout.draft' => $state,
            'checkout.pending' => $state,
        ]);

        return redirect()
            ->route('login')
            ->with('status', 'Silakan masuk untuk melanjutkan pembayaran. Informasi checkout Anda tersimpan.');
    }

    public function applyCoupon(Request $request): RedirectResponse
    {
        $state = $this->validatedCheckout($request);
        $this->assertSessionToken(
            $request,
            $state['checkout_token'],
            $state['booking_type'],
            $this->bookingSelectionId($state)
        );
        $this->validateSelectedBooking($state);

        if (blank($state['promo_code'] ?? null)) {
            throw ValidationException::withMessages([
                'promo_code' => 'Masukkan kode promo terlebih dahulu.',
            ]);
        }

        $this->couponFromCode($state['promo_code']);
        $request->session()->put('checkout.draft', $state);

        return redirect()->route('checkout')->with('status', 'Kode promo berhasil diterapkan.');
    }

    public function pay(Request $request): RedirectResponse
    {
        $state = $this->validatedCheckout($request);
        $this->assertSessionToken(
            $request,
            $state['checkout_token'],
            $state['booking_type'],
            $this->bookingSelectionId($state)
        );
        if ($state['booking_type'] === 'flight') {
            return $this->payForFlight($request, $state);
        }
        if ($state['booking_type'] !== 'hotel') {
            return $this->payForService($request, $state);
        }

        $user = $request->user();
        $order = DB::transaction(function () use ($state, $user) {
            $existingOrder = Pesanan::query()->where('checkout_token', $state['checkout_token'])->first();
            if ($existingOrder) {
                abort_unless((int) $existingOrder->user_id === (int) $user->id, 403);

                return $existingOrder;
            }

            $room = KamarHotel::query()
                ->whereKey($state['room_id'])
                ->lockForUpdate()
                ->first();

            $booking = $this->validateBooking($state, $room);
            $coupon = $this->couponFromCode($state['promo_code'] ?? null);
            $quote = $this->quote($room, $booking['nights'], $coupon);

            $order = Pesanan::query()->firstOrCreate(
                ['checkout_token' => $state['checkout_token']],
                [
                    'user_id' => $user->id,
                    'kupon_id' => $coupon?->id,
                    'kode_booking' => $this->newBookingCode(),
                    'total_harga' => $quote['total'],
                    'biaya_layanan' => $quote['service_fee'],
                    'diskon_harga' => $quote['discount'],
                    'status_pesanan' => 'menunggu_pembayaran',
                    'tanggal_pesan' => now(),
                ]
            );

            if (! $order->wasRecentlyCreated) {
                abort_unless((int) $order->user_id === (int) $user->id, 403);

                return $order;
            }

            $order->details()->create([
                'layanan_id' => $room->id,
                'layanan_type' => 'kamar_hotel',
                'layanan_nama' => $room->nama_hotel.' - '.$room->tipe_kamar,
                'harga_satuan' => $room->harga_per_malam,
                'kuantitas' => $booking['nights'],
                'tanggal_check_in' => $state['check_in'],
                'tanggal_check_out' => $state['check_out'],
                'jumlah_tamu' => $state['guests'],
                'permintaan_khusus' => $this->specialRequestText($state),
                'rincian_layanan' => [
                    'kategori' => 'Hotel',
                    'nama_layanan' => $room->nama_hotel.' - '.$room->tipe_kamar,
                    'tanggal_check_in' => $state['check_in'],
                    'tanggal_check_out' => $state['check_out'],
                    'jumlah_tamu' => $state['guests'],
                ],
            ]);

            $order->payments()->create([
                'metode_bayar' => self::PAYMENT_METHODS[$state['payment_method']],
                'status_bayar' => 'menunggu',
            ]);

            $room->decrement('stok_kamar');

            return $order;
        });

        $request->session()->forget(['checkout.draft', 'checkout.pending', 'checkout.token']);

        return redirect()->route('checkout.success', ['pesanan' => $order->id]);
    }

    private function payForFlight(Request $request, array $state): RedirectResponse
    {
        $user = $request->user();
        $order = DB::transaction(function () use ($state, $user) {
            $existingOrder = Pesanan::query()->where('checkout_token', $state['checkout_token'])->first();
            if ($existingOrder) {
                abort_unless((int) $existingOrder->user_id === (int) $user->id, 403);

                return $existingOrder;
            }

            $flight = TiketPesawat::query()
                ->whereKey($state['flight_id'])
                ->lockForUpdate()
                ->first();

            $booking = $this->validateFlightBooking($state, $flight);
            $coupon = $this->couponFromCode($state['promo_code'] ?? null);
            $quote = $this->quoteFlight($booking['flight'], $booking['passengers'], $coupon);
            $flight = $booking['flight'];

            $order = Pesanan::query()->firstOrCreate(
                ['checkout_token' => $state['checkout_token']],
                [
                    'user_id' => $user->id,
                    'kupon_id' => $coupon?->id,
                    'kode_booking' => $this->newBookingCode(),
                    'total_harga' => $quote['total'],
                    'biaya_layanan' => $quote['service_fee'],
                    'diskon_harga' => $quote['discount'],
                    'status_pesanan' => 'menunggu_pembayaran',
                    'tanggal_pesan' => now(),
                ]
            );

            if (! $order->wasRecentlyCreated) {
                abort_unless((int) $order->user_id === (int) $user->id, 403);

                return $order;
            }

            $order->details()->create([
                'layanan_id' => $flight->id,
                'layanan_type' => 'tiket_pesawat',
                'layanan_nama' => $flight->maskapai.' ('.$flight->kode_penerbangan.') - '.$flight->bandara_asal.' - '.$flight->bandara_tujuan,
                'harga_satuan' => $flight->harga,
                'kuantitas' => $booking['passengers'],
                'permintaan_khusus' => $state['special_request_note'] ?: null,
                'rincian_layanan' => [
                    'kategori' => 'Pesawat',
                    'maskapai' => $flight->maskapai,
                    'kode_penerbangan' => $flight->kode_penerbangan,
                    'bandara_asal' => $flight->bandara_asal,
                    'bandara_tujuan' => $flight->bandara_tujuan,
                    'waktu_berangkat' => $flight->waktu_berangkat?->toDateTimeString(),
                    'nama_penumpang' => $booking['passenger_names'],
                ],
            ]);

            $order->payments()->create([
                'metode_bayar' => self::PAYMENT_METHODS[$state['payment_method']],
                'status_bayar' => 'menunggu',
            ]);

            $flight->decrement('stok_kursi', $booking['passengers']);

            return $order;
        });

        $request->session()->forget(['checkout.draft', 'checkout.pending', 'checkout.token']);

        return redirect()->route('checkout.success', ['pesanan' => $order->id]);
    }

    private function payForService(Request $request, array $state): RedirectResponse
    {
        $category = $state['booking_type'];
        $definition = self::BOOKABLE_SERVICES[$category];
        $user = $request->user();
        $order = DB::transaction(function () use ($state, $user, $category, $definition) {
            $existingOrder = Pesanan::query()->where('checkout_token', $state['checkout_token'])->first();
            if ($existingOrder) {
                abort_unless((int) $existingOrder->user_id === (int) $user->id, 403);

                return $existingOrder;
            }

            /** @var Model|null $trip */
            $trip = $definition['model']::query()
                ->whereKey($state['trip_id'])
                ->lockForUpdate()
                ->first();

            $booking = $this->validateServiceBooking($category, $state, $trip);
            $trip = $booking['trip'];
            $coupon = $this->couponFromCode($state['promo_code'] ?? null);
            $quote = $this->quoteService($category, $trip, $booking['quantity'], $coupon);
            $order = Pesanan::query()->firstOrCreate(
                ['checkout_token' => $state['checkout_token']],
                [
                    'user_id' => $user->id,
                    'kupon_id' => $coupon?->id,
                    'kode_booking' => $this->newBookingCode(),
                    'total_harga' => $quote['total'],
                    'biaya_layanan' => $quote['service_fee'],
                    'diskon_harga' => $quote['discount'],
                    'status_pesanan' => 'menunggu_pembayaran',
                    'tanggal_pesan' => now(),
                ]
            );

            if (! $order->wasRecentlyCreated) {
                abort_unless((int) $order->user_id === (int) $user->id, 403);

                return $order;
            }

            $snapshot = $this->serviceSnapshot($category, $trip, $booking);
            $order->details()->create([
                'layanan_id' => $trip->getKey(),
                'layanan_type' => $definition['type'],
                'layanan_nama' => $snapshot['nama_layanan'],
                'harga_satuan' => $trip->getAttribute($definition['price']),
                'kuantitas' => $booking['quantity'],
                'rincian_layanan' => $snapshot,
            ]);
            $order->payments()->create([
                'metode_bayar' => self::PAYMENT_METHODS[$state['payment_method']],
                'status_bayar' => 'menunggu',
            ]);
            $trip->decrement($definition['capacity'], $booking['quantity']);

            return $order;
        });

        $request->session()->forget(['checkout.draft', 'checkout.pending', 'checkout.token']);

        return redirect()->route('checkout.success', ['pesanan' => $order->id]);
    }

    public function success(Request $request, Pesanan $pesanan): View
    {
        abort_unless((int) $pesanan->user_id === (int) $request->user()->id, 403);

        $pesanan->load(['details', 'payments']);
        $detail = $pesanan->details->first();
        $flight = $detail?->layanan_type === 'tiket_pesawat'
            ? TiketPesawat::query()->find($detail->layanan_id)
            : null;

        return view('success', [
            'order' => $pesanan,
            'detail' => $detail,
            'flight' => $flight,
            'payment' => $pesanan->payments->first(),
        ]);
    }

    private function validatedCheckout(Request $request): array
    {
        $bookingType = $request->session()->get('checkout.draft.booking_type', 'hotel');
        $rules = [
            'checkout_token' => ['required', 'uuid'],
            'payment_method' => ['required', Rule::in(array_keys(self::PAYMENT_METHODS))],
            'promo_code' => ['nullable', 'string', 'max:50'],
            'special_request_note' => ['nullable', 'string', 'max:1000'],
            'user_id' => ['prohibited'],
            'total_harga' => ['prohibited'],
            'status_pesanan' => ['prohibited'],
            'status_bayar' => ['prohibited'],
        ];

        if ($bookingType === 'flight') {
            $rules += [
                'flight_id' => ['required', 'integer', 'min:1'],
                'passengers' => ['required', 'integer', 'min:1', 'max:100'],
                'passenger_names' => ['required', 'array', 'min:1', 'max:100'],
                'passenger_names.*' => ['required', 'string', 'max:255'],
                'room_id' => ['prohibited'],
                'trip_id' => ['prohibited'],
                'service_category' => ['prohibited'],
                'check_in' => ['prohibited'],
                'check_out' => ['prohibited'],
                'guests' => ['prohibited'],
                'quantity' => ['prohibited'],
                'special_requests' => ['prohibited'],
            ];
        } elseif ($bookingType === 'hotel') {
            $rules += [
                'room_id' => ['required', 'integer', 'min:1'],
                'check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
                'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in'],
                'guests' => ['required', 'integer', 'min:1', 'max:100'],
                'flight_id' => ['prohibited'],
                'trip_id' => ['prohibited'],
                'service_category' => ['prohibited'],
                'passengers' => ['prohibited'],
                'quantity' => ['prohibited'],
                'passenger_names' => ['prohibited'],
                'special_requests' => ['nullable', 'array'],
                'special_requests.*' => ['string', Rule::in(array_keys(self::SPECIAL_REQUESTS))],
            ];
        } else {
            $rules += [
                'service_category' => ['required', Rule::in(array_keys(self::BOOKABLE_SERVICES))],
                'trip_id' => ['required', 'integer', 'min:1'],
                'quantity' => ['required', 'integer', 'min:1', 'max:100'],
                'visit_date' => $bookingType === 'atraksi'
                    ? ['required', 'date_format:Y-m-d', 'after_or_equal:today']
                    : ['prohibited'],
                'passenger_names' => in_array($bookingType, ['kereta-api', 'bus-travel'], true)
                    ? ['required', 'array', 'min:1', 'max:100']
                    : ['nullable', 'array', 'max:100'],
                'passenger_names.*' => ['required', 'string', 'max:255'],
                'room_id' => ['prohibited'],
                'flight_id' => ['prohibited'],
                'check_in' => ['prohibited'],
                'check_out' => ['prohibited'],
                'guests' => ['prohibited'],
                'passengers' => ['prohibited'],
                'special_requests' => ['prohibited'],
            ];
        }

        $state = $request->validate($rules, [
            'check_in.after_or_equal' => 'Tanggal check-in tidak boleh sebelum hari ini.',
            'check_out.after' => 'Tanggal check-out harus setelah tanggal check-in.',
            'guests.max' => 'Jumlah tamu melebihi batas yang didukung.',
            'passengers.max' => 'Jumlah penumpang melebihi batas yang didukung.',
            'user_id.prohibited' => 'Identitas pemesan ditentukan dari akun yang sedang masuk.',
            'total_harga.prohibited' => 'Total pembayaran dihitung oleh server.',
            'status_pesanan.prohibited' => 'Status pesanan tidak dapat ditentukan dari formulir.',
            'status_bayar.prohibited' => 'Status pembayaran tidak dapat ditentukan dari formulir.',
        ]);

        if (
            in_array($bookingType, ['flight', 'kereta-api', 'bus-travel'], true)
            && count($state['passenger_names'] ?? []) !== (int) ($state['passengers'] ?? $state['quantity'] ?? 0)
        ) {
            throw ValidationException::withMessages([
                'passenger_names' => 'Isi nama setiap penumpang sesuai jumlah penumpang.',
            ]);
        }
        if (in_array($bookingType, ['flight', 'kereta-api', 'bus-travel'], true)) {
            foreach ($state['passenger_names'] as $name) {
                if (trim($name) === '') {
                    throw ValidationException::withMessages([
                        'passenger_names' => 'Nama penumpang tidak boleh kosong.',
                    ]);
                }
            }
        }
        if (
            isset(self::BOOKABLE_SERVICES[$bookingType])
            && ($state['service_category'] ?? null) !== $bookingType
        ) {
            throw ValidationException::withMessages([
                'service_category' => 'Kategori layanan checkout tidak sesuai.',
            ]);
        }

        $state['booking_type'] = $bookingType;
        $state['promo_code'] = strtoupper(trim((string) ($state['promo_code'] ?? '')));
        $state['special_requests'] = array_values(array_unique($state['special_requests'] ?? []));
        $state['special_request_note'] = trim((string) ($state['special_request_note'] ?? ''));
        $state['passenger_names'] = array_values(array_map(
            static fn (string $name): string => trim($name),
            $state['passenger_names'] ?? []
        ));

        return $state;
    }

    private function assertSessionToken(Request $request, string $token, string $bookingType, int|string $selectionId): void
    {
        $sessionToken = $request->session()->get('checkout.token');
        $draft = $request->session()->get('checkout.draft', []);
        $selectionKey = match ($bookingType) {
            'flight' => 'flight_id',
            'hotel' => 'room_id',
            default => 'trip_id',
        };
        if (
            ! is_string($sessionToken)
            || ! hash_equals($sessionToken, $token)
            || ($draft['booking_type'] ?? null) !== $bookingType
            || ! is_numeric($draft[$selectionKey] ?? null)
            || (int) $draft[$selectionKey] !== (int) $selectionId
            || ($bookingType !== 'flight' && $bookingType !== 'hotel' && ($draft['booking_type'] ?? null) !== $bookingType)
        ) {
            throw ValidationException::withMessages([
                'checkout_token' => 'Sesi checkout kedaluwarsa. Muat ulang halaman checkout.',
            ]);
        }
    }

    private function validateBooking(array $state, ?KamarHotel $room = null): array
    {
        $room ??= KamarHotel::query()->find($state['room_id']);
        if (! $room || ! $this->roomHasStock($room)) {
            throw ValidationException::withMessages([
                'room_id' => 'Kamar yang dipilih sudah tidak tersedia.',
            ]);
        }

        $checkIn = Carbon::createFromFormat('!Y-m-d', $state['check_in']);
        $checkOut = Carbon::createFromFormat('!Y-m-d', $state['check_out']);
        $nights = (int) $checkIn->diffInDays($checkOut);

        if ($nights < 1 || $nights > 365) {
            throw ValidationException::withMessages([
                'check_out' => 'Durasi menginap harus antara 1 dan 365 malam.',
            ]);
        }

        if (Schema::hasColumn('kamar_hotel', 'kapasitas_tamu')) {
            $capacity = $room->getAttribute('kapasitas_tamu');
            if ($capacity !== null && (int) $state['guests'] > (int) $capacity) {
                throw ValidationException::withMessages([
                    'guests' => 'Jumlah tamu melebihi kapasitas kamar.',
                ]);
            }
        }

        if (Schema::hasColumn('kamar_hotel', 'tanggal_check_in')) {
            $availableFrom = $room->getAttribute('tanggal_check_in');
            if ($availableFrom && $checkIn->lt(Carbon::parse($availableFrom)->startOfDay())) {
                throw ValidationException::withMessages([
                    'check_in' => 'Tanggal check-in berada di luar jadwal ketersediaan kamar.',
                ]);
            }
        }

        if (Schema::hasColumn('kamar_hotel', 'tanggal_check_out')) {
            $availableUntil = $room->getAttribute('tanggal_check_out');
            if ($availableUntil && $checkOut->gt(Carbon::parse($availableUntil)->startOfDay())) {
                throw ValidationException::withMessages([
                    'check_out' => 'Tanggal check-out berada di luar jadwal ketersediaan kamar.',
                ]);
            }
        }

        return ['room' => $room, 'nights' => $nights];
    }

    private function validateSelectedBooking(array $state): array
    {
        if ($state['booking_type'] === 'flight') {
            return $this->validateFlightBooking($state);
        }
        if ($state['booking_type'] === 'hotel') {
            return $this->validateBooking($state);
        }

        return $this->validateServiceBooking($state['booking_type'], $state);
    }

    private function validateFlightBooking(array $state, ?TiketPesawat $flight = null): array
    {
        $flight ??= TiketPesawat::query()->find($state['flight_id']);
        if (! $flight || ! $this->flightHasSeats($flight)) {
            throw ValidationException::withMessages([
                'flight_id' => 'Penerbangan yang dipilih sudah tidak tersedia.',
            ]);
        }

        if ((int) $state['passengers'] > (int) $flight->stok_kursi) {
            throw ValidationException::withMessages([
                'passengers' => 'Jumlah penumpang melebihi kursi yang tersedia.',
            ]);
        }

        if (! $flight->waktu_berangkat || $flight->waktu_berangkat->isPast()) {
            throw ValidationException::withMessages([
                'flight_id' => 'Jadwal penerbangan sudah lewat atau tidak valid.',
            ]);
        }

        return [
            'flight' => $flight,
            'passengers' => (int) $state['passengers'],
            'passenger_names' => $state['passenger_names'],
        ];
    }

    private function validateServiceBooking(string $category, array $state, ?Model $trip = null): array
    {
        $definition = self::BOOKABLE_SERVICES[$category] ?? null;
        if (! $definition) {
            throw ValidationException::withMessages([
                'service_category' => 'Kategori layanan tidak dapat dipesan.',
            ]);
        }

        $trip ??= $definition['model']::query()->find($state['trip_id'] ?? null);
        if (! $trip || ! $this->serviceHasCapacity($category, $trip)) {
            throw ValidationException::withMessages([
                'trip_id' => 'Layanan yang dipilih sudah tidak tersedia.',
            ]);
        }

        $quantity = (int) ($state['quantity'] ?? 0);
        if ($quantity < 1 || $quantity > (int) $trip->getAttribute($definition['capacity'])) {
            throw ValidationException::withMessages([
                'quantity' => 'Jumlah melebihi kapasitas atau stok yang tersedia.',
            ]);
        }

        if ($category === 'atraksi') {
            $date = $state['visit_date'] ?? '';
            if (! $this->isValidDate($date) || $date < today()->toDateString()) {
                throw ValidationException::withMessages([
                    'visit_date' => 'Pilih tanggal kunjungan yang valid dan belum lewat.',
                ]);
            }
            if (Schema::hasColumn('atraksi_wisata', 'tanggal_mulai') && $trip->tanggal_mulai && $date < $trip->tanggal_mulai->toDateString()) {
                throw ValidationException::withMessages([
                    'visit_date' => 'Tanggal kunjungan belum termasuk jadwal operasional atraksi.',
                ]);
            }
            if (Schema::hasColumn('atraksi_wisata', 'tanggal_selesai') && $trip->tanggal_selesai && $date > $trip->tanggal_selesai->toDateString()) {
                throw ValidationException::withMessages([
                    'visit_date' => 'Tanggal kunjungan sudah melewati jadwal operasional atraksi.',
                ]);
            }
        } else {
            $scheduledAt = $trip->getAttribute($definition['schedule']);
            if (! $scheduledAt || Carbon::parse($scheduledAt)->isPast()) {
                throw ValidationException::withMessages([
                    'trip_id' => 'Jadwal layanan sudah lewat atau tidak valid.',
                ]);
            }
        }

        return [
            'trip' => $trip,
            'quantity' => $quantity,
            'passenger_names' => array_values($state['passenger_names'] ?? []),
            'visit_date' => $state['visit_date'] ?? null,
        ];
    }

    private function serviceHasCapacity(string $category, Model $trip): bool
    {
        $definition = self::BOOKABLE_SERVICES[$category];
        if ((int) $trip->getAttribute($definition['capacity']) < 1) {
            return false;
        }

        return ! Schema::hasColumn($trip->getTable(), 'tersedia')
            || (bool) $trip->getAttribute('tersedia');
    }

    private function serviceSnapshot(string $category, Model $trip, array $booking): array
    {
        $definition = self::BOOKABLE_SERVICES[$category];
        $name = $trip->getAttribute($definition['name']);
        $quantity = $booking['quantity'];
        $snapshot = [
            'kategori' => $definition['label'],
            'nama_layanan' => $name,
            'harga_satuan' => $trip->getAttribute($definition['price']),
            'kuantitas' => $quantity,
        ];

        if ($category === 'atraksi') {
            return $snapshot + [
                'lokasi' => $trip->lokasi,
                'tanggal_kunjungan' => $booking['visit_date'],
                'jenis_tiket' => 'Tiket masuk',
            ];
        }

        if ($category === 'antar-bandara') {
            return $snapshot + [
                'bandara' => $trip->bandara,
                'lokasi_penjemputan' => $trip->lokasi_jemput,
                'lokasi_tujuan' => $trip->lokasi_tujuan,
                'waktu_penjemputan' => $trip->waktu_penjemputan?->toDateTimeString(),
                'jenis_kendaraan' => $trip->jenis_kendaraan,
            ];
        }

        return $snapshot + [
            'asal' => $trip->getAttribute($definition['origin']),
            'tujuan' => $trip->getAttribute($definition['destination']),
            'waktu_berangkat' => $trip->getAttribute($definition['schedule'])?->toDateTimeString(),
            'nama_penumpang' => $booking['passenger_names'],
        ];
    }

    private function bookingSelectionId(array $state): int|string
    {
        return match ($state['booking_type']) {
            'flight' => $state['flight_id'],
            'hotel' => $state['room_id'],
            default => $state['trip_id'],
        };
    }

    private function roomHasStock(KamarHotel $room): bool
    {
        if ((int) $room->stok_kamar < 1) {
            return false;
        }

        return ! Schema::hasColumn('kamar_hotel', 'tersedia')
            || (bool) $room->getAttribute('tersedia');
    }

    private function flightHasSeats(TiketPesawat $flight): bool
    {
        if ((int) $flight->stok_kursi < 1) {
            return false;
        }

        return ! Schema::hasColumn('tiket_pesawat', 'tersedia')
            || (bool) $flight->getAttribute('tersedia');
    }

    private function couponFromCode(?string $code): ?KuponPromo
    {
        if (blank($code)) {
            return null;
        }

        $coupon = KuponPromo::query()
            ->where('kode_promo', strtoupper(trim($code)))
            ->whereDate('berlaku_hingga', '>=', today())
            ->first();

        if (
            ! $coupon
            || (int) $coupon->diskon_persen < 0
            || (int) $coupon->diskon_persen > 100
            || (float) $coupon->maksimal_diskon < 0
        ) {
            throw ValidationException::withMessages([
                'promo_code' => 'Kode promo tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        return $coupon;
    }

    private function activeCouponForDisplay(string $code): ?KuponPromo
    {
        if ($code === '') {
            return null;
        }

        return KuponPromo::query()
            ->where('kode_promo', $code)
            ->whereDate('berlaku_hingga', '>=', today())
            ->first();
    }

    private function quoteForDisplay(KamarHotel $room, array $state, ?KuponPromo $coupon): ?array
    {
        if (
            ! $this->isValidDate($state['check_in'] ?? null)
            || ! $this->isValidDate($state['check_out'] ?? null)
            || $state['check_out'] <= $state['check_in']
        ) {
            return null;
        }

        $nights = (int) Carbon::createFromFormat('!Y-m-d', $state['check_in'])
            ->diffInDays(Carbon::createFromFormat('!Y-m-d', $state['check_out']));

        if ($nights < 1 || $nights > 365) {
            return null;
        }

        return $this->quote($room, $nights, $coupon);
    }

    private function quoteForFlightDisplay(TiketPesawat $flight, array $state, ?KuponPromo $coupon): ?array
    {
        $passengers = filter_var($state['passengers'] ?? null, FILTER_VALIDATE_INT);
        if (! $passengers || $passengers < 1 || $passengers > 100) {
            return null;
        }

        return $this->quoteFlight($flight, $passengers, $coupon);
    }

    private function quoteForServiceDisplay(string $category, Model $trip, int $quantity, ?KuponPromo $coupon): ?array
    {
        $definition = self::BOOKABLE_SERVICES[$category];
        if ($quantity < 1 || $quantity > (int) $trip->getAttribute($definition['capacity'])) {
            return null;
        }

        return $this->quoteService($category, $trip, $quantity, $coupon);
    }

    private function quote(KamarHotel $room, int $nights, ?KuponPromo $coupon): array
    {
        $nightlyRateCents = (int) round((float) $room->harga_per_malam * 100);
        $subtotalCents = $nightlyRateCents * $nights;
        $discountCents = 0;

        if ($coupon) {
            $percentageDiscount = intdiv($subtotalCents * (int) $coupon->diskon_persen, 100);
            $maximumDiscount = (int) round((float) $coupon->maksimal_diskon * 100);
            $discountCents = min($percentageDiscount, $maximumDiscount);
        }

        $totalCents = max(0, $subtotalCents + self::SERVICE_FEE_CENTS - $discountCents);
        if ($totalCents > 999999999999) {
            throw ValidationException::withMessages([
                'check_out' => 'Total pesanan melebihi batas transaksi.',
            ]);
        }

        return [
            'nights' => $nights,
            'subtotal' => $this->centsToDecimal($subtotalCents),
            'service_fee' => $this->centsToDecimal(self::SERVICE_FEE_CENTS),
            'discount' => $this->centsToDecimal($discountCents),
            'total' => $this->centsToDecimal($totalCents),
        ];
    }

    private function quoteFlight(TiketPesawat $flight, int $passengers, ?KuponPromo $coupon): array
    {
        $unitPriceCents = (int) round((float) $flight->harga * 100);
        $subtotalCents = $unitPriceCents * $passengers;
        $discountCents = 0;

        if ($coupon) {
            $percentageDiscount = intdiv($subtotalCents * (int) $coupon->diskon_persen, 100);
            $maximumDiscount = (int) round((float) $coupon->maksimal_diskon * 100);
            $discountCents = min($percentageDiscount, $maximumDiscount);
        }

        $totalCents = max(0, $subtotalCents - $discountCents);
        if ($totalCents > 999999999999) {
            throw ValidationException::withMessages([
                'passengers' => 'Total pesanan melebihi batas transaksi.',
            ]);
        }

        return [
            'quantity' => $passengers,
            'subtotal' => $this->centsToDecimal($subtotalCents),
            'service_fee' => '0.00',
            'discount' => $this->centsToDecimal($discountCents),
            'total' => $this->centsToDecimal($totalCents),
        ];
    }

    private function quoteService(string $category, Model $trip, int $quantity, ?KuponPromo $coupon): array
    {
        $definition = self::BOOKABLE_SERVICES[$category];
        $subtotalCents = (int) round((float) $trip->getAttribute($definition['price']) * 100) * $quantity;
        $discountCents = 0;

        if ($coupon) {
            $discountCents = min(
                intdiv($subtotalCents * (int) $coupon->diskon_persen, 100),
                (int) round((float) $coupon->maksimal_diskon * 100)
            );
        }

        $totalCents = max(0, $subtotalCents - $discountCents);
        if ($totalCents > 999999999999) {
            throw ValidationException::withMessages([
                'quantity' => 'Total pesanan melebihi batas transaksi.',
            ]);
        }

        return [
            'quantity' => $quantity,
            'subtotal' => $this->centsToDecimal($subtotalCents),
            'service_fee' => '0.00',
            'discount' => $this->centsToDecimal($discountCents),
            'total' => $this->centsToDecimal($totalCents),
        ];
    }

    private function newBookingCode(): string
    {
        return 'JY-'.strtoupper((string) Str::ulid());
    }

    private function specialRequestText(array $state): ?string
    {
        $selected = array_map(
            static fn (string $key): string => self::SPECIAL_REQUESTS[$key],
            $state['special_requests'] ?? []
        );
        $note = trim((string) ($state['special_request_note'] ?? ''));
        if ($note !== '') {
            $selected[] = $note;
        }

        return $selected === [] ? null : implode('; ', $selected);
    }

    private function normalizeDate(mixed $value): string
    {
        return $this->isValidDate($value) ? $value : '';
    }

    private function isValidDate(mixed $value): bool
    {
        if (! is_string($value)) {
            return false;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function centsToDecimal(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
