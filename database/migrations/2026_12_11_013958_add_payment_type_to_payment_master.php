<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('payment_master')) {
            Schema::table('payment_master', function (Blueprint $table) {
                if (!Schema::hasColumn('payment_master', 'payment_type')) {
                    $table->string('payment_type', 30)->default('receipt')->after('payment_number'); // receipt|payment
                }
                if (!Schema::hasColumn('payment_master', 'party_type')) {
                    $table->string('party_type', 30)->default('customer')->after('payment_type'); // customer|supplier
                }
                if (!Schema::hasColumn('payment_master', 'payment_method')) {
                    $table->string('payment_method', 50)->nullable()->after('payment_term');
                }
                if (!Schema::hasColumn('payment_master', 'note')) {
                    $table->string('note', 1000)->nullable()->after('total');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payment_master')) {
            Schema::table('payment_master', function (Blueprint $table) {
                foreach (['note','payment_method','party_type','payment_type'] as $col) {
                    if (Schema::hasColumn('payment_master', $col)) $table->dropColumn($col);
                }
            });
        }
    }
};
