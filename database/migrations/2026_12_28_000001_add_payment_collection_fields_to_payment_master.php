<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payment_master')) {
            return;
        }

        Schema::table('payment_master', function (Blueprint $table) {
            if (! Schema::hasColumn('payment_master', 'payment_status')) {
                $table->string('payment_status', 30)->default('Completed');
            }
            if (! Schema::hasColumn('payment_master', 'gateway_status')) {
                $table->string('gateway_status', 30)->nullable();
            }
            if (! Schema::hasColumn('payment_master', 'utr_number')) {
                $table->string('utr_number', 100)->nullable();
            }
            if (! Schema::hasColumn('payment_master', 'transaction_id')) {
                $table->string('transaction_id', 100)->nullable();
            }
            if (! Schema::hasColumn('payment_master', 'reference_no')) {
                $table->string('reference_no', 100)->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('payment_master')) {
            return;
        }

        Schema::table('payment_master', function (Blueprint $table) {
            foreach (['reference_no', 'transaction_id', 'utr_number', 'gateway_status', 'payment_status'] as $column) {
                if (Schema::hasColumn('payment_master', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
