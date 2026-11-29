<?php

use App\Services\New\ExchangeRequestService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('exchange_requests')) {
            Schema::create('exchange_requests', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('order_id')->index();
                $table->unsignedBigInteger('order_details_id')->index();
                $table->unsignedBigInteger('customer_id')->index();
                $table->unsignedBigInteger('product_id')->nullable();
                $table->unsignedBigInteger('seller_id')->nullable();
                $table->string('seller_is', 20)->default('admin');
                $table->text('reason');
                $table->string('preferred_option', 255)->nullable();
                $table->string('status', 20)->default('pending')->index();
                $table->text('note')->nullable();
                $table->string('changed_by', 20)->nullable();
                $table->timestamps();
                $table->index(['seller_is', 'seller_id']);
            });
        }

        if (Schema::hasTable('business_settings') && ! DB::table('business_settings')->where('type', ExchangeRequestService::SETTING_KEY)->exists()) {
            DB::table('business_settings')->insert([
                'type' => ExchangeRequestService::SETTING_KEY,
                'value' => json_encode(ExchangeRequestService::DEFAULT_SETTINGS),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_requests');
    }
};
