<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AtraksiWisata extends Model
{
    protected $table = 'atraksi_wisata';

    protected $fillable = [
        'nama_atraksi',
        'lokasi',
        'deskripsi',
        'tanggal_mulai',
        'tanggal_selesai',
        'harga_tiket',
        'stok_tiket',
        'tersedia',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'harga_tiket' => 'decimal:2',
            'tersedia' => 'boolean',
        ];
    }
}
