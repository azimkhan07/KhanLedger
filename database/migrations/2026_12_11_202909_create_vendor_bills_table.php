<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vendor_bills')) return;
        Schema::create('vendor_bills', function (Blueprint $table) {
            $table->id();
            $table->string('bill_number', 100);
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->string('supplier_number', 100)->nullable();
            $table->string('supplier_name', 255)->nullable();
            $table->date('bill_date')->nullable();
            $table->date('due_date')->nullable();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->string('status', 30)->default('posted');
            $table->string('reference_number', 100)->nullable();
            $table->text('note')->nullable();
            $table->string('org_id', 100)->nullable();
            $table->string('country_code', 10)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_bills');
    }
};
