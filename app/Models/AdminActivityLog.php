<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminActivityLog extends Model
{
    use Prunable;

    public const UPDATED_AT = null;

    public const SETTING_KEY = 'admin_activity_log_setup';

    public const DEFAULT_SETTINGS = ['status' => 1, 'retention_days' => 180];

    protected $table = 'admin_activity_logs';

    protected $fillable = [
        'admin_id',
        'action',
        'method',
        'path',
        'subject',
        'status_code',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'admin_id' => 'integer',
        'subject' => 'array',
        'status_code' => 'integer',
        'created_at' => 'datetime',
    ];

    public static function settings(): array
    {
        $stored = getWebConfig(name: self::SETTING_KEY);

        return array_merge(self::DEFAULT_SETTINGS, is_array($stored) ? $stored : []);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDays(max(1, (int) self::settings()['retention_days'])));
    }
}
