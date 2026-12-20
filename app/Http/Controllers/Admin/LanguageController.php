<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Language;
use App\Models\Translation;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LanguageController extends Controller
{
    public function index()
    {
        $languages = Language::withCount('translations')->orderByDesc('is_default')->orderBy('name')->get();
        return view('admin.settings.languages', compact('languages'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'code' => ['required', 'string', 'max:12', 'unique:languages,code'],
            'flag' => ['nullable', 'string', 'max:20'],
            'is_default' => ['nullable', 'boolean'],
        ]);
        if ($request->boolean('is_default')) Language::query()->update(['is_default' => false]);
        $language = Language::create([
            'name' => $data['name'], 'code' => strtolower($data['code']), 'flag' => $data['flag'] ?? null,
            'is_default' => $request->boolean('is_default'), 'is_active' => true,
        ]);
        log_activity('create', 'Added language ' . $language->name . '.', $request->user());
        return back()->with('success', 'Language added successfully.');
    }

    public function update(Request $request, Language $language)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'code' => ['required', 'string', 'max:12', 'unique:languages,code,' . $language->id],
            'flag' => ['nullable', 'string', 'max:20'],
            'is_default' => ['nullable', 'boolean'],
        ]);
        if ($request->boolean('is_default')) Language::where('id', '!=', $language->id)->update(['is_default' => false]);
        $language->update([
            'name' => $data['name'], 'code' => strtolower($data['code']), 'flag' => $data['flag'] ?? null,
            'is_default' => $request->boolean('is_default') ? true : $language->is_default,
        ]);
        log_activity('update', 'Updated language ' . $language->name . '.', $request->user());
        return back()->with('success', 'Language updated.');
    }

    public function toggleActive(Request $request, Language $language)
    {
        if ($language->is_default) return back()->with('error', 'The default language cannot be deactivated.');
        $language->is_active = !$language->is_active;
        $language->save();
        log_activity('update', ($language->is_active ? 'Activated' : 'Deactivated') . ' language ' . $language->name . '.', $request->user());
        return back()->with('success', 'Language status updated.');
    }

    public function setDefault(Request $request, Language $language)
    {
        Language::query()->update(['is_default' => false]);
        $language->is_default = true;
        $language->is_active = true;
        $language->save();
        log_activity('update', 'Set default language to ' . $language->name . '.', $request->user());
        return back()->with('success', 'Default language updated.');
    }

    public function destroy(Request $request, Language $language)
    {
        if ($language->is_default) return back()->with('error', 'The default language cannot be deleted.');
        $name = $language->name;
        Translation::where('language_id', $language->id)->delete();
        $language->delete();
        log_activity('delete', 'Deleted language ' . $name . '.', $request->user());
        return back()->with('success', 'Language deleted.');
    }

    public function translations(Language $language)
    {
        $englishId = Language::where('is_default', true)->value('id') ?? Language::where('code', 'en')->value('id');
        $english = Translation::where('language_id', $englishId)->pluck('value', 'key');
        $values = Translation::where('language_id', $language->id)->pluck('value', 'key');
        $keys = Translation::query()->distinct()->pluck('key');
        $keys = $keys->merge($values->keys())->merge($english->keys())->unique()->sortBy(fn ($k) => strtolower($k))->values();
        return view('admin.settings.translations', compact('language', 'keys', 'values', 'english'));
    }

    public function saveTranslations(Request $request, Language $language)
    {
        $values = (array) $request->input('values', []);
        $count = 0;
        foreach ($values as $key => $value) {
            if (is_array($value)) continue;
            Translation::updateOrCreate(['language_id' => $language->id, 'key' => (string) $key], ['value' => (string) ($value ?? '')]);
            $count++;
        }
        log_activity('update', "Updated {$count} translations for {$language->name}.", $request->user());
        return back()->with('success', "Translations saved ({$count} strings).");
    }

    public function addKey(Request $request)
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:191', 'unique:translations,key'],
            'english_value' => ['nullable', 'string'],
        ]);
        $defaultId = Language::where('is_default', true)->value('id') ?? Language::where('code', 'en')->value('id');
        foreach (Language::all() as $language) {
            Translation::firstOrCreate(
                ['language_id' => $language->id, 'key' => $data['key']],
                ['value' => $language->id === $defaultId ? (string) ($data['english_value'] ?? '') : '']
            );
        }
        log_activity('create', 'Added translation key ' . $data['key'] . '.', $request->user());
        return back()->with('success', 'Translation key added.');
    }

    public function deleteKey(Request $request)
    {
        $data = $request->validate(['key' => ['required', 'string']]);
        Translation::where('key', $data['key'])->delete();
        log_activity('delete', 'Deleted translation key ' . $data['key'] . '.', $request->user());
        return back()->with('success', 'Translation key deleted.');
    }
}
