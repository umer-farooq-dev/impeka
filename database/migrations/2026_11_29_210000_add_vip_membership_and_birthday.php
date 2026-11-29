<?php

use App\Services\New\VipMembershipService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'date_of_birth')) {
                    $table->date('date_of_birth')->nullable();
                }

                if (! Schema::hasColumn('users', 'birthday_offer_year')) {
                    $table->unsignedSmallInteger('birthday_offer_year')->nullable();
                }
            });
        }

        foreach ([
            VipMembershipService::SETTING_KEY => VipMembershipService::DEFAULT_SETTINGS,
            VipMembershipService::BIRTHDAY_SETTING_KEY => VipMembershipService::DEFAULT_BIRTHDAY_SETTINGS,
        ] as $type => $value) {
            if (Schema::hasTable('business_settings') && ! DB::table('business_settings')->where('type', $type)->exists()) {
                DB::table('business_settings')->insert(['type' => $type, 'value' => json_encode($value), 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        $existing = array_values(array_filter(['date_of_birth', 'birthday_offer_year'], fn (string $column): bool => Schema::hasColumn('users', $column)));

        if ($existing !== []) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn($existing));
        }
    }
};
