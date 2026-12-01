<?php

namespace App\Http\Controllers;

use App\Models\TiketPesawat;
use Illuminate\Http\Request;

class TiketPesawatController extends Controller
{
    // Menampilkan daftar tiket pesawat
    public function index(Request $request)
    {
        $tiket = TiketPesawat::query()
            ->when($request->filled('asal'), function ($query) use ($request) {
                $query->where('bandara_asal', 'like', '%' . $request->asal . '%');
            })
            ->when($request->filled('tujuan'), function ($query) use ($request) {
                $query->where('bandara_tujuan', 'like', '%' . $request->tujuan . '%');
            })
            ->when($request->filled('tanggal'), function ($query) use ($request) {
                $query->whereDate('waktu_berangkat', $request->tanggal);
            })
            ->orderBy('waktu_berangkat')
            ->paginate(10);

        return response()->json($tiket);
    }

    // Menampilkan detail tiket pesawat
    public function show($id)
    {
        $tiket = TiketPesawat::findOrFail($id);

        return response()->json($tiket);
    }
}
