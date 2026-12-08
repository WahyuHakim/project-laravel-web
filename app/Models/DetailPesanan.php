<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPesanan extends Model
{
    protected $table = 'detail_pesanan';

    protected $fillable = [
        'pesanan_id',
        'layanan_id',
        'layanan_type',
        'layanan_nama',
        'harga_satuan',
        'kuantitas',
        'tanggal_check_in',
        'tanggal_check_out',
        'jumlah_tamu',
        'permintaan_khusus',
        'rincian_layanan',
    ];

    protected function casts(): array
    {
        return [
            'harga_satuan' => 'decimal:2',
            'kuantitas' => 'integer',
            'tanggal_check_in' => 'date',
            'tanggal_check_out' => 'date',
            'jumlah_tamu' => 'integer',
            'rincian_layanan' => 'array',
        ];
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }
}
