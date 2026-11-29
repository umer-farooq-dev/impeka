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
            Schema::create('product_serials', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('product_id')->index();
                $table->unsignedBigInteger('shop_id')->nullable()->index();
                $table->string('added_by', 20)->default('admin');
                $table->string('serial_number', 64)->unique();
                $table->string('token', 64)->unique();
                $table->text('security_code');
                $table->string('batch', 100)->nullable()->index();
                $table->string('status', 20)->default('inactive')->index();
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->unsignedInteger('verification_count')->default(0);
                $table->boolean('is_flagged')->default(false)->index();
                $table->timestamp('activated_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamp('first_verified_at')->nullable();
                $table->timestamp('last_verified_at')->nullable();
                $table->text('note')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('product_serial_scans')) {
            Schema::create('product_serial_scans', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('product_serial_id')->nullable()->index();
                $table->string('serial_number', 64)->nullable();
                $table->string('result', 30)->index();
                $table->string('source', 10)->default('web');
                $table->string('ip_hash', 64)->nullable()->index();
                $table->string('user_agent', 255)->nullable();
                $table->timestamp('created_at')->nullable()->index();
            });
        }

        if (Schema::hasTable('business_settings') && ! DB::table('business_settings')->where('type', ProductSerialService::SETTING_KEY)->exists()) {
            DB::table('business_settings')->insert([
                'type' => ProductSerialService::SETTING_KEY,
                'value' => json_encode(ProductSerialService::DEFAULT_SETTINGS),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_serial_scans');
        Schema::dropIfExists('product_serials');
    }
};
