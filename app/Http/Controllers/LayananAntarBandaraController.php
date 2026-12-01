<?php

namespace App\Http\Controllers;

use App\Models\LayananAntarBandara;
use Illuminate\Http\Request;

class LayananAntarBandaraController extends Controller
{
    // Menampilkan daftar layanan antar bandara
    public function index(Request $request)
    {
        $layanan = LayananAntarBandara::query()
            ->when($request->filled('bandara'), function ($query) use ($request) {
                $query->where('bandara', 'like', '%' . $request->bandara . '%');
            })
            ->when($request->filled('jemput'), function ($query) use ($request) {
                $query->where('lokasi_jemput', 'like', '%' . $request->jemput . '%');
            })
            ->when($request->filled('tujuan'), function ($query) use ($request) {
                $query->where('lokasi_tujuan', 'like', '%' . $request->tujuan . '%');
            })
            ->where('kapasitas', '>', 0)
            ->orderBy('harga')
            ->paginate(10);

        return response()->json($layanan);
    }

    // Menampilkan detail layanan antar bandara
    public function show($id)
    {
        $layanan = LayananAntarBandara::findOrFail($id);

        return response()->json($layanan);
    }
}
