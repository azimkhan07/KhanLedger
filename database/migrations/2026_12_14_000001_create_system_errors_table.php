<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('system_errors')) {
            return;
        }

        Schema::create('system_errors', function (Blueprint $table) {
            $table->id();
            $table->string('fingerprint', 64)->index();
            $table->string('class')->nullable();
            $table->text('message')->nullable();
            $table->string('file')->nullable();
            $table->unsignedInteger('line')->nullable();
            $table->string('method', 12)->nullable();
            $table->text('url')->nullable();
            $table->foreignId('user_id')->nullable()->index();
            $table->unsignedInteger('occurrences')->default(1);
            $table->longText('trace')->nullable();
            $table->string('status', 20)->default('open')->index(); // open, fixed
            $table->unsignedBigInteger('resolved_by')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_errors');
    }
};
