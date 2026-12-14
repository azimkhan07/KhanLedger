<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('country_language')) {
            return;
        }

        $arabic = ['SA','AE','EG','QA','KW','BH','OM','JO','LB','IQ','SY','YE','LY','TN','DZ','MA','SD','PS','MR','KM','DJ','SO'];
        $languageId = DB::table('languages')->where('code', 'ar')->value('id');

        if ($languageId) {
            DB::table('country_language')
                ->where('language_id', $languageId)
                ->whereNotIn('country_id', function ($query) use ($arabic) {
                    $query->select('id')->from('countries')->whereIn('code', $arabic);
                })
                ->delete();
        }
    }

    public function down(): void
    {
        //
    }
};
