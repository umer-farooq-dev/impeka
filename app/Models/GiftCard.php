<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GiftCard extends Model
{
    protected $table = 'gift_cards';

    protected $fillable = [
        'code',
        'amount',
        'status',
        'expires_at',
        'note',
        'created_by',
        'redeemed_by',
        'redeemed_at',
    ];

    protected $casts = [
        'amount' => 'float',
        'expires_at' => 'date',
        'redeemed_at' => 'datetime',
        'created_by' => 'integer',
        'redeemed_by' => 'integer',
    ];

    public function redeemedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'redeemed_by');
    }
}
