<?php

namespace App\Http\Controllers;

use App\Models\TiketKereta;
use Illuminate\Http\Request;

class TiketKeretaController extends Controller
{
    // Menampilkan daftar tiket kereta
    public function index(Request $request)
    {
        $tiket = TiketKereta::query()
            ->when($request->filled('asal'), function ($query) use ($request) {
                $query->where('stasiun_asal', 'like', '%' . $request->asal . '%');
            })
            ->when($request->filled('tujuan'), function ($query) use ($request) {
                $query->where('stasiun_tujuan', 'like', '%' . $request->tujuan . '%');
            })
            ->when($request->filled('tanggal'), function ($query) use ($request) {
                $query->whereDate('waktu_berangkat', $request->tanggal);
            })
            ->orderBy('waktu_berangkat')
            ->paginate(10);

        return response()->json($tiket);
    }

    // Menampilkan detail tiket kereta
    public function show($id)
    {
        $tiket = TiketKereta::findOrFail($id);

        return response()->json($tiket);
    }
}
