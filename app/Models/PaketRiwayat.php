<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaketRiwayat extends Model
{
    protected $fillable = ['paket_id', 'status', 'keterangan', 'user_id'];

    public function paket(): BelongsTo
    {
        return $this->belongsTo(Paket::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
