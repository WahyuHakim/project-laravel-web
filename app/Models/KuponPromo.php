<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KuponPromo extends Model
{
    protected $table = 'kupon_promo';

    protected $fillable = [
        'kode_kupon',
        'nilai_diskon',
        'tipe_diskon',
        'kuota'
    ];

    protected $casts = [
        'nilai_diskon' => 'decimal:2',
    ];

    // Satu kupon dapat digunakan banyak pesanan
    public function pesanan()
    {
        return $this->hasMany(Pesanan::class, 'kupon_id');
    }
}
