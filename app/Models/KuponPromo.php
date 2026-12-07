<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KuponPromo extends Model
{
    protected $table = 'kupon_promo';

    protected $fillable = [
        'kode_promo',
        'diskon_persen',
        'maksimal_diskon',
        'berlaku_hingga',
    ];

    protected function casts(): array
    {
        return [
            'diskon_persen' => 'integer',
            'maksimal_diskon' => 'decimal:2',
            'berlaku_hingga' => 'date',
        ];
    }
}
