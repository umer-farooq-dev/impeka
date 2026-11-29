<?php

use App\Services\New\CartReminderService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cart_reminders')) {
            Schema::create('cart_reminders', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('customer_id')->unique();
                $table->timestamp('sent_at');
            });
        }

        if (Schema::hasTable('business_settings') && ! DB::table('business_settings')->where('type', CartReminderService::SETTING_KEY)->exists()) {
            DB::table('business_settings')->insert([
                'type' => CartReminderService::SETTING_KEY,
                'value' => json_encode(CartReminderService::DEFAULT_SETTINGS),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_reminders');
    }
};
