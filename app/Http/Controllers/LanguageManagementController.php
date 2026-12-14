<?php

namespace App\Http\Controllers;

use App\Models\Country;
use App\Models\Language;
use App\Models\LanguageTranslation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class LanguageManagementController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $languages = Language::query()->with('countries')->orderBy('sort_order')->get();
        $countries = Country::query()->orderBy('sort_order')->get();

        return view('settings.languages', compact('languages', 'countries'));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $data = $request->validate([
            'code' => ['required', 'alpha', 'max:10', 'unique:languages,code', Rule::notIn(['en'])],
            'name' => ['required', 'string', 'max:100'],
            'native_name' => ['nullable', 'string', 'max:100'],
            'direction' => ['required', Rule::in(['ltr', 'rtl'])],
            'countries' => ['nullable', 'array'],
            'countries.*' => ['exists:countries,id'],
        ]);

        $language = Language::query()->create([
            'code' => strtolower($data['code']),
            'name' => $data['name'],
            'native_name' => $data['native_name'] ?: $data['name'],
            'direction' => $data['direction'],
            'active' => true,
            'sort_order' => (int) Language::query()->max('sort_order') + 1,
        ]);

        $this->syncTranslations($language);
        $language->countries()->sync($data['countries'] ?? []);

        return back()->with('success', 'Language created. Add its word meanings below.');
    }

    public function update(Request $request, Language $language)
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'native_name' => ['nullable', 'string', 'max:100'],
            'direction' => ['required', Rule::in(['ltr', 'rtl'])],
            'active' => ['nullable'],
            'countries' => ['nullable', 'array'],
            'countries.*' => ['exists:countries,id'],
        ]);

        $language->update([
            'name' => $data['name'],
            'native_name' => $data['native_name'] ?: $data['name'],
            'direction' => $data['direction'],
            'active' => ($data['active'] ?? null) === '1',
        ]);
        $language->countries()->sync($data['countries'] ?? []);

        return back()->with('success', 'Language updated.');
    }

    public function destroy(Language $language)
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        if ($language->code === 'en') {
            return back()->with('error', 'English is the base language and cannot be removed.');
        }

        $language->delete();

        return back()->with('success', 'Language removed.');
    }

    public function words(Language $language)
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $language->load('countries');
        $english = $this->englishPairs();
        $translations = $language->translations()->pluck('value', 'key')->all();

        return view('settings.language-words', compact('language', 'english', 'translations'));
    }

    public function saveWords(Request $request, Language $language)
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $data = $request->validate([
            'words' => ['nullable', 'array'],
            'words.*' => ['nullable', 'string', 'max:1000'],
            'new_key' => ['nullable', 'string', 'max:100', 'regex:/^[a-z0-9_]+$/'],
            'new_value' => ['nullable', 'string', 'max:1000', 'required_with:new_key'],
        ]);

        foreach ($data['words'] ?? [] as $key => $value) {
            if (trim((string) $value) === '') {
                continue;
            }

            $this->saveWord($language, (string) $key, (string) $value);
        }

        if (! empty($data['new_key'])) {
            $this->saveWord($language, $data['new_key'], $data['new_value']);
        }

        return back()->with('success', 'Word meanings saved for '.$language->name.'.');
    }

    private function saveWord(Language $language, string $key, string $value): void
    {
        LanguageTranslation::query()->updateOrCreate(
            [
                'language_id' => $language->id,
                'group' => 'ui',
                'key' => $key,
            ],
            ['value' => $value]
        );

        if ($language->code !== 'en') {
            $english = Language::query()->where('code', 'en')->first();

            if ($english) {
                LanguageTranslation::query()->firstOrCreate(
                    [
                        'language_id' => $english->id,
                        'group' => 'ui',
                        'key' => $key,
                    ],
                    ['value' => $key]
                );
            }
        }
    }

    private function syncTranslations(Language $language): void
    {
        foreach ($this->englishPairs() as $key => $value) {
            LanguageTranslation::query()->firstOrCreate(
                [
                    'language_id' => $language->id,
                    'group' => 'ui',
                    'key' => $key,
                ],
                ['value' => $value]
            );
        }
    }

    /**
     * @return array<string, string>
     */
    private function englishPairs(): array
    {
        $pairs = include lang_path('en/ui.php');
        $pairs = is_array($pairs) ? $pairs : [];

        try {
            if (Schema::hasTable('language_translations') && Schema::hasTable('languages')) {
                $rows = DB::table('language_translations')
                    ->join('languages', 'languages.id', '=', 'language_translations.language_id')
                    ->where('languages.code', 'en')
                    ->where('language_translations.group', 'ui')
                    ->pluck('language_translations.value', 'language_translations.key');

                foreach ($rows as $key => $value) {
                    if ($value !== null && $value !== '') {
                        $pairs[$key] = $value;
                    }
                }
            }
        } catch (\Throwable) {
            return $pairs;
        }

        return $pairs;
    }
}
