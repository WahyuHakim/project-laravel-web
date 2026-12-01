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
        'harga_tiket',
        'stok_tiket',
        'tanggal_operasional'
    ];

    protected $casts = [
        'harga_tiket' => 'decimal:2',
        'tanggal_operasional' => 'date',
    ];

    public function detailPesanan()
    {
        return $this->morphMany(DetailPesanan::class, 'layanan');
    }
}
