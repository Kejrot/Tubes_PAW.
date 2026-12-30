<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DetailPenerimaan extends Model
{
    protected $table = 'detail_penerimaan';

    protected $guarded = [];

    public function penerimaan(): BelongsTo
    {
        return $this->belongsTo(Penerimaan::class, 'penerimaan_id');
    }

    public function bahanBaku(): BelongsTo
    {
        return $this->belongsTo(BahanBaku::class, 'bahan_baku_id');
    }

    public function kematianAyam(): HasMany
    {
        return $this->hasMany(KematianAyam::class, 'detail_penerimaan_id');
    }
}
