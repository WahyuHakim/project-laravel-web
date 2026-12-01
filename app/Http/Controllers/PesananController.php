<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Models\TiketPesawat;
use App\Models\TiketBus;
use App\Models\TiketKereta;
use App\Models\KamarHotel;
use App\Models\AtraksiWisata;
use App\Models\LayananAntarBandara;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PesananController extends Controller
{
    // Menampilkan seluruh pesanan milik pengguna
    public function index(Request $request)
    {
        $pesanan = $request->user()
            ->pesanan()
            ->with(['detailPesanan.layanan', 'pembayaran'])
            ->latest()
            ->get();

        return response()->json($pesanan);
    }

    // Menyimpan pesanan baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'layanan_type' => [
                'required',
                Rule::in([
                    'pesawat',
                    'bus',
                    'kereta',
                    'hotel',
                    'wisata',
                    'antar_bandara'
                ])
            ],
            'layanan_id' => 'required|integer|min:1',
            'kuantitas' => 'required|integer|min:1',
        ]);

        // Daftar layanan yang dapat dipesan
        $layananMap = [
            'pesawat' => [
                'model' => TiketPesawat::class,
                'harga' => 'harga',
                'stok' => 'stok_kursi'
            ],
            'bus' => [
                'model' => TiketBus::class,
                'harga' => 'harga',
                'stok' => 'stok_kursi'
            ],
            'kereta' => [
                'model' => TiketKereta::class,
                'harga' => 'harga',
                'stok' => 'stok_kursi'
            ],
            'hotel' => [
                'model' => KamarHotel::class,
                'harga' => 'harga_per_malam',
                'stok' => 'stok_kamar'
            ],
            'wisata' => [
                'model' => AtraksiWisata::class,
                'harga' => 'harga_tiket',
                'stok' => 'stok_tiket'
            ],
            'antar_bandara' => [
                'model' => LayananAntarBandara::class,
                'harga' => 'harga',
                'stok' => 'kapasitas'
            ],
        ];

        // Proses transaksi database
        $pesanan = DB::transaction(function () use ($request, $validated, $layananMap) {
            $config = $layananMap[$validated['layanan_type']];

            $model = $config['model'];
            $kolomHarga = $config['harga'];
            $kolomStok = $config['stok'];

            // Mengunci data layanan selama proses pemesanan
            $layanan = $model::query()
                ->lockForUpdate()
                ->findOrFail($validated['layanan_id']);

            $kuantitas = $validated['kuantitas'];

            // Memeriksa ketersediaan stok
            if ($layanan->{$kolomStok} < $kuantitas) {
                abort(422, 'Stok layanan tidak mencukupi.');
            }

            // Menghitung total harga
            $hargaSatuan = $layanan->{$kolomHarga};
            $totalHarga = $hargaSatuan * $kuantitas;

            // Membuat pesanan
            $pesanan = $request->user()->pesanan()->create([
                'total_harga' => $totalHarga,
                'status_pesanan' => 'pending',
                'tanggal_pesan' => now(),
            ]);

            // Membuat detail pesanan
            $detail = $pesanan->detailPesanan()->create([
                'harga_satuan' => $hargaSatuan,
                'kuantitas' => $kuantitas,
            ]);

            // Menghubungkan detail dengan layanan
            $detail->layanan()->associate($layanan);
            $detail->save();

            // Mengurangi stok layanan
            $layanan->decrement($kolomStok, $kuantitas);

            return $pesanan;
        });

        return response()->json([
            'message' => 'Pesanan berhasil dibuat.',
            'data' => $pesanan->load('detailPesanan.layanan')
        ], 201);
    }

    // Menampilkan detail pesanan
    public function show($id)
    {
        $pesanan = Pesanan::with([
            'detailPesanan.layanan',
            'pembayaran',
            'kupon'
        ])->findOrFail($id);

        abort_unless(
            $pesanan->user_id === auth()->id(),
            403,
            'Kamu tidak memiliki akses ke pesanan ini.'
        );

        return response()->json($pesanan);
    }
}
