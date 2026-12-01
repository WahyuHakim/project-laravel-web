<?php

namespace App\Http\Controllers;

use App\Models\AtraksiWisata;
use Illuminate\Http\Request;

class AtraksiWisataController extends Controller
{
    // Menampilkan daftar atraksi wisata
    public function index(Request $request)
    {
        $wisata = AtraksiWisata::query()
            ->when($request->filled('nama'), function ($query) use ($request) {
                $query->where('nama_atraksi', 'like', '%' . $request->nama . '%');
            })
            ->when($request->filled('lokasi'), function ($query) use ($request) {
                $query->where('lokasi', 'like', '%' . $request->lokasi . '%');
            })
            ->where('stok_tiket', '>', 0)
            ->orderBy('harga_tiket')
            ->paginate(10);

        return response()->json($wisata);
    }

    // Menampilkan detail atraksi wisata
    public function show($id)
    {
        $wisata = AtraksiWisata::findOrFail($id);

        return response()->json($wisata);
    }
}
