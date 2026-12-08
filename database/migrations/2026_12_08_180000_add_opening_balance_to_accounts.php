<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('accounts')) {
            Schema::table('accounts', function (Blueprint $table) {
                if (!Schema::hasColumn('accounts', 'opening_balance')) {
                    $table->decimal('opening_balance', 15, 2)->default(0)->after('type');
                }
                if (!Schema::hasColumn('accounts', 'opening_balance_type')) {
                    $table->string('opening_balance_type', 2)->default('Dr')->after('opening_balance');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('accounts')) {
            Schema::table('accounts', function (Blueprint $table) {
                $cols = [];
                if (Schema::hasColumn('accounts', 'opening_balance_type')) $cols[] = 'opening_balance_type';
                if (Schema::hasColumn('accounts', 'opening_balance')) $cols[] = 'opening_balance';
                if ($cols) $table->dropColumn($cols);
            });
        }
    }
};
