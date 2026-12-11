<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('account_notes')) return;
        Schema::create('account_notes', function (Blueprint $table) {
            $table->id();
            $table->string('note_type', 20); // credit|debit
            $table->string('party_type', 20)->default('customer'); // customer|supplier
            $table->string('party_number', 100)->nullable();
            $table->string('party_name', 255)->nullable();
            $table->string('invoice_number', 100)->nullable();
            $table->string('reference_number', 100)->nullable();
            $table->date('note_date')->nullable();
            $table->decimal('amount', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->string('reason', 255)->nullable();
            $table->text('note')->nullable();
            $table->string('status', 30)->default('posted');
            $table->string('org_id', 100)->nullable();
            $table->string('country_code', 10)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_notes');
    }
};
