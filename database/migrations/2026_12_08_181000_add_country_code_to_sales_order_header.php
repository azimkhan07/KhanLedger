<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sales_order_header') && !Schema::hasColumn('sales_order_header', 'country_code')) {
            Schema::table('sales_order_header', function (Blueprint $table) {
                $table->string('country_code', 10)->nullable()->after('org_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sales_order_header') && Schema::hasColumn('sales_order_header', 'country_code')) {
            Schema::table('sales_order_header', function (Blueprint $table) {
                $table->dropColumn('country_code');
            });
        }
    }
};
