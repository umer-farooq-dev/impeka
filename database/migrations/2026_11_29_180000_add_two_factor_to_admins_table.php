<?php

use App\Services\New\Auth\AdminTwoFactorService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('admins')) {
            Schema::table('admins', function (Blueprint $table) {
                if (! Schema::hasColumn('admins', 'two_factor_secret')) {
                    $table->text('two_factor_secret')->nullable();
                }

                if (! Schema::hasColumn('admins', 'two_factor_enabled_at')) {
                    $table->timestamp('two_factor_enabled_at')->nullable();
                }
            });
        }

        if (Schema::hasTable('business_settings') && ! DB::table('business_settings')->where('type', AdminTwoFactorService::SETTING_KEY)->exists()) {
            DB::table('business_settings')->insert([
                'type' => AdminTwoFactorService::SETTING_KEY,
                'value' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('admins')) {
            return;
        }

        $existing = array_values(array_filter(['two_factor_secret', 'two_factor_enabled_at'], fn (string $column): bool => Schema::hasColumn('admins', $column)));

        if ($existing !== []) {
            Schema::table('admins', fn (Blueprint $table) => $table->dropColumn($existing));
        }
    }
};
