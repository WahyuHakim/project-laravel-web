<?php

namespace Tests\Feature;

use App\Models\AtraksiWisata;
use App\Models\KamarHotel;
use App\Models\LayananAntarBandara;
use App\Models\Pesanan;
use App\Models\TiketBus;
use App\Models\TiketKereta;
use App\Models\TiketPesawat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_checkout_is_preserved_through_login_and_identity_is_not_requested_again(): void
    {
        $room = $this->createRoom();
        $this->get(route('checkout', ['room_id' => $room->id]))->assertOk();
        $token = session('checkout.token');
        $checkout = $this->checkoutData($room, $token);

        $this->post(route('checkout.continue'), $checkout)
            ->assertRedirect(route('login'))
            ->assertSessionHas('checkout.pending.check_in', $checkout['check_in']);

        $user = User::factory()->create([
            'nama' => 'Ayu JalanYuk',
            'email' => 'ayu@example.test',
        ]);
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('checkout'));

        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee('Ayu JalanYuk')
            ->assertSee('ayu@example.test')
            ->assertSee('value="'.$checkout['check_in'].'"', false)
            ->assertSee('name="payment_method"', false)
            ->assertDontSee('name="full_name"', false)
            ->assertDontSee('name="phone"', false);
    }

    public function test_guest_cannot_access_payment_endpoint(): void
    {
        $this->post(route('checkout.pay'))->assertRedirect(route('login'));
        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_authenticated_checkout_uses_session_user_server_price_and_pending_status(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $room = $this->createRoom();

        $user->refresh();
        $otherUser->refresh();
        $this->actingAs($user)->get(route('checkout', ['room_id' => $room->id]))->assertOk();
        $token = session('checkout.token');
        $checkout = $this->checkoutData($room, $token);

        $this->post(route('checkout.pay'), array_merge($checkout, [
            'room_id' => $this->createRoom()->id,
        ]))->assertSessionHasErrors('checkout_token');
        $this->assertDatabaseCount('pesanan', 0);

        $this->post(route('checkout.pay'), array_merge($checkout, [
            'user_id' => $otherUser->id,
            'total_harga' => 1,
        ]))->assertSessionHasErrors(['user_id', 'total_harga']);
        $this->assertDatabaseCount('pesanan', 0);

        $this->post(route('checkout.pay'), $checkout)
            ->assertRedirect(route('checkout.success', ['pesanan' => 1]));

        $order = Pesanan::query()->with(['details', 'payments'])->firstOrFail();
        $this->assertSame($user->id, $order->user_id);
        $this->assertSame('128500.00', $order->total_harga);
        $this->assertSame('menunggu_pembayaran', $order->status_pesanan);
        $this->assertSame(1, $order->details->count());
        $this->assertSame(now()->addDay()->toDateString(), $order->details->first()->tanggal_check_in->toDateString());
        $this->assertSame('Transfer Bank Virtual Account', $order->payments->first()->metode_bayar);
        $this->assertSame('menunggu', $order->payments->first()->status_bayar);
        $this->get(route('checkout.success', ['pesanan' => $order->id]))
            ->assertOk()
            ->assertSee('Pembayaran belum dikonfirmasi')
            ->assertSee('menunggu');

        $this->actingAs($otherUser)
            ->get(route('checkout.success', ['pesanan' => $order->id]))
            ->assertForbidden();

        $this->actingAs($user)->post(route('checkout.pay'), $checkout);
        $this->assertDatabaseCount('pesanan', 1);
        $this->assertDatabaseCount('pembayaran', 1);
    }

    public function test_checkout_rejects_past_dates_and_guest_count_above_room_capacity(): void
    {
        $user = User::factory()->create();
        $user->refresh();
        $room = $this->createRoom();

        $this->actingAs($user)->get(route('checkout', ['room_id' => $room->id]))->assertOk();
        $checkout = $this->checkoutData($room, session('checkout.token'));

        $this->post(route('checkout.pay'), array_merge($checkout, [
            'check_in' => now()->subDay()->toDateString(),
        ]))->assertSessionHasErrors('check_in');

        $this->post(route('checkout.pay'), array_merge($checkout, [
            'guests' => 3,
        ]))->assertSessionHasErrors('guests');

        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_guest_flight_selection_survives_login_and_checkout_shows_selected_database_flight(): void
    {
        $flight = $this->createFlight();
        $this->get(route('checkout', ['flight_id' => $flight->id, 'passengers' => 2]))
            ->assertOk()
            ->assertSee('Jalan Air')
            ->assertSee('Medan')
            ->assertSee('Banda Aceh')
            ->assertSee('Detail Penerbangan')
            ->assertSee('1.000.000')
            ->assertDontSee('Check-in')
            ->assertDontSee('Hotel Aman');

        $checkout = [
            'checkout_token' => session('checkout.token'),
            'flight_id' => $flight->id,
            'passengers' => 2,
            'passenger_names' => ['Nadia Putri', 'Raka Putra'],
            'payment_method' => 'virtual_account',
        ];

        $this->post(route('checkout.continue'), $checkout)
            ->assertRedirect(route('login'))
            ->assertSessionHas('checkout.pending.flight_id', $flight->id)
            ->assertSessionHas('checkout.pending.passengers', 2);

        $user = User::factory()->create(['email' => 'flight-guest@example.test']);
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('checkout'));

        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee('Jalan Air')
            ->assertSee('Medan')
            ->assertSee('Banda Aceh')
            ->assertSee('value="2"', false)
            ->assertDontSee('Check-in')
            ->assertDontSee('Hotel Aman');
    }

    public function test_authenticated_flight_order_uses_database_price_and_passenger_availability(): void
    {
        $user = User::factory()->create();
        $user->refresh();
        $flight = $this->createFlight(capacity: 3);

        $this->actingAs($user)
            ->get(route('checkout', ['flight_id' => $flight->id, 'passengers' => 2]))
            ->assertOk();

        $checkout = [
            'checkout_token' => session('checkout.token'),
            'flight_id' => $flight->id,
            'passengers' => 2,
            'passenger_names' => ['Nadia Putri', 'Raka Putra'],
            'payment_method' => 'e_wallet',
        ];

        $this->post(route('checkout.pay'), array_merge($checkout, [
            'passengers' => 4,
            'passenger_names' => ['Nadia Putri', 'Raka Putra', 'Dina Putri', 'Raka Putra'],
        ]))
            ->assertSessionHasErrors('passengers');
        $this->post(route('checkout.pay'), array_merge($checkout, ['flight_id' => $this->createFlight()->id]))
            ->assertSessionHasErrors('checkout_token');
        $this->assertDatabaseCount('pesanan', 0);

        $this->post(route('checkout.pay'), array_merge($checkout, ['total_harga' => 1]))
            ->assertSessionHasErrors('total_harga');

        $this->post(route('checkout.pay'), $checkout)
            ->assertRedirect(route('checkout.success', ['pesanan' => 1]));

        $order = Pesanan::query()->with(['details', 'payments'])->firstOrFail();
        $detail = $order->details->first();
        $this->assertSame($user->id, $order->user_id);
        $this->assertSame('1000000.00', $order->total_harga);
        $this->assertSame('tiket_pesawat', $detail->layanan_type);
        $this->assertSame($flight->id, $detail->layanan_id);
        $this->assertSame(2, $detail->kuantitas);
        $this->assertSame('500000.00', $detail->harga_satuan);
        $this->assertSame('E-Wallet (GoPay, OVO, DANA)', $order->payments->first()->metode_bayar);
        $this->assertSame('menunggu', $order->payments->first()->status_bayar);

        $this->get(route('checkout.success', ['pesanan' => $order->id]))
            ->assertOk()
            ->assertSee($order->kode_booking)
            ->assertSee('Medan')
            ->assertSee('Banda Aceh')
            ->assertSee('2 penumpang')
            ->assertSee('menunggu');

        $this->post(route('checkout.pay'), $checkout);
        $this->assertDatabaseCount('pesanan', 1);
        $this->assertDatabaseCount('pembayaran', 1);
    }

    public function test_train_bus_airport_transfer_and_attraction_can_be_checked_out_with_pending_payment(): void
    {
        $user = User::factory()->create();
        $user->refresh();
        $this->actingAs($user);
        $visitDate = today()->addDays(5)->toDateString();
        $services = [
            [
                'category' => 'kereta-api',
                'model' => TiketKereta::query()->create([
                    'nama_kereta' => 'Argo Uji', 'stasiun_asal' => 'Gambir', 'stasiun_tujuan' => 'Bandung',
                    'waktu_berangkat' => now()->addDays(3)->setTime(8, 30), 'harga' => 150000, 'stok_kursi' => 5,
                    'tersedia' => true,
                ]),
                'type' => 'tiket_kereta',
                'name' => 'Argo Uji',
            ],
            [
                'category' => 'bus-travel',
                'model' => TiketBus::query()->create([
                    'nama_po' => 'Travel Uji', 'terminal_asal' => 'Jakarta', 'terminal_tujuan' => 'Bandung',
                    'waktu_berangkat' => now()->addDays(3)->setTime(9, 0), 'harga' => 100000, 'stok_kursi' => 5,
                    'tersedia' => true,
                ]),
                'type' => 'tiket_bus',
                'name' => 'Travel Uji',
            ],
            [
                'category' => 'antar-bandara',
                'model' => LayananAntarBandara::query()->create([
                    'nama_layanan' => 'Transfer CGK', 'bandara' => 'CGK', 'lokasi_jemput' => 'Terminal 3',
                    'lokasi_tujuan' => 'Jakarta', 'jenis_kendaraan' => 'MPV',
                    'waktu_penjemputan' => now()->addDays(3)->setTime(10, 0), 'harga' => 250000,
                    'kapasitas' => 5, 'tersedia' => true,
                ]),
                'type' => 'layanan_antar_bandara',
                'name' => 'Transfer CGK',
            ],
            [
                'category' => 'atraksi',
                'model' => AtraksiWisata::query()->create([
                    'nama_atraksi' => 'Candi Uji', 'lokasi' => 'Magelang', 'deskripsi' => 'Kunjungan',
                    'tanggal_mulai' => today()->toDateString(), 'tanggal_selesai' => today()->addDays(10)->toDateString(),
                    'harga_tiket' => 50000, 'stok_tiket' => 10, 'tersedia' => true,
                ]),
                'type' => 'atraksi_wisata',
                'name' => 'Candi Uji',
            ],
        ];

        foreach ($services as $service) {
            $query = [
                'service_category' => $service['category'],
                'trip_id' => $service['model']->id,
                'quantity' => 2,
            ];
            if ($service['category'] === 'atraksi') {
                $query['visit_date'] = $visitDate;
            }

            $this->get(route('checkout', $query))
                ->assertOk()
                ->assertSee($service['name'])
                ->assertSee('Pilih Metode Pembayaran');

            $payload = [
                'checkout_token' => session('checkout.token'),
                'service_category' => $service['category'],
                'trip_id' => $service['model']->id,
                'quantity' => 2,
                'payment_method' => 'virtual_account',
            ];
            if (in_array($service['category'], ['kereta-api', 'bus-travel'], true)) {
                $payload['passenger_names'] = ['Dina Uji', 'Raka Uji'];
            }
            if ($service['category'] === 'atraksi') {
                $payload['visit_date'] = $visitDate;
            }

            $this->post(route('checkout.pay'), $payload)->assertRedirect();
            $order = Pesanan::query()->with(['details', 'payments'])->latest('id')->firstOrFail();
            $detail = $order->details->first();

            $this->assertSame($user->id, $order->user_id);
            $this->assertSame('menunggu_pembayaran', $order->status_pesanan);
            $this->assertSame('menunggu', $order->payments->first()->status_bayar);
            $this->assertSame($service['type'], $detail->layanan_type);
            $this->assertSame(2, $detail->kuantitas);
            $this->assertNotEmpty($order->kode_booking);

            $this->get(route('checkout.success', ['pesanan' => $order->id]))
                ->assertOk()
                ->assertSee($service['name'])
                ->assertSee($order->kode_booking)
                ->assertSee('menunggu')
                ->assertDontSee('Check-in');
            $this->get(route('orders.index'))
                ->assertOk()
                ->assertSee($service['name'])
                ->assertSee('Lihat Detail');
        }

        $this->assertDatabaseCount('pesanan', 4);
        $this->assertDatabaseCount('pembayaran', 4);
    }

    public function test_guest_train_checkout_preserves_train_and_passenger_selection_after_login(): void
    {
        $train = TiketKereta::query()->create([
            'nama_kereta' => 'Argo Login',
            'stasiun_asal' => 'Gambir',
            'stasiun_tujuan' => 'Bandung',
            'waktu_berangkat' => now()->addDays(3),
            'harga' => 150000,
            'stok_kursi' => 4,
            'tersedia' => true,
        ]);
        $this->get(route('checkout', [
            'service_category' => 'kereta-api',
            'trip_id' => $train->id,
            'quantity' => 2,
        ]))->assertOk();

        $payload = [
            'checkout_token' => session('checkout.token'),
            'service_category' => 'kereta-api',
            'trip_id' => $train->id,
            'quantity' => 2,
            'passenger_names' => ['Dina Penumpang', 'Raka Penumpang'],
            'payment_method' => 'e_wallet',
        ];
        $this->post(route('checkout.continue'), $payload)
            ->assertRedirect(route('login'))
            ->assertSessionHas('checkout.pending.trip_id', $train->id)
            ->assertSessionHas('checkout.pending.passenger_names.0', 'Dina Penumpang');

        $user = User::factory()->create(['email' => 'train-guest@example.test']);
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('checkout'));

        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee('Argo Login')
            ->assertSee('Dina Penumpang')
            ->assertSee('Raka Penumpang')
            ->assertSee('value="2"', false);
    }

    private function createRoom(): KamarHotel
    {
        return KamarHotel::query()->create([
            'nama_hotel' => 'Hotel Aman',
            'tipe_kamar' => 'Deluxe',
            'harga_per_malam' => 100000,
            'stok_kamar' => 2,
        ]);
    }

    private function checkoutData(KamarHotel $room, ?string $token): array
    {
        return [
            'room_id' => $room->id,
            'checkout_token' => $token,
            'check_in' => now()->addDay()->toDateString(),
            'check_out' => now()->addDays(2)->toDateString(),
            'guests' => 2,
            'payment_method' => 'virtual_account',
        ];
    }

    private function createFlight(int $capacity = 5): TiketPesawat
    {
        return TiketPesawat::query()->create([
            'maskapai' => 'Jalan Air',
            'kode_penerbangan' => 'JA20',
            'bandara_asal' => 'Medan',
            'bandara_tujuan' => 'Banda Aceh',
            'waktu_berangkat' => now()->addDays(3)->setTime(8, 30),
            'harga' => 500000,
            'stok_kursi' => $capacity,
            'tersedia' => true,
        ]);
    }
}
