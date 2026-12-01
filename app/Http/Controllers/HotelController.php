<?php

namespace App\Http\Controllers;

use App\Models\KamarHotel;
use Illuminate\Http\Request;

class HotelController extends Controller
{
    // Menampilkan daftar kamar hotel
    public function index(Request $request)
    {
        $hotel = KamarHotel::query()
            ->when($request->filled('nama'), function ($query) use ($request) {
                $query->where('nama_hotel', 'like', '%' . $request->nama . '%');
            })
            ->when($request->filled('tipe'), function ($query) use ($request) {
                $query->where('tipe_kamar', 'like', '%' . $request->tipe . '%');
            })
            ->where('stok_kamar', '>', 0)
            ->orderBy('harga_per_malam')
            ->paginate(10);

        return response()->json($hotel);
    }

    // Menampilkan detail kamar hotel
    public function show($id)
    {
        $hotel = KamarHotel::findOrFail($id);

        return response()->json($hotel);
    }
}
