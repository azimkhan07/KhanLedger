<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('product') || Schema::hasColumn('product', 'serial_number')) {
            return;
        }
        Schema::table('product', function (Blueprint $table) {
            $table->string('serial_number', 100)->nullable()->after('item_code');
            $table->index('serial_number');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('product') || !Schema::hasColumn('product', 'serial_number')) {
            return;
        }
        Schema::table('product', function (Blueprint $table) {
            $table->dropIndex(['serial_number']);
            $table->dropColumn('serial_number');
        });
    }
};
