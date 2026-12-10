<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('notification_logs')) {
            Schema::create('notification_logs', function (Blueprint $table) {
                $table->id();
                $table->string('channel', 20); // mail,sms,app
                $table->string('event', 100)->nullable();
                $table->string('recipient')->nullable();
                $table->string('subject')->nullable();
                $table->text('message')->nullable();
                $table->string('status', 30)->default('pending'); // pending,sent,skipped,failed
                $table->text('response')->nullable();
                $table->nullableMorphs('notifiable_ref');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};
