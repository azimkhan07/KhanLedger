<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shops', function (Blueprint $table) {
            if (! Schema::hasColumn('shops', 'meta_keywords')) {
                $table->string('meta_keywords')->nullable();
            }
            if (! Schema::hasColumn('shops', 'theme_color')) {
                $table->string('theme_color', 20)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('shops', function (Blueprint $table) {
            $table->dropColumn(['meta_keywords', 'theme_color']);
        });
    }
};
