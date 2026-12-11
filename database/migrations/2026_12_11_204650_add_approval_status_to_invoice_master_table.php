<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('invoice_master')) return;
        Schema::table('invoice_master', function (Blueprint $table) {
            if (!Schema::hasColumn('invoice_master', 'approval_status')) {
                $table->string('approval_status', 30)->default('pending')->after('status');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('invoice_master')) return;
        Schema::table('invoice_master', function (Blueprint $table) {
            if (Schema::hasColumn('invoice_master', 'approval_status')) {
                $table->dropColumn('approval_status');
            }
        });
    }
};
