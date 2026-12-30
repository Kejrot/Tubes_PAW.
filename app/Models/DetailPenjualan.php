<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPenjualan extends Model
{
    protected $table = 'detail_penjualan';

    protected $fillable = [
        'penjualan_id',
        'produk_id',
        'jumlah_ekor',
        'jumlah_kg',
        'harga_per_kg',
        'harga_per_ekor',
        'subtotal',
    ];

    protected $casts = [
        'jumlah_ekor' => 'integer',
        'jumlah_kg' => 'decimal:2',
        'harga_per_kg' => 'decimal:2',
        'harga_per_ekor' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class, 'penjualan_id');
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }
}
