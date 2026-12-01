<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';

    protected $fillable = [
        'pesanan_id',
        'metode_bayar',
        'status_bayar',
        'webhook_response'
    ];

    protected $casts = [
        'webhook_response' => 'array',
    ];

    // Pembayaran dimiliki oleh satu pesanan
    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }
}
