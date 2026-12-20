<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Episode;
use App\Models\Series;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SeriesController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', $request->query('q', '')));
        $isFeatured = (string) $request->query('is_featured', '');
        if ($isFeatured === '' && in_array($request->query('featured'), ['yes', 'no'], true)) {
            $isFeatured = $request->query('featured') === 'yes' ? '1' : '0';
        }
        $status = (string) $request->query('status', '');
        if ($status === 'all') $status = '';

        $query = Series::with('categories')->withCount('episodes');
        if ($search !== '') {
            $query->where(fn ($w) => $w->where('title', 'like', "%{$search}%")->orWhere('slug', 'like', "%{$search}%")->orWhere('synopsis', 'like', "%{$search}%"));
        }
        if ($isFeatured === '1') $query->where('is_featured', true);
        if ($isFeatured === '0') $query->where('is_featured', false);
        if ($status !== '') $query->where('status', $status);

        $perPage = (int) $request->query('per_page', 10);
        if (!in_array($perPage, [10, 25, 50, 100, 200], true)) $perPage = 10;
        $series = $query->orderByDesc('id')->paginate($perPage)->withQueryString();
        return view('admin.series.index', compact('series', 'perPage', 'search', 'isFeatured', 'status'));
    }

    public function create()
    {
        $categories = Category::orderBy('sort_order')->orderBy('id')->get();
        $languages = \App\Models\Language::where('is_active', true)->orderBy('id')->get();
        return view('admin.series.form', ['series' => new Series(), 'categories' => $categories, 'languages' => $languages, 'selectedGenres' => [], 'plotTags' => [], 'selectedLanguages' => $languages->pluck('code')->all()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $genres = $request->input('genres', []);
        $data['poster'] = $this->upload($request, 'poster', 'posters');
        $data['featured_image'] = $this->upload($request, 'featured_image', 'featured');
        $data['logo'] = $this->upload($request, 'logo', 'logos');
        $series = Series::create($data);
        $this->syncGenres($series, $genres);
        log_activity('create', 'Created series ' . $series->title . '.', $request->user());
        $redirect = $request->input('redirect_to');
        if ($redirect && (str_starts_with($redirect, url('/series')) || str_starts_with($redirect, '/series'))) return redirect($redirect)->with('success', 'Series created successfully.');
        return redirect('/series/' . $series->id)->with('success', 'Series created successfully.');
    }

    public function show(Series $series)
    {
        $series->load('categories');
        $episodes = $series->episodes()->orderByDesc('number')->take(12)->get();
        $episodesCount = $series->episodes()->count();
        return view('admin.series.show', compact('series', 'episodes', 'episodesCount'));
    }

    public function edit(Series $series)
    {
        $series->load('categories');
        $categories = Category::orderBy('sort_order')->orderBy('id')->get();
        $languages = \App\Models\Language::where('is_active', true)->orderBy('id')->get();
        return view('admin.series.form', [
            'series' => $series, 'categories' => $categories, 'languages' => $languages,
            'selectedGenres' => $series->categories->pluck('name')->all(),
            'plotTags' => $series->plot_tags ?? [],
            'selectedLanguages' => $series->languages ?: $languages->pluck('code')->all(),
        ]);
    }

    public function update(Request $request, Series $series)
    {
        $data = $this->validated($request, $series);
        $poster = $this->upload($request, 'poster', 'posters');
        $banner = $this->upload($request, 'featured_image', 'featured');
        $logo = $this->upload($request, 'logo', 'logos');
        if ($poster) $data['poster'] = $poster;
        if ($banner) $data['featured_image'] = $banner;
        if ($logo) $data['logo'] = $logo;
        $series->update($data);
        $this->syncGenres($series, $request->input('genres', []));
        log_activity('update', 'Updated series ' . $series->title . '.', $request->user());
        $redirect = $request->input('redirect_to');
        if ($redirect && (str_starts_with($redirect, url('/series')) || str_starts_with($redirect, '/series'))) return redirect($redirect)->with('success', 'Series updated successfully.');
        return redirect('/series/' . $series->id)->with('success', 'Series updated successfully.');
    }

    public function destroy(Request $request, Series $series)
    {
        $title = $series->title;
        $series->delete();
        log_activity('delete', 'Deleted series ' . $title . '.', $request->user());
        return redirect('/series')->with('success', 'Series deleted successfully.');
    }

    public function bulkDelete(Request $request)
    {
        $ids = array_filter((array) $request->input('ids', []));
        if (!$ids) return back()->with('error', 'No series selected.');
        $count = Series::whereIn('id', $ids)->count();
        Series::whereIn('id', $ids)->delete();
        log_activity('delete', "Bulk deleted {$count} series.", $request->user());
        return back()->with('success', "Deleted {$count} series.");
    }

    private function validated(Request $request, ?Series $series = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220'],
            'synopsis' => ['nullable', 'string'],
            'free_episodes' => ['nullable', 'integer', 'min:0'],
            'initial_views' => ['nullable', 'integer', 'min:0'],
            'initial_likes' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', 'string', 'max:30'],
            'content_rating' => ['nullable', 'string', 'max:30'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_keywords' => ['nullable', 'string'],
            'meta_description' => ['nullable', 'string'],
            'poster' => ['nullable', 'image', 'max:4096'],
            'featured_image' => ['nullable', 'image', 'max:8192'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ]);
        if (empty($data['slug'])) $data['slug'] = Str::slug($data['title']);
        $data['slug'] = Str::slug($data['slug']);
        $base = $data['slug']; $i = 2;
        while (Series::where('slug', $data['slug'])->when($series, fn ($q) => $q->where('id', '!=', $series->id))->exists()) $data['slug'] = $base . '-' . $i++;
        unset($data['poster'], $data['featured_image'], $data['logo']);
        $data['free_episodes'] = (int) ($data['free_episodes'] ?? 0);
        $data['views'] = (int) ($data['initial_views'] ?? 0);
        $data['likes'] = (int) ($data['initial_likes'] ?? 0);
        $data['status'] = $data['status'] ?? 'active';
        $data['content_rating'] = $data['content_rating'] ?? 'all';
        $data['is_premium'] = $request->boolean('is_premium');
        $data['is_featured'] = $request->boolean('is_featured');
        $data['is_dubbed'] = $request->boolean('is_dubbed');
        $data['plot_tags'] = array_values(array_filter((array) $request->input('plot_tags', [])));
        $data['languages'] = array_values(array_filter((array) $request->input('languages', [])));
        return $data;
    }

    private function syncGenres(Series $series, array $genres): void
    {
        $ids = Category::whereIn('name', $genres)->pluck('id')->all();
        $series->categories()->sync($ids);
    }

    private function upload(Request $request, string $field, string $folder): ?string
    {
        if (!$request->hasFile($field)) return null;
        $file = $request->file($field);
        $dir = public_path('storage/series/' . $folder);
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $name = $file->hashName();
        $file->move($dir, $name);
        return 'storage/series/' . $folder . '/' . $name;
    }

    // ==================== Episodes ====================

    public function episodes(Request $request, Series $series)
    {
        $query = $series->episodes();
        $search = trim((string) ($request->query('search') ?? $request->query('q') ?? ''));
        if ($search !== '') {
            $query->where(function ($w) use ($search) {
                $w->where('number', (int) $search)
                  ->orWhere('video_path', 'like', "%{$search}%")
                  ->orWhere('video_url', 'like', "%{$search}%")
                  ->orWhere('embed_code', 'like', "%{$search}%");
            });
        }
        if ($quality = $request->query('quality')) { if ($quality !== 'all') $query->where('quality', $quality); }
        if ($source = $request->query('source_type')) { if ($source !== 'all') $query->where('source_type', $source); }
        $episodes = $query->orderBy('number')->paginate(20)->withQueryString();
        $totalEpisodes = $series->episodes()->count();
        $folders = \App\Models\MediaFolder::orderBy('id')->get();
        return view('admin.series.episodes', compact('series', 'episodes', 'folders', 'totalEpisodes'));
    }

    public function episodeCreate(Series $series)
    {
        $next = (int) $series->episodes()->max('number') + 1;
        return view('admin.series.episode-form', ['series' => $series, 'episode' => new Episode(['number' => $next, 'quality' => '1080p', 'source_type' => 'upload'])]);
    }

    public function episodeEdit(Series $series, Episode $episode)
    {
        abort_if($episode->series_id !== $series->id, 404);
        return view('admin.series.episode-form', compact('series', 'episode'));
    }

    public function episodeBulk(Series $series)
    {
        $next = (int) $series->episodes()->max('number') + 1;
        $folders = \App\Models\MediaFolder::orderBy('id')->get();
        return view('admin.series.episode-bulk', compact('series', 'next', 'folders'));
    }

    public function episodeBulkStore(Request $request, Series $series)
    {
        $rows = (array) $request->input('episodes', []);
        $added = 0;
        foreach ($rows as $i => $row) {
            $number = (int) ($row['number'] ?? 0);
            if ($number <= 0) continue;
            $file = $request->file("episodes.$i.video");
            $videoPath = null;
            if ($file) {
                $dir = media_storage_path('media/' . $series->id);
                if (!is_dir($dir)) mkdir($dir, 0755, true);
                $name = 'episode_' . $number . '.' . $file->getClientOriginalExtension();
                $file->move($dir, $name);
                $videoPath = 'media/' . $series->id . '/' . $name;
            }
            Episode::updateOrCreate(['series_id' => $series->id, 'number' => $number], [
                'quality' => $row['quality'] ?? '1080p',
                'source_type' => $row['source_type'] ?? 'upload',
                'video_path' => $videoPath,
                'video_url' => ($row['source_type'] ?? '') === 'url' ? ($row['video_url'] ?? null) : null,
                'embed_code' => ($row['source_type'] ?? '') === 'embed' ? ($row['embed_code'] ?? null) : null,
            ]);
            $added++;
        }
        log_activity('create', "Bulk added {$added} episodes to {$series->title}.", $request->user());
        return redirect('/series/' . $series->id . '/episodes')->with('success', "Added {$added} episodes.");
    }

    public function episodeStore(Request $request, Series $series)
    {
        $data = $request->validate([
            'number' => ['nullable', 'integer', 'min:1'],
            'title' => ['nullable', 'string', 'max:200'],
            'quality' => ['nullable', 'string', 'max:20'],
            'source_type' => ['required', 'in:upload,url,embed'],
            'video_url' => ['nullable', 'string', 'max:2000'],
            'embed_code' => ['nullable', 'string'],
            'video' => ['nullable', 'file', 'max:512000'],
        ]);
        $number = (int) ($data['number'] ?? 0);
        if ($number <= 0) $number = (int) $series->episodes()->max('number') + 1;
        $videoPath = null;
        if ($request->hasFile('video')) {
            $dir = media_storage_path('media/' . $series->id);
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $file = $request->file('video');
            $name = 'episode_' . $number . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $name);
            $videoPath = 'media/' . $series->id . '/' . $name;
        }
        Episode::updateOrCreate(['series_id' => $series->id, 'number' => $number], [
            'title' => $data['title'] ?? null,
            'quality' => $data['quality'] ?: '1080p',
            'source_type' => $data['source_type'],
            'video_path' => $videoPath,
            'video_url' => $data['source_type'] === 'url' ? ($data['video_url'] ?? null) : null,
            'embed_code' => $data['source_type'] === 'embed' ? ($data['embed_code'] ?? null) : null,
        ]);
        log_activity('create', "Added episode {$number} to {$series->title}.", $request->user());
        return redirect('/series/' . $series->id . '/episodes')->with('success', 'Episode saved successfully.');
    }

    public function episodeUpdate(Request $request, Series $series, Episode $episode)
    {
        abort_if($episode->series_id !== $series->id, 404);
        $data = $request->validate([
            'number' => ['required', 'integer', 'min:1'],
            'title' => ['nullable', 'string', 'max:200'],
            'quality' => ['nullable', 'string', 'max:20'],
            'source_type' => ['required', 'in:upload,url,embed'],
            'video_url' => ['nullable', 'string', 'max:2000'],
            'embed_code' => ['nullable', 'string'],
            'video' => ['nullable', 'file', 'max:512000'],
        ]);
        $update = [
            'number' => $data['number'], 'title' => $data['title'] ?? null, 'quality' => $data['quality'] ?: $episode->quality,
            'source_type' => $data['source_type'],
            'video_url' => $data['source_type'] === 'url' ? ($data['video_url'] ?? null) : null,
            'embed_code' => $data['source_type'] === 'embed' ? ($data['embed_code'] ?? null) : null,
        ];
        if ($request->hasFile('video')) {
            $dir = media_storage_path('media/' . $series->id);
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $file = $request->file('video');
            $name = 'episode_' . $data['number'] . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $name);
            $update['video_path'] = 'media/' . $series->id . '/' . $name;
        }
        $episode->update($update);
        log_activity('update', "Updated episode {$episode->number} of {$series->title}.", $request->user());
        return redirect('/series/' . $series->id . '/episodes')->with('success', 'Episode updated successfully.');
    }

    public function episodeDestroy(Request $request, Series $series, Episode $episode)
    {
        abort_if($episode->series_id !== $series->id, 404);
        $number = $episode->number;
        $episode->delete();
        log_activity('delete', "Deleted episode {$number} of {$series->title}.", $request->user());
        return back()->with('success', 'Episode deleted successfully.');
    }

    public function episodesBulkDestroy(Request $request, Series $series)
    {
        $ids = array_filter((array) ($request->input('episode_ids') ?? $request->input('ids', [])));
        $count = Episode::where('series_id', $series->id)->whereIn('id', $ids)->count();
        Episode::where('series_id', $series->id)->whereIn('id', $ids)->delete();
        log_activity('delete', "Bulk deleted {$count} episodes of {$series->title}.", $request->user());
        return back()->with('success', "Deleted {$count} episodes.");
    }

    public function scanFolder(Request $request)
    {
        $folderId = (int) ($request->route('folder') ?? $request->query('folder_id'));
        $seriesId = (int) $request->query('series_id');
        $series = Series::find($seriesId);
        if (!$series) return response()->json(['diagnostics' => ['folder_name' => '', 'folder_id' => $folderId, 'total_files' => 0, 'video_matches' => 0, 'non_video_files' => []], 'files' => []], 404);
        $folder = \App\Models\MediaFolder::find($folderId);
        $folderName = $folder?->name ?? ('Folder ' . $folderId);
        $dir = media_storage_path('media/' . $folderId);
        $files = [];
        $nonVideo = [];
        $total = 0;
        if (is_dir($dir)) {
            $all = array_values(array_filter(scandir($dir), fn ($f) => !in_array($f, ['.', '..']) && is_file($dir . '/' . $f)));
            $total = count($all);
            $importedPaths = Episode::where('series_id', $series->id)->pluck('video_path')->all();
            foreach ($all as $f) {
                $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
                if (in_array($ext, ['mp4', 'mkv', 'mov', 'webm', 'm4v'], true)) {
                    $num = 0;
                    if (preg_match('/episode[_\- ]?(\d+)/i', $f, $m)) $num = (int) $m[1];
                    elseif (preg_match('/(\d+)/', $f, $m)) $num = (int) $m[1];
                    $path = 'media/' . $folderId . '/' . $f;
                    $files[] = ['name' => $f, 'file_path' => $path, 'episode_number' => $num ?: null, 'quality' => '1080p', 'is_imported' => in_array($path, $importedPaths, true)];
                } else {
                    $nonVideo[] = $f;
                }
            }
        }
        return response()->json([
            'diagnostics' => ['folder_name' => $folderName, 'folder_id' => $folderId, 'total_files' => $total, 'video_matches' => count($files), 'non_video_files' => array_slice($nonVideo, 0, 10)],
            'files' => $files,
        ]);
    }

    public function importEpisodes(Request $request, Series $series)
    {
        $files = (array) ($request->input('episodes') ?? $request->input('files', []));
        $added = 0;
        foreach ($files as $f) {
            if (empty($f['file_path']) || empty($f['episode_number'])) continue;
            $num = (int) $f['episode_number'];
            $exists = Episode::where('series_id', $series->id)->where('number', $num)->exists();
            if ($exists) continue;
            Episode::create([
                'series_id' => $series->id, 'number' => $num, 'quality' => $f['quality'] ?? '1080p',
                'source_type' => 'upload', 'video_path' => $f['file_path'],
            ]);
            $added++;
        }
        log_activity('create', "Imported {$added} episodes into {$series->title}.", $request->user());
        return redirect('/series/' . $series->id . '/episodes')->with('success', "Imported {$added} episodes.");
    }

    public function searchTmdb(Request $request)
    {
        $key = setting('tmdb_api_key', '');
        $q = trim((string) $request->query('query', ''));
        if (!$key || $q === '') return response()->json(['results' => []]);
        try {
            $res = Http::timeout(15)->get('https://api.themoviedb.org/3/search/tv', ['api_key' => $key, 'query' => $q])->json();
            $results = collect($res['results'] ?? [])->map(fn ($r) => [
                'id' => $r['id'], 'name' => $r['name'], 'overview' => $r['overview'] ?? '',
                'poster_path' => isset($r['poster_path']) ? 'https://image.tmdb.org/t/p/w500' . $r['poster_path'] : null,
                'backdrop_path' => isset($r['backdrop_path']) ? 'https://image.tmdb.org/t/p/w1280' . $r['backdrop_path'] : null,
            ])->values();
            return response()->json(['results' => $results]);
        } catch (\Throwable $e) {
            return response()->json(['results' => [], 'error' => 'TMDB request failed.']);
        }
    }

    public function importTmdb(Request $request)
    {
        $key = setting('tmdb_api_key', '');
        $id = $request->input('tmdb_id');
        if (!$key || !$id) return response()->json(['status' => 'error', 'message' => 'TMDB API key or ID missing.'], 422);
        try {
            $r = Http::timeout(20)->get("https://api.themoviedb.org/3/tv/{$id}", ['api_key' => $key])->json();
            $title = $r['name'] ?? 'Untitled';
            $genreNames = collect($r['genres'] ?? [])->pluck('name')->all();
            $slug = Str::slug($title);
            $base = $slug; $i = 2; while (Series::where('slug', $slug)->exists()) $slug = $base . '-' . $i++;
            $poster = null; $backdrop = null;
            if (!empty($r['poster_path'])) {
                $dir = public_path('storage/series/posters'); if (!is_dir($dir)) mkdir($dir, 0755, true);
                $poster = 'storage/series/posters/tmdb_' . $id . '.jpg';
                try { file_put_contents(public_path($poster), Http::timeout(30)->get('https://image.tmdb.org/t/p/w500' . $r['poster_path'])->body()); } catch (\Throwable $e) {}
            }
            if (!empty($r['backdrop_path'])) {
                $dir = public_path('storage/series/featured'); if (!is_dir($dir)) mkdir($dir, 0755, true);
                $backdrop = 'storage/series/featured/tmdb_' . $id . '.jpg';
                try { file_put_contents(public_path($backdrop), Http::timeout(30)->get('https://image.tmdb.org/t/p/w1280' . $r['backdrop_path'])->body()); } catch (\Throwable $e) {}
            }
            $series = Series::create([
                'title' => $title, 'slug' => $slug, 'synopsis' => $r['overview'] ?? null,
                'poster' => $poster, 'featured_image' => $backdrop, 'status' => 'active',
                'is_premium' => true, 'free_episodes' => 0,
                'meta_title' => $title . ' - Watch Drama Online | ' . setting('app_name', 'DrameReel'),
            ]);
            $ids = Category::whereIn('name', $genreNames)->pluck('id')->all();
            if ($ids) $series->categories()->sync($ids);
            return response()->json(['status' => 'success', 'redirect' => url('/series/' . $series->id)]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => 'TMDB import failed.'], 422);
        }
    }

    public function generateAi(Request $request)
    {
        $provider = setting('ai_provider', 'gemini');
        $key = $provider === 'openai' ? setting('openai_api_key', '') : setting('gemini_api_key', '');
        if (!$key) return response()->json(['status' => 'error', 'message' => 'AI provider API key is not configured.'], 422);
        $idea = trim((string) $request->input('story_idea', ''));
        $theme = trim((string) $request->input('theme', ''));
        $prompt = "Write a compelling short drama series synopsis. Story idea: {$idea}. Theme: {$theme}. Return a single paragraph of about 120 words.";
        try {
            if ($provider === 'openai') {
                $model = setting('openai_model', 'gpt-4o-mini');
                $res = Http::withToken($key)->timeout(30)->post('https://api.openai.com/v1/chat/completions', [
                    'model' => $model, 'messages' => [['role' => 'user', 'content' => $prompt]],
                ])->json();
                $text = $res['choices'][0]['message']['content'] ?? '';
            } else {
                $model = setting('gemini_model', 'gemini-3.1-flash-lite');
                $res = Http::timeout(30)->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$key}", [
                    'contents' => [['parts' => [['text' => $prompt]]]],
                ])->json();
                $text = $res['candidates'][0]['content']['parts'][0]['text'] ?? '';
            }
            if (!$text) return response()->json(['status' => 'error', 'message' => 'AI generation returned no content.'], 422);
            return response()->json(['status' => 'success', 'synopsis' => trim($text)]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => 'AI request failed.'], 422);
        }
    }
}
