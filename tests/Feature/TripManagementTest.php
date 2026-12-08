<?php

namespace Tests\Feature;

use App\Models\KamarHotel;
use App\Models\TiketPesawat;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TripManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_read_update_and_delete_a_trip(): void
    {
        $this->actingAs($this->administrator());
        $payload = [
            'name' => 'Argo Uji',
            'origin' => 'Gambir',
            'destination' => 'Bandung',
            'departure_at' => '2026-12-10 08:30:00',
            'price' => 185000,
            'capacity' => 32,
            'available' => false,
        ];

        $created = $this->postJson('/api/trips/kereta-api', $payload)
            ->assertCreated()
            ->assertJsonPath('data.category', 'kereta-api')
            ->assertJsonPath('data.route', 'Gambir - Bandung')
            ->assertJsonPath('data.available', false);

        $id = $created->json('data.id');
        $this->assertDatabaseHas('tiket_kereta', [
            'id' => $id,
            'nama_kereta' => 'Argo Uji',
            'stasiun_tujuan' => 'Bandung',
            'harga' => 185000,
            'stok_kursi' => 32,
        ]);

        $this->getJson('/api/trips?category=kereta-api&destination=Bandung&date=2026-12-10&guests=2')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $id);

        $this->getJson("/api/trips/kereta-api/{$id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Argo Uji');

        $updatePayload = array_merge($payload, ['price' => 200000]);
        unset($updatePayload['available']);
        $this->putJson("/api/trips/kereta-api/{$id}", $updatePayload)
            ->assertOk()
            ->assertJsonPath('data.price', '200000.00')
            ->assertJsonPath('data.available', false);
        $this->assertDatabaseHas('tiket_kereta', ['id' => $id, 'harga' => 200000, 'tersedia' => false]);

        $this->deleteJson("/api/trips/kereta-api/{$id}")
            ->assertOk()
            ->assertJsonPath('message', 'Perjalanan berhasil dihapus.');
        $this->assertDatabaseMissing('tiket_kereta', ['id' => $id]);
    }

    public function test_category_specific_trip_fields_are_stored_in_their_own_tables(): void
    {
        $this->actingAs($this->administrator());
        $cases = [
            ['hotel', [
                'name' => 'Hotel Uji', 'location' => 'Bandung', 'room_type' => 'Deluxe',
                'check_in_date' => '2026-12-10', 'check_out_date' => '2026-12-12',
                'price' => 500000, 'capacity' => 4, 'guest_capacity' => 3,
            ], 'kamar_hotel', ['nama_hotel' => 'Hotel Uji', 'lokasi' => 'Bandung', 'kapasitas_tamu' => 3]],
            ['pesawat', [
                'provider' => 'Jalan Air Uji', 'code' => 'JA10', 'origin' => 'CGK', 'destination' => 'DPS',
                'departure_at' => '2026-12-10 08:30:00', 'price' => 1200000, 'capacity' => 20,
            ], 'tiket_pesawat', ['maskapai' => 'Jalan Air Uji', 'kode_penerbangan' => 'JA10']],
            ['kereta-api', [
                'name' => 'Kereta Uji', 'origin' => 'Gambir', 'destination' => 'Bandung',
                'departure_at' => '2026-12-10 08:30:00', 'price' => 185000, 'capacity' => 32,
            ], 'tiket_kereta', ['nama_kereta' => 'Kereta Uji', 'stasiun_asal' => 'Gambir']],
            ['bus-travel', [
                'provider' => 'PO Uji', 'origin' => 'Jakarta', 'destination' => 'Solo',
                'departure_at' => '2026-12-10 08:30:00', 'price' => 250000, 'capacity' => 18,
            ], 'tiket_bus', ['nama_po' => 'PO Uji', 'terminal_tujuan' => 'Solo']],
            ['antar-bandara', [
                'name' => 'Transfer Uji', 'airport' => 'CGK', 'pickup_location' => 'Terminal 3',
                'destination' => 'Jakarta', 'vehicle_type' => 'MPV',
                'departure_at' => '2026-12-10 08:30:00', 'price' => 200000, 'capacity' => 5,
            ], 'layanan_antar_bandara', ['nama_layanan' => 'Transfer Uji', 'jenis_kendaraan' => 'MPV']],
            ['atraksi', [
                'name' => 'Atraksi Uji', 'location' => 'Magelang', 'description' => 'Kunjungan',
                'operating_from' => '2026-12-10', 'operating_until' => '2026-12-20',
                'price' => 50000, 'capacity' => 100,
            ], 'atraksi_wisata', ['nama_atraksi' => 'Atraksi Uji', 'lokasi' => 'Magelang']],
        ];

        foreach ($cases as [$category, $payload, $table, $storedAttributes]) {
            $this->postJson("/api/trips/{$category}", $payload)->assertCreated();
            $this->assertDatabaseHas($table, $storedAttributes);
        }

        $this->getJson('/api/trips?q=Uji&per_page=50')
            ->assertOk()
            ->assertJsonPath('total', 6);

        $this->getJson('/api/trips?category=hotel&location=Bandung&date=2026-12-11&guests=3')
            ->assertOk()
            ->assertJsonPath('total', 1);
        $this->getJson('/api/trips?category=hotel&guests=4')
            ->assertOk()
            ->assertJsonPath('total', 0);
    }

    public function test_invalid_data_and_unauthorized_writes_are_rejected(): void
    {
        $this->postJson('/api/trips/kereta-api', ['name' => ''])
            ->assertUnauthorized();

        $this->actingAs(User::factory()->create());
        $this->postJson('/api/trips/kereta-api', [
            'name' => 'Kereta Uji',
            'origin' => 'Gambir',
            'destination' => 'Bandung',
            'departure_at' => 'not-a-date',
            'price' => -10,
            'capacity' => -1,
        ])->assertForbidden();

        $this->actingAs($this->administrator());
        $this->postJson('/api/trips/kereta-api', [
            'name' => 'Kereta Uji',
            'origin' => 'Gambir',
            'destination' => 'Bandung',
            'departure_at' => 'not-a-date',
            'price' => -10,
            'capacity' => -1,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['departure_at', 'price', 'capacity']);
    }

    public function test_availability_filter_hides_sold_out_trips(): void
    {
        $this->actingAs($this->administrator());
        $this->postJson('/api/trips/atraksi', [
            'name' => 'Atraksi Habis',
            'location' => 'Bandung',
            'price' => 50000,
            'capacity' => 0,
            'available' => true,
        ])->assertCreated()
            ->assertJsonPath('data.available', false);

        $this->getJson('/api/trips?category=atraksi&available=1')
            ->assertOk()
            ->assertJsonPath('total', 0);

        $this->getJson('/api/trips?category=atraksi&available=0')
            ->assertOk()
            ->assertJsonPath('total', 1);
    }

    public function test_flight_destinations_api_returns_unique_sorted_destinations_with_flight_data(): void
    {
        $this->createFlight('Medan Airport', 'JA01');
        $this->createFlight('Jakarta Airport', 'JA02');
        $this->createFlight('Medan Airport', 'JA03');
        $this->createFlight('Sold Out Airport', 'JA04', 0);
        $this->createFlight('Unavailable Airport', 'JA05', 8, false);

        $this->getJson('/api/trips/flight-destinations')
            ->assertOk()
            ->assertExactJson([
                'data' => ['Jakarta Airport', 'Medan Airport', 'Sold Out Airport', 'Unavailable Airport'],
            ]);

        $this->getJson('/api/trips?category=pesawat&destination=Sold%20Out%20Airport&destination_exact=1&available=1')
            ->assertOk()
            ->assertJsonPath('total', 0)
            ->assertJsonPath('data', []);
    }

    public function test_flight_destination_filter_matches_exactly_and_keeps_legacy_partial_search(): void
    {
        $this->createFlight('Aceh', 'JA01');
        $this->createFlight('Aceh Barat', 'JA02');

        $this->getJson('/api/trips?category=pesawat&destination=Aceh&destination_exact=1&available=1')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.destination', 'Aceh');

        $this->getJson('/api/trips?category=pesawat&destination=Aceh&available=1')
            ->assertOk()
            ->assertJsonPath('total', 2);

        $this->getJson('/api/trips?category=pesawat&destination=No%20Flights&destination_exact=1&available=1')
            ->assertOk()
            ->assertJsonPath('total', 0)
            ->assertJsonPath('data', []);

        $this->getJson('/api/trips?destination_exact=1')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['destination_exact']);
    }

    public function test_flight_destinations_api_returns_empty_data_when_no_flight_rows_exist(): void
    {
        $this->getJson('/api/trips/flight-destinations')
            ->assertOk()
            ->assertExactJson(['data' => []]);
    }

    public function test_home_uses_dynamic_flight_routes_instead_of_hardcoded_destinations_and_fares(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('api.trips.flight-destinations'))
            ->assertSee(route('api.trips.index'))
            ->assertSee('destination_exact')
            ->assertDontSee('Domestik')
            ->assertDontSee('Singapura')
            ->assertDontSee('Malaysia')
            ->assertDontSee('Jepang')
            ->assertDontSee('684.400')
            ->assertDontSee('Yogyakarta (YIA)');
    }

    public function test_search_page_displays_database_results_matching_the_submitted_filters(): void
    {
        $this->get('/search')
            ->assertOk()
            ->assertSee('Belum ada perjalanan yang sesuai dengan pencarian.');

        $hotel = KamarHotel::query()->create([
            'nama_hotel' => 'Hotel Hasil Pencarian',
            'tipe_kamar' => 'Deluxe',
            'harga_per_malam' => 500000,
            'stok_kamar' => 3,
            'lokasi' => 'Bandung',
            'tanggal_check_in' => '2026-12-10',
            'tanggal_check_out' => '2026-12-12',
            'kapasitas_tamu' => 2,
        ]);
        KamarHotel::query()->create([
            'nama_hotel' => 'Hotel Lokasi Lain',
            'tipe_kamar' => 'Standard',
            'harga_per_malam' => 300000,
            'stok_kamar' => 2,
            'lokasi' => 'Jakarta',
            'kapasitas_tamu' => 2,
        ]);

        $this->get('/search?category=hotel&location=Bandung&date=2026-12-10&guests=2')
            ->assertOk()
            ->assertSee('Hotel Hasil Pencarian')
            ->assertSee('Rp 500.000')
            ->assertSee(route('checkout', ['room_id' => $hotel->id, 'guests' => 2]))
            ->assertSee('Ditemukan 1 pilihan')
            ->assertDontSee('Hotel Lokasi Lain')
            ->assertDontSee('Choice Stay Hotel Denpasar');
    }

    public function test_flight_search_action_goes_directly_to_checkout_with_selected_passenger_count(): void
    {
        $flight = $this->createFlight('Banda Aceh', 'JA20', 5);
        $flight->update(['bandara_asal' => 'Medan']);

        $this->get('/search?category=pesawat&location=Medan&date=2026-12-10&guests=2')
            ->assertOk()
            ->assertSee('Jalan Air')
            ->assertSee('Medan - Banda Aceh')
            ->assertSee('Pesan Sekarang')
            ->assertSee('flight_id='.$flight->id.'&amp;passengers=2', false)
            ->assertDontSee(route('api.trips.show', ['category' => 'pesawat', 'id' => $flight->id]), false);
    }

    public function test_search_uses_only_columns_available_in_the_legacy_service_tables(): void
    {
        Schema::table('kamar_hotel', function (Blueprint $table) {
            $table->dropColumn([
                'lokasi',
                'tanggal_check_in',
                'tanggal_check_out',
                'kapasitas_tamu',
                'tersedia',
            ]);
        });
        Schema::table('tiket_pesawat', function (Blueprint $table) {
            $table->dropColumn('tersedia');
        });
        Schema::table('atraksi_wisata', function (Blueprint $table) {
            $table->dropColumn(['tanggal_mulai', 'tanggal_selesai', 'tersedia']);
            $table->date('tanggal_operasional')->nullable();
        });

        KamarHotel::query()->create([
            'nama_hotel' => 'Hotel Aceh Uji',
            'tipe_kamar' => 'Deluxe',
            'fasilitas' => 'Wi-Fi',
            'harga_per_malam' => 500000,
            'stok_kamar' => 4,
        ]);
        TiketPesawat::query()->create([
            'maskapai' => 'Jalan Air Uji',
            'kode_penerbangan' => 'JA10',
            'bandara_asal' => 'CGK',
            'bandara_tujuan' => 'Banda Aceh',
            'waktu_berangkat' => '2026-12-10 08:30:00',
            'harga' => 1200000,
            'stok_kursi' => 5,
        ]);
        DB::table('atraksi_wisata')->insert([
            'nama_atraksi' => 'Atraksi Aceh Uji',
            'lokasi' => 'Aceh',
            'deskripsi' => 'Jadwal satu tanggal',
            'tanggal_operasional' => '2026-12-10',
            'harga_tiket' => 50000,
            'stok_tiket' => 20,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->getJson('/api/trips?location=Aceh')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonFragment(['category' => 'pesawat'])
            ->assertJsonFragment(['category' => 'atraksi']);

        $this->getJson('/api/trips?category=hotel&location=Aceh')
            ->assertOk()
            ->assertJsonPath('total', 0);
        $this->getJson('/api/trips?category=hotel&guests=3')
            ->assertOk()
            ->assertJsonPath('total', 0);
        $this->getJson('/api/trips?category=hotel&date=2026-12-10')
            ->assertOk()
            ->assertJsonPath('total', 0);

        $this->getJson('/api/trips?category=pesawat&date=2026-12-10&guests=3&available=1')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.available', true);
        $this->getJson('/api/trips?category=atraksi&date=2026-12-10')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.details.operating_from', '2026-12-10');
        $this->getJson('/api/trips?location=LokasiTidakAda')
            ->assertOk()
            ->assertJsonPath('total', 0)
            ->assertJsonPath('data', []);
    }

    private function administrator(): User
    {
        $admin = User::factory()->create();
        DB::table('users')->where('id', $admin->id)->update(['role' => 'admin']);

        return $admin->refresh();
    }

    private function createFlight(string $destination, string $code, int $capacity = 10, bool $available = true): TiketPesawat
    {
        return TiketPesawat::query()->create([
            'maskapai' => 'Jalan Air',
            'kode_penerbangan' => $code,
            'bandara_asal' => 'Soekarno-Hatta',
            'bandara_tujuan' => $destination,
            'waktu_berangkat' => '2026-12-10 08:30:00',
            'harga' => 500000,
            'stok_kursi' => $capacity,
            'tersedia' => $available,
        ]);
    }
}
