<?php

use App\Services\New\BusinessSettingService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLE = 'categories';

    public function up(): void
    {
        if (Schema::hasTable(self::TABLE)) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                if (! Schema::hasColumn(self::TABLE, 'size_guide_image')) {
                    $table->string('size_guide_image')->nullable()->after('icon_storage_type');
                }

                if (! Schema::hasColumn(self::TABLE, 'size_guide_image_storage_type')) {
                    $table->string('size_guide_image_storage_type', 10)->nullable()->after('size_guide_image');
                }
            });
        }

        if (Schema::hasTable('business_settings') && ! DB::table('business_settings')->where('type', BusinessSettingService::PRODUCT_SIZE_GUIDE_STATUS)->exists()) {
            DB::table('business_settings')->insert([
                'type' => BusinessSettingService::PRODUCT_SIZE_GUIDE_STATUS,
                'value' => 1,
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
            ['size_guide_image', 'size_guide_image_storage_type'],
            fn (string $column): bool => Schema::hasColumn(self::TABLE, $column),
        ));

        if ($existing !== []) {
            Schema::table(self::TABLE, fn (Blueprint $table) => $table->dropColumn($existing));
        }
    }
};
