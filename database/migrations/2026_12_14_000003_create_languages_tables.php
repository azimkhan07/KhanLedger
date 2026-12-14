<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('languages', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name');
            $table->string('native_name')->nullable();
            $table->string('direction', 3)->default('ltr');
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('country_language', function (Blueprint $table) {
            $table->foreignId('country_id')->constrained()->cascadeOnDelete();
            $table->foreignId('language_id')->constrained()->cascadeOnDelete();
            $table->primary(['country_id', 'language_id']);
        });

        Schema::create('language_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('language_id')->constrained()->cascadeOnDelete();
            $table->string('group', 50)->default('ui');
            $table->string('key');
            $table->text('value')->nullable();
            $table->timestamps();
            $table->unique(['language_id', 'group', 'key']);
        });

        $now = now();
        $languages = [
            ['code' => 'en', 'name' => 'English',   'native_name' => 'English',   'direction' => 'ltr', 'active' => true, 'sort_order' => 0],
            ['code' => 'ar', 'name' => 'Arabic',    'native_name' => 'العربية',  'direction' => 'rtl', 'active' => true, 'sort_order' => 1],
            ['code' => 'fr', 'name' => 'French',    'native_name' => 'Français', 'direction' => 'ltr', 'active' => true, 'sort_order' => 2],
            ['code' => 'es', 'name' => 'Spanish',   'native_name' => 'Español',  'direction' => 'ltr', 'active' => true, 'sort_order' => 3],
            ['code' => 'de', 'name' => 'German',    'native_name' => 'Deutsch',  'direction' => 'ltr', 'active' => true, 'sort_order' => 4],
        ];

        foreach ($languages as $lang) {
            DB::table('languages')->insert(array_merge($lang, ['created_at' => $now, 'updated_at' => $now]));
        }

        $langIds = DB::table('languages')->pluck('id', 'code');

        // Seed translations from lang files.
        foreach (['en', 'ar', 'fr', 'es', 'de'] as $code) {
            $file = lang_path($code.'/ui.php');
            if (! is_file($file) || ! isset($langIds[$code])) {
                continue;
            }
            $pairs = include $file;
            if (! is_array($pairs)) {
                continue;
            }
            foreach ($pairs as $key => $value) {
                DB::table('language_translations')->insert([
                    'language_id' => $langIds[$code],
                    'group' => 'ui',
                    'key' => (string) $key,
                    'value' => is_scalar($value) ? (string) $value : json_encode($value),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Map languages to existing countries (Arabic countries => ar+en, others => all active ltr+en).
        if (Schema::hasTable('countries')) {
            $countries = DB::table('countries')->get();
            $arabic = ['SA','AE','EG','QA','KW','BH','OM','JO','LB','IQ','SY','YE','LY','TN','DZ','MA','SD','PS','MR','KM','DJ','SO'];
            foreach ($countries as $country) {
                $codes = in_array(strtoupper($country->code), $arabic, true)
                    ? ['en', 'ar']
                    : ['en', 'fr', 'es', 'de'];
                foreach ($codes as $code) {
                    if (isset($langIds[$code])) {
                        DB::table('country_language')->insertOrIgnore([
                            'country_id' => $country->id,
                            'language_id' => $langIds[$code],
                        ]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('language_translations');
        Schema::dropIfExists('country_language');
        Schema::dropIfExists('languages');
    }
};
