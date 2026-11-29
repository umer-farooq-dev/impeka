<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductSerialScan extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'product_serial_scans';

    protected $fillable = [
        'product_serial_id',
        'serial_number',
        'result',
        'source',
        'ip_hash',
        'user_agent',
    ];

    protected $casts = [
        'product_serial_id' => 'integer',
        'created_at' => 'datetime',
    ];

    public function serial(): BelongsTo
    {
        return $this->belongsTo(ProductSerial::class, 'product_serial_id');
    }
}
