<?php

use App\Services\New\BusinessSettingService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('business_settings') && ! DB::table('business_settings')->where('type', BusinessSettingService::ORDER_FULFILLMENT_STAGES_STATUS)->exists()) {
            DB::table('business_settings')->insert([
                'type' => BusinessSettingService::ORDER_FULFILLMENT_STAGES_STATUS,
                'value' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void {}
};
