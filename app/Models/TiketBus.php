<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TiketBus extends Model
{
    protected $table = 'tiket_bus';

    protected $fillable = [
        'nama_po',
        'terminal_asal',
        'terminal_tujuan',
        'waktu_berangkat',
        'harga',
        'stok_kursi'
    ];

    protected $casts = [
        'waktu_berangkat' => 'datetime',
        'harga' => 'decimal:2',
    ];

    public function detailPesanan()
    {
        return $this->morphMany(DetailPesanan::class, 'layanan');
    }
}
