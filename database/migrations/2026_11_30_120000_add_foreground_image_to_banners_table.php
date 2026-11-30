<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('banners') && ! Schema::hasColumn('banners', 'foreground_image')) {
            Schema::table('banners', fn (Blueprint $table) => $table->string('foreground_image')->nullable()->after('photo'));
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('banners') && Schema::hasColumn('banners', 'foreground_image')) {
            Schema::table('banners', fn (Blueprint $table) => $table->dropColumn('foreground_image'));
        }
    }
};
