<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pesanan extends Model
{
    protected $table = 'pesanan';

    protected $fillable = [
        'user_id',
        'total_harga',
        'kupon_id',
        'status_pesanan',
        'tanggal_pesan'
    ];

    protected $casts = [
        'tanggal_pesan' => 'datetime',
        'total_harga' => 'decimal:2',
    ];

    // Pesanan dimiliki oleh satu user
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Pesanan menggunakan satu kupon
    public function kupon()
    {
        return $this->belongsTo(KuponPromo::class, 'kupon_id');
    }

    // Pesanan memiliki banyak pembayaran
    public function pembayaran()
    {
        return $this->hasMany(Pembayaran::class, 'pesanan_id');
    }

    // Pesanan memiliki banyak detail
    public function detailPesanan()
    {
        return $this->hasMany(DetailPesanan::class, 'pesanan_id');
    }
}
