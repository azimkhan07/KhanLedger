<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('countries')) {
            return;
        }

        if (! Schema::hasColumn('countries', 'financial_year_start')) {
            Schema::table('countries', function (Blueprint $table) {
                $table->string('financial_year_start', 5)->default('01-01')->after('currency');
            });
        }

        $starts = config('countries', []);

        foreach ($starts as $code => $cfg) {
            if (! empty($cfg['financial_year_start'])) {
                DB::table('countries')->where('code', strtoupper((string) $code))
                    ->update(['financial_year_start' => $cfg['financial_year_start']]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('countries') && Schema::hasColumn('countries', 'financial_year_start')) {
            Schema::table('countries', function (Blueprint $table) {
                $table->dropColumn('financial_year_start');
            });
        }
    }
};
