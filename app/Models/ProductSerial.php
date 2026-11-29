<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductSerial extends Model
{
    protected $table = 'product_serials';

    protected $fillable = [
        'product_id',
        'shop_id',
        'added_by',
        'serial_number',
        'token',
        'security_code',
        'batch',
        'status',
        'order_id',
        'verification_count',
        'is_flagged',
        'activated_at',
        'revoked_at',
        'first_verified_at',
        'last_verified_at',
        'note',
    ];

    protected $casts = [
        'product_id' => 'integer',
        'shop_id' => 'integer',
        'order_id' => 'integer',
        'security_code' => 'encrypted',
        'verification_count' => 'integer',
        'is_flagged' => 'boolean',
        'activated_at' => 'datetime',
        'revoked_at' => 'datetime',
        'first_verified_at' => 'datetime',
        'last_verified_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $hidden = ['security_code', 'token'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scans(): HasMany
    {
        return $this->hasMany(ProductSerialScan::class);
    }
}
