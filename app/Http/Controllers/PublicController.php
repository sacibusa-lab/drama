<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Episode;
use App\Models\Series;
use App\Models\StaticPage;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    private function activeSeries()
    {
        return Series::where('status', 'active')->with('categories')->orderByDesc('id')->get();
    }

    private function favoriteIds(): array
    {
        return auth()->check() ? auth()->user()->favorites()->pluck('series.id')->all() : [];
    }

    public function manifest()
    {
        $name = trim((string) setting('app_name', config('app.name', 'ViralStories AI'))) ?: 'ViralStories AI';
        $shortName = mb_strlen($name) > 12 ? trim(explode(' ', $name)[0]) : $name;
        $themeColor = (string) setting('primary_color', '#e11d48');
        $locale = app()->getLocale();

        $manifest = [
            'name' => $name,
            'short_name' => $shortName,
            'description' => (string) setting('meta_description', 'Watch premium short dramas online.'),
            'id' => '/',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'display_override' => ['standalone', 'minimal-ui'],
            'background_color' => '#0B0B10',
            'theme_color' => $themeColor,
            'lang' => $locale,
            'dir' => $locale === 'ar' ? 'rtl' : 'ltr',
            'categories' => ['entertainment', 'video'],
            'icons' => [
                ['src' => asset('pwa/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => asset('pwa/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => asset('pwa/maskable-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'maskable'],
                ['src' => asset('pwa/maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
            'shortcuts' => [
                ['name' => 'Genres', 'url' => '/genres', 'icons' => [['src' => asset('pwa/icon-192.png'), 'sizes' => '192x192']]],
                ['name' => 'Search', 'url' => '/search', 'icons' => [['src' => asset('pwa/icon-192.png'), 'sizes' => '192x192']]],
                ['name' => 'My List', 'url' => '/my-list', 'icons' => [['src' => asset('pwa/icon-192.png'), 'sizes' => '192x192']]],
            ],
        ];

        return response()->json($manifest, 200, [
            'Content-Type' => 'application/manifest+json; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function home()
    {
        $all = $this->activeSeries();
        $hero = $all->where('is_featured', true)->sortByDesc('id')->values();
        $topTen = $all->sortByDesc('views')->take(10)->values();
        $categories = Category::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
        $categoryRows = $categories->map(function ($category) use ($all) {
            $series = $all->filter(fn ($s) => $s->categories->contains('id', $category->id))->values();
            return ['category' => $category, 'series' => $series];
        })->filter(fn ($row) => $row['series']->isNotEmpty())->values();
        $dailyPick = $all->isNotEmpty() ? $all[crc32(date('Y-m-d')) % $all->count()] : null;

        return view('public.home', [
            'heroSeries' => $hero,
            'newReleases' => $all,
            'topTen' => $topTen,
            'categoryRows' => $categoryRows,
            'dailyPick' => $dailyPick,
            'favoriteIds' => $this->favoriteIds(),
        ]);
    }

    public function dramas(Request $request)
    {
        $all = $this->activeSeries();
        $categories = Category::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
        $selected = $request->query('category');
        $series = $selected
            ? $all->filter(fn ($s) => $s->categories->contains('slug', $selected))->values()
            : $all;

        return view('public.dramas', [
            'seriesList' => $series,
            'categories' => $categories,
            'selected' => $selected,
            'favoriteIds' => $this->favoriteIds(),
        ]);
    }

    public function genres()
    {
        $all = $this->activeSeries();
        $categories = Category::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
        $categoryRows = $categories->map(function ($category) use ($all) {
            $series = $all->filter(fn ($s) => $s->categories->contains('id', $category->id))->values();
            return ['category' => $category, 'series' => $series];
        })->filter(fn ($row) => $row['series']->isNotEmpty())->values();

        return view('public.genres', [
            'categoryRows' => $categoryRows,
            'allSeries' => $all,
            'favoriteIds' => $this->favoriteIds(),
        ]);
    }

    public function category(string $slug)
    {
        $category = Category::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $series = $category->seriesList()->where('status', 'active')->with('categories')->orderByDesc('series.id')->get();

        return view('public.category', [
            'category' => $category,
            'seriesList' => $series,
            'favoriteIds' => $this->favoriteIds(),
        ]);
    }

    public function search(Request $request)
    {
        $query = trim((string) $request->query('query', ''));
        $all = $this->activeSeries();
        $results = $query === ''
            ? collect()
            : $all->filter(function ($s) use ($query) {
                $haystack = strtolower(implode(' ', [
                    $s->title,
                    $s->synopsis,
                    $s->plot_tags ? implode(' ', $s->plot_tags) : '',
                    $s->categories->pluck('name')->implode(' '),
                ]));
                return str_contains($haystack, strtolower($query));
            })->values();

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'status' => true,
                'data' => $results->map(fn ($s) => [
                    'id' => $s->id,
                    'title' => $s->title,
                    'slug' => $s->slug,
                    'poster_url' => $s->poster_url,
                    'genres' => $s->categories->pluck('name')->values()->all(),
                ])->values(),
            ]);
        }

        return view('public.search', [
            'query' => $query,
            'results' => $results,
            'favoriteIds' => $this->favoriteIds(),
        ]);
    }

    public function staticPage(string $slug)
    {
        $page = StaticPage::where('slug', $slug)->where('is_active', true)->firstOrFail();
        return view('public.page', compact('page'));
    }

    public function switchLanguage(string $code)
    {
        $exists = \App\Models\Language::where('code', $code)->where('is_active', true)->exists();
        if ($exists) {
            session(['locale' => $code]);
        }
        return redirect()->back(fallback: url('/'));
    }
}
