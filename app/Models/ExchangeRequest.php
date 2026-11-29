<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExchangeRequest extends Model
{
    protected $table = 'exchange_requests';

    protected $fillable = [
        'order_id',
        'order_details_id',
        'customer_id',
        'product_id',
        'seller_id',
        'seller_is',
        'reason',
        'preferred_option',
        'status',
        'note',
        'changed_by',
    ];

    protected $casts = [
        'order_id' => 'integer',
        'order_details_id' => 'integer',
        'customer_id' => 'integer',
        'product_id' => 'integer',
        'seller_id' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function orderDetail(): BelongsTo
    {
        return $this->belongsTo(OrderDetail::class, 'order_details_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
