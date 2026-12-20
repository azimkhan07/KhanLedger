<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'shop_name')) {
                $table->string('shop_name')->nullable()->after('name');
            }
            if (!Schema::hasColumn('users', 'shop_logo')) {
                $table->string('shop_logo')->nullable()->after('avatar');
            }
            if (!Schema::hasColumn('users', 'shop_favicon')) {
                $table->string('shop_favicon')->nullable()->after('shop_logo');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['shop_favicon','shop_logo','shop_name'] as $col) {
                if (Schema::hasColumn('users', $col)) $table->dropColumn($col);
            }
        });
    }
};
