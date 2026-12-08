<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_number', 50)->unique();
            $table->integer('sales_order_id')->nullable();
            $table->integer('customer_id')->nullable();
            $table->string('customer_name', 500)->nullable();
            $table->string('reason', 50);
            $table->string('status', 50);
            $table->text('remark')->nullable();
            $table->integer('total_quantity')->default(0);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('org_id', 50)->nullable();
            $table->timestamps();
        });

        Schema::create('return_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('return_id')->index();
            $table->integer('product_id');
            $table->string('item_code', 50)->nullable();
            $table->string('item_description', 500)->nullable();
            $table->integer('quantity');
            $table->string('reason', 50);
            $table->string('status', 50);
            $table->string('unit_price', 50)->nullable();
            $table->string('line_total', 50)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_items');
        Schema::dropIfExists('returns');
    }
};
