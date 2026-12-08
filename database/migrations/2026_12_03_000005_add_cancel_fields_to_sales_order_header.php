<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sales_order_header')) {
            return;
        }

        Schema::table('sales_order_header', function (Blueprint $table) {
            $table->timestamp('canceled_at')->nullable();
            $table->string('cancel_reason', 500)->nullable();
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('sales_order_header')) {
            return;
        }

        Schema::table('sales_order_header', function (Blueprint $table) {
            $table->dropColumn(['canceled_at', 'cancel_reason']);
        });
    }
};
