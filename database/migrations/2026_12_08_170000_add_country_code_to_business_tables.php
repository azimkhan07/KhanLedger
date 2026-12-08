<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cust_master') && !Schema::hasColumn('cust_master', 'country_code')) {
            Schema::table('cust_master', function (Blueprint $table) {
                $table->string('country_code', 10)->default('')->after('org_id');
            });
        }
        if (Schema::hasTable('invoice_master') && !Schema::hasColumn('invoice_master', 'country_code')) {
            Schema::table('invoice_master', function (Blueprint $table) {
                $table->string('country_code', 10)->default('')->after('org_id');
            });
        }
        if (Schema::hasTable('payment_master') && !Schema::hasColumn('payment_master', 'country_code')) {
            Schema::table('payment_master', function (Blueprint $table) {
                $table->string('country_code', 10)->default('')->after('org_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('cust_master') && Schema::hasColumn('cust_master', 'country_code')) {
            Schema::table('cust_master', function (Blueprint $table) { $table->dropColumn('country_code'); });
        }
        if (Schema::hasTable('invoice_master') && Schema::hasColumn('invoice_master', 'country_code')) {
            Schema::table('invoice_master', function (Blueprint $table) { $table->dropColumn('country_code'); });
        }
        if (Schema::hasTable('payment_master') && Schema::hasColumn('payment_master', 'country_code')) {
            Schema::table('payment_master', function (Blueprint $table) { $table->dropColumn('country_code'); });
        }
    }
};
