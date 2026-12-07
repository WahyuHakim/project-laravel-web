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
        'stok_kursi',
        'tersedia',
    ];

    protected function casts(): array
    {
        return [
            'waktu_berangkat' => 'datetime',
            'harga' => 'decimal:2',
            'tersedia' => 'boolean',
        ];
    }
}
