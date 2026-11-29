<?php

use App\Models\AdminActivityLog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admin_activity_logs')) {
            Schema::create('admin_activity_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('admin_id')->nullable()->index();
                $table->string('action', 150)->index();
                $table->string('method', 10);
                $table->string('path', 255);
                $table->json('subject')->nullable();
                $table->unsignedSmallInteger('status_code')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->timestamp('created_at')->nullable()->index();
            });
        }

        if (Schema::hasTable('business_settings') && ! DB::table('business_settings')->where('type', AdminActivityLog::SETTING_KEY)->exists()) {
            DB::table('business_settings')->insert([
                'type' => AdminActivityLog::SETTING_KEY,
                'value' => json_encode(AdminActivityLog::DEFAULT_SETTINGS),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_activity_logs');
    }
};
