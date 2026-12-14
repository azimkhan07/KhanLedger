<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Translation\FileLoader;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseTranslationLoader extends FileLoader
{
    public function load($locale, $group, $namespace = null)
    {
        $lines = parent::load($locale, $group, $namespace);

        if (! in_array($namespace, [null, '*'], true) || ! is_array($lines)) {
            return $lines;
        }

        try {
            if (! Schema::hasTable('languages') || ! Schema::hasTable('language_translations')) {
                return $lines;
            }

            $rows = DB::table('language_translations')
                ->join('languages', 'languages.id', '=', 'language_translations.language_id')
                ->where('languages.code', $locale)
                ->where('languages.active', true)
                ->where('language_translations.group', $group)
                ->pluck('language_translations.value', 'language_translations.key');

            foreach ($rows as $key => $value) {
                if ($value !== null && $value !== '') {
                    $lines[$key] = $value;
                }
            }
        } catch (QueryException) {
            return $lines;
        }

        return $lines;
    }
}
