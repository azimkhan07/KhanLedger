<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sales_order_header')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            Schema::table('sales_order_header', function (Blueprint $table) {
                $table->string('soc_number_new', 100)->nullable();
            });
            DB::table('sales_order_header')->update([
                'soc_number_new' => DB::raw('CAST(soc_number AS TEXT)'),
            ]);
            Schema::table('sales_order_header', function (Blueprint $table) {
                $table->dropColumn('soc_number');
            });
            Schema::table('sales_order_header', function (Blueprint $table) {
                $table->renameColumn('soc_number_new', 'soc_number');
            });
            return;
        }

        DB::statement("ALTER TABLE sales_order_header MODIFY soc_number VARCHAR(100) NOT NULL");
    }

    public function down(): void
    {
        if (! Schema::hasTable('sales_order_header')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            return;
        }

        DB::statement("UPDATE sales_order_header SET soc_number = REGEXP_REPLACE(soc_number, '[^0-9]', '') WHERE soc_number REGEXP '[^0-9]'");
        DB::statement("ALTER TABLE sales_order_header MODIFY soc_number INT NOT NULL");
    }
};
