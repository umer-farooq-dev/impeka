<?php

use App\Services\New\BusinessSettingService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (! Schema::hasColumn('orders', 'is_gift')) {
                    $table->boolean('is_gift')->default(false)->after('order_note');
                }

                if (! Schema::hasColumn('orders', 'gift_message')) {
                    $table->text('gift_message')->nullable()->after('is_gift');
                }
            });
        }

        if (Schema::hasTable('business_settings') && ! DB::table('business_settings')->where('type', BusinessSettingService::GIFT_PACKAGING_SETUP)->exists()) {
            DB::table('business_settings')->insert([
                'type' => BusinessSettingService::GIFT_PACKAGING_SETUP,
                'value' => json_encode(['status' => 1, 'message_status' => 1]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        $existing = array_values(array_filter(['is_gift', 'gift_message'], fn (string $column): bool => Schema::hasColumn('orders', $column)));

        if ($existing !== []) {
            Schema::table('orders', fn (Blueprint $table) => $table->dropColumn($existing));
        }
    }
};
