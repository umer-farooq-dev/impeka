<?php

use App\Services\New\ProductSerialService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('product_serials')) {
            return;
        }

        Schema::table('product_serials', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id')->nullable()->change();
        });

        Schema::table('product_serials', function (Blueprint $table) {
            if (! Schema::hasColumn('product_serials', 'order_detail_id')) {
                $table->unsignedBigInteger('order_detail_id')->nullable()->index()->after('order_id');
            }
            if (! Schema::hasColumn('product_serials', 'customer_id')) {
                $table->unsignedBigInteger('customer_id')->nullable()->index()->after('order_detail_id');
            }
            if (! Schema::hasColumn('product_serials', 'sold_at')) {
                $table->timestamp('sold_at')->nullable()->after('customer_id');
            }
        });

        $row = DB::table('business_settings')->where('type', ProductSerialService::SETTING_KEY)->first();
        if ($row !== null) {
            $stored = json_decode((string) $row->value, true) ?: [];
            DB::table('business_settings')->where('id', $row->id)->update([
                'value' => json_encode(array_merge(ProductSerialService::DEFAULT_SETTINGS, $stored)),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('product_serials')) {
            return;
        }

        Schema::table('product_serials', function (Blueprint $table) {
            foreach (['order_detail_id', 'customer_id', 'sold_at'] as $column) {
                if (Schema::hasColumn('product_serials', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
