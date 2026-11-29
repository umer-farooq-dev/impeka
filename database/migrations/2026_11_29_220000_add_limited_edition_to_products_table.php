<?php

use App\Services\New\LimitedEditionService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                if (! Schema::hasColumn('products', 'is_limited_edition')) {
                    $table->boolean('is_limited_edition')->default(false);
                }

                if (! Schema::hasColumn('products', 'launch_at')) {
                    $table->dateTime('launch_at')->nullable();
                }

                if (! Schema::hasColumn('products', 'purchase_limit')) {
                    $table->unsignedInteger('purchase_limit')->nullable();
                }

                if (! Schema::hasColumn('products', 'early_access_tier')) {
                    $table->string('early_access_tier', 50)->nullable();
                }
            });
        }

        if (Schema::hasTable('business_settings') && ! DB::table('business_settings')->where('type', LimitedEditionService::SETTING_KEY)->exists()) {
            DB::table('business_settings')->insert(['type' => LimitedEditionService::SETTING_KEY, 'value' => 1, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('products')) {
            return;
        }

        $existing = array_values(array_filter(['is_limited_edition', 'launch_at', 'purchase_limit', 'early_access_tier'], fn (string $column): bool => Schema::hasColumn('products', $column)));

        if ($existing !== []) {
            Schema::table('products', fn (Blueprint $table) => $table->dropColumn($existing));
        }
    }
};
