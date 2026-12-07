<?php

namespace Tests\Feature;

use App\Models\AtraksiWisata;
use App\Models\KamarHotel;
use App\Models\LayananAntarBandara;
use App\Models\TiketBus;
use App\Models\TiketKereta;
use App\Models\TiketPesawat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServicePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_home_service_category_opens_its_own_page(): void
    {
        $services = [
            'hotel' => ['Hotel', 'Hotel DB Uji', ['Lokasi', 'Tipe kamar', 'Fasilitas']],
            'pesawat' => ['Pesawat', 'Penerbangan DB Uji', ['Dari', 'Ke', 'Berangkat']],
            'kereta-api' => ['Kereta Api', 'Kereta DB Uji', ['Dari', 'Ke', 'Berangkat']],
            'bus-travel' => ['Bus & Travel', 'PO DB Uji', ['Dari', 'Ke', 'Berangkat']],
            'antar-bandara' => ['Antar Bandara', 'Transfer DB Uji', ['Bandara', 'Titik jemput', 'Tujuan', 'Waktu jemput', 'Kapasitas kendaraan']],
            'atraksi' => ['Atraksi', 'Atraksi DB Uji', ['Lokasi', 'Tentang atraksi', 'Tanggal operasional']],
        ];

        KamarHotel::query()->create([
            'nama_hotel' => 'Hotel DB Uji', 'tipe_kamar' => 'Deluxe', 'fasilitas' => 'Wi-Fi',
            'harga_per_malam' => 500000, 'stok_kamar' => 4, 'lokasi' => 'Bandung',
        ]);
        TiketPesawat::query()->create([
            'maskapai' => 'Penerbangan DB Uji', 'kode_penerbangan' => 'DB01',
            'bandara_asal' => 'CGK', 'bandara_tujuan' => 'DPS', 'waktu_berangkat' => '2026-12-10 08:00:00',
            'harga' => 1000000, 'stok_kursi' => 4,
        ]);
        TiketKereta::query()->create([
            'nama_kereta' => 'Kereta DB Uji', 'stasiun_asal' => 'Gambir', 'stasiun_tujuan' => 'Bandung',
            'waktu_berangkat' => '2026-12-10 08:00:00', 'harga' => 100000, 'stok_kursi' => 4,
        ]);
        TiketBus::query()->create([
            'nama_po' => 'PO DB Uji', 'terminal_asal' => 'Jakarta', 'terminal_tujuan' => 'Solo',
            'waktu_berangkat' => '2026-12-10 08:00:00', 'harga' => 200000, 'stok_kursi' => 4,
        ]);
        LayananAntarBandara::query()->create([
            'nama_layanan' => 'Transfer DB Uji', 'bandara' => 'CGK', 'lokasi_jemput' => 'Terminal 3',
            'lokasi_tujuan' => 'Jakarta', 'jenis_kendaraan' => 'MPV', 'waktu_penjemputan' => '2026-12-10 08:00:00',
            'harga' => 200000, 'kapasitas' => 4,
        ]);
        AtraksiWisata::query()->create([
            'nama_atraksi' => 'Atraksi DB Uji', 'lokasi' => 'Magelang', 'deskripsi' => 'Kunjungan',
            'harga_tiket' => 50000, 'stok_tiket' => 4,
        ]);

        $home = $this->get('/');
        $home->assertOk();

        foreach ($services as $slug => [$name, $databaseItem, $fields]) {
            $home->assertSee(route('services.show', ['service' => $slug]), false);
            $page = $this->get(route('services.show', ['service' => $slug]))
                ->assertOk()
                ->assertSee($name)
                ->assertSee('database JalanYuk')
                ->assertDontSee('Data dummy')
                ->assertSee('loading="lazy"', false)
                ->assertSee('animate-enter', false)
                ->assertSee('prefers-reduced-motion', false)
                ->assertSee('Contoh relasi ERD')
                ->assertSee('JY-2026-014')
                ->assertSee('JALANYUK10');

            $this->assertSame(2, substr_count($page->getContent(), '<img src='));
            $page->assertSee($databaseItem);

            foreach ($fields as $field) {
                $page->assertSee($field);
            }
        }

        $home->assertDontSee('Rental Mobil');
        $this->get('/layanan/rental-mobil')->assertNotFound();
    }

    public function test_unknown_service_page_returns_not_found(): void
    {
        $this->get('/layanan/tidak-tersedia')->assertNotFound();
    }

    public function test_service_page_handles_an_empty_database_category(): void
    {
        $this->get('/layanan/atraksi')
            ->assertOk()
            ->assertSee('Belum ada data perjalanan untuk kategori ini.')
            ->assertSee('Belum tersedia');
    }

    public function test_available_hotel_rooms_link_to_checkout_but_sold_out_rooms_do_not(): void
    {
        $availableRoom = KamarHotel::query()->create([
            'nama_hotel' => 'Hotel Tersedia',
            'tipe_kamar' => 'Deluxe',
            'harga_per_malam' => 500000,
            'stok_kamar' => 2,
        ]);
        $soldOutRoom = KamarHotel::query()->create([
            'nama_hotel' => 'Hotel Habis',
            'tipe_kamar' => 'Standard',
            'harga_per_malam' => 300000,
            'stok_kamar' => 0,
        ]);

        $this->get(route('services.show', ['service' => 'hotel']))
            ->assertOk()
            ->assertSee(route('checkout', ['room_id' => $availableRoom->id]), false)
            ->assertDontSee(route('checkout', ['room_id' => $soldOutRoom->id]), false)
            ->assertSee('Kamar tidak tersedia');
    }
}
