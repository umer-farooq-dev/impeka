<?php

use App\Services\New\BusinessSettingService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLE = 'products';

    public function up(): void
    {
        if (Schema::hasTable(self::TABLE)) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $after = 'details';

                foreach (BusinessSettingService::PRODUCT_EXTRA_DETAIL_FIELDS as $column) {
                    if (! Schema::hasColumn(self::TABLE, $column)) {
                        $table->text($column)->nullable()->after($after);
                    }

                    $after = $column;
                }
            });
        }

        if (Schema::hasTable('business_settings') && ! DB::table('business_settings')->where('type', BusinessSettingService::PRODUCT_EXTRA_DETAILS_SETUP)->exists()) {
            DB::table('business_settings')->insert([
                'type' => BusinessSettingService::PRODUCT_EXTRA_DETAILS_SETUP,
                'value' => json_encode(array_fill_keys(BusinessSettingService::PRODUCT_EXTRA_DETAIL_FIELDS, 1)),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable(self::TABLE)) {
            return;
        }

        $existing = array_values(array_filter(
            BusinessSettingService::PRODUCT_EXTRA_DETAIL_FIELDS,
            fn (string $column): bool => Schema::hasColumn(self::TABLE, $column),
        ));

        if ($existing !== []) {
            Schema::table(self::TABLE, fn (Blueprint $table) => $table->dropColumn($existing));
        }
    }
};
