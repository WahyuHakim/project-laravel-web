<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KamarHotel extends Model
{
    protected $table = 'kamar_hotel';

    protected $fillable = [
        'nama_hotel',
        'tipe_kamar',
        'fasilitas',
        'harga_per_malam',
        'stok_kamar',
        'lokasi',
        'tanggal_check_in',
        'tanggal_check_out',
        'kapasitas_tamu',
        'tersedia',
    ];

    protected function casts(): array
    {
        return [
            'harga_per_malam' => 'decimal:2',
            'kapasitas_tamu' => 'integer',
            'tanggal_check_in' => 'date',
            'tanggal_check_out' => 'date',
            'tersedia' => 'boolean',
        ];
    }
}
