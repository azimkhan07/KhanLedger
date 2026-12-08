<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->integer('product_id')->index();
            $table->string('type', 50);
            $table->integer('quantity_before')->default(0);
            $table->integer('quantity_change')->default(0);
            $table->integer('quantity_after')->default(0);
            $table->integer('defective_before')->default(0);
            $table->integer('defective_change')->default(0);
            $table->integer('defective_after')->default(0);
            $table->string('reference_type', 100)->nullable();
            $table->string('reference_id', 100)->nullable();
            $table->text('remark')->nullable();
            $table->string('status', 50)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('org_id', 50)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
    }
};
