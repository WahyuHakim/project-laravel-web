<?php

namespace App\Http\Controllers;

use App\Models\TiketBus;
use Illuminate\Http\Request;

class TiketBusController extends Controller
{
    // Menampilkan daftar tiket bus
    public function index(Request $request)
    {
        $tiket = TiketBus::query()
            ->when($request->filled('asal'), function ($query) use ($request) {
                $query->where('terminal_asal', 'like', '%' . $request->asal . '%');
            })
            ->when($request->filled('tujuan'), function ($query) use ($request) {
                $query->where('terminal_tujuan', 'like', '%' . $request->tujuan . '%');
            })
            ->when($request->filled('tanggal'), function ($query) use ($request) {
                $query->whereDate('waktu_berangkat', $request->tanggal);
            })
            ->orderBy('waktu_berangkat')
            ->paginate(10);

        return response()->json($tiket);
    }

    // Menampilkan detail tiket bus
    public function show($id)
    {
        $tiket = TiketBus::findOrFail($id);

        return response()->json($tiket);
    }
}
