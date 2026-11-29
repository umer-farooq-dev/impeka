<?php

use App\Services\New\CompleteTheLookService;
use App\Services\New\SizeRecommendationService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('categories') && ! Schema::hasColumn('categories', 'size_chart')) {
            Schema::table('categories', fn (Blueprint $table) => $table->json('size_chart')->nullable());
        }

        foreach ([SizeRecommendationService::SETTING_KEY, CompleteTheLookService::SETTING_KEY] as $type) {
            if (Schema::hasTable('business_settings') && ! DB::table('business_settings')->where('type', $type)->exists()) {
                DB::table('business_settings')->insert(['type' => $type, 'value' => 1, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('categories') && Schema::hasColumn('categories', 'size_chart')) {
            Schema::table('categories', fn (Blueprint $table) => $table->dropColumn('size_chart'));
        }
    }
};
