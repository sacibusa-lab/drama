<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Series;
use App\Models\WatchHistory;
use App\Support\ApiPresenter;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function categories()
    {
        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')->orderBy('id')
            ->get()
            ->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'description' => $category->description,
                'icon' => $category->icon,
                'image' => $category->image ? asset_url($category->image) : null,
                'sort_order' => (int) $category->sort_order,
            ])->values();

        return response()->json(['status' => true, 'data' => $categories]);
    }

    public function index(Request $request)
    {
        $query = Series::query()->where('status', 'active')->with('categories')->withCount('episodes');

        if ($request->filled('category')) {
            $slug = (string) $request->query('category');
            $query->whereHas('categories', fn ($q) => $q->where('slug', $slug));
        }
        if ($request->filled('search')) {
            $term = trim((string) $request->query('search'));
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', '%' . $term . '%')->orWhere('synopsis', 'like', '%' . $term . '%');
            });
        }
        if ($request->boolean('featured')) $query->where('is_featured', true);
        if ($request->boolean('premium')) $query->where('is_premium', true);
        if ($request->boolean('free')) $query->where('is_premium', false);

        match ((string) $request->query('sort', 'latest')) {
            'views' => $query->orderByDesc('views'),
            'likes' => $query->orderByDesc('likes'),
            'title' => $query->orderBy('title'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        $perPage = min(50, max(1, (int) $request->query('per_page', 20)));
        $series = $query->paginate($perPage)->withQueryString();

        return response()->json([
            'status' => true,
            'data' => collect($series->items())->map(fn (Series $s) => ApiPresenter::seriesCard($s))->values(),
            'meta' => [
                'current_page' => $series->currentPage(),
                'per_page' => $series->perPage(),
                'total' => $series->total(),
                'last_page' => $series->lastPage(),
            ],
        ]);
    }

    public function show(Request $request, string $slug)
    {
        $series = Series::where('slug', $slug)->where('status', 'active')->with(['categories', 'episodes'])->first();
        if (! $series) {
            return response()->json(['status' => false, 'message' => 'Series not found.'], 404);
        }
        $user = $request->user('sanctum');

        return response()->json(['status' => true, 'data' => ApiPresenter::seriesDetail($series, $user)]);
    }

    public function home(Request $request)
    {
        $user = $request->user('sanctum');
        $with = ['categories'];

        $featured = Series::where('status', 'active')->with($with)->withCount('episodes')
            ->where('is_featured', true)->orderByDesc('created_at')->take(10)->get();
        $trending = Series::where('status', 'active')->with($with)->withCount('episodes')
            ->orderByDesc('views')->take(10)->get();
        $latest = Series::where('status', 'active')->with($with)->withCount('episodes')
            ->orderByDesc('created_at')->orderByDesc('id')->take(10)->get();

        $continue = [];
        if ($user) {
            $continue = WatchHistory::where('user_id', $user->id)
                ->with(['series' => fn ($q) => $q->with('categories')->withCount('episodes'), 'episode'])
                ->orderByDesc('watched_at')->take(10)->get()
                ->filter(fn ($h) => $h->series)
                ->map(fn (WatchHistory $h) => [
                    'series' => ApiPresenter::seriesCard($h->series),
                    'episode_id' => $h->episode_id,
                    'episode_number' => (int) ($h->episode?->number ?? 1),
                    'progress_ms' => (int) $h->progress_ms,
                    'duration_ms' => (int) $h->duration_ms,
                    'watched_at' => $h->watched_at?->toIso8601String(),
                ])->values();
        }

        $categories = Category::where('is_active', true)->orderBy('sort_order')->orderBy('id')->take(12)->get()
            ->map(fn (Category $c) => [
                'id' => $c->id, 'name' => $c->name, 'slug' => $c->slug,
                'icon' => $c->icon, 'image' => $c->image ? asset_url($c->image) : null,
            ])->values();

        return response()->json([
            'status' => true,
            'data' => [
                'featured' => $featured->map(fn (Series $s) => ApiPresenter::seriesCard($s))->values(),
                'trending' => $trending->map(fn (Series $s) => ApiPresenter::seriesCard($s))->values(),
                'latest' => $latest->map(fn (Series $s) => ApiPresenter::seriesCard($s))->values(),
                'continue_watching' => $continue,
                'categories' => $categories,
            ],
        ]);
    }
}
