<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailPesanan extends Model
{
    protected $table = 'detail_pesanan';

    protected $fillable = [
        'pesanan_id',
        'layanan_type',
        'layanan_id',
        'harga_satuan',
        'kuantitas'
    ];

    protected $casts = [
        'harga_satuan' => 'decimal:2',
    ];

    // Detail dimiliki oleh satu pesanan
    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }

    // Relasi polymorphic ke berbagai layanan
    public function layanan()
    {
        return $this->morphTo();
    }
}
