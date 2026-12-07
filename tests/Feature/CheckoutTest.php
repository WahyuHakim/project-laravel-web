<?php

namespace Tests\Feature;

use App\Models\KamarHotel;
use App\Models\Pesanan;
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
            'payment_method' => 'e_wallet',
        ];

        $this->post(route('checkout.pay'), array_merge($checkout, ['passengers' => 4]))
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
            ->assertSee('JY-FLT-000001')
            ->assertSee('Medan')
            ->assertSee('Banda Aceh')
            ->assertSee('2 penumpang')
            ->assertSee('menunggu');

        $this->post(route('checkout.pay'), $checkout);
        $this->assertDatabaseCount('pesanan', 1);
        $this->assertDatabaseCount('pembayaran', 1);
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
