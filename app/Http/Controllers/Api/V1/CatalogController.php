<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Category;
use App\Models\EpisodeUnlock;
use App\Models\Series;
use App\Models\SeriesLike;
use App\Models\WatchHistory;
use App\Support\AppPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CatalogController extends ApiController
{
    public function home()
    {
        $card = fn (Series $series) => AppPresenter::seriesCard($series, true, true);
        $active = fn () => Series::where('status', 'active');

        $hero = $active()->where('is_featured', true)->with('categories')->orderByDesc('id')->limit(5)->get();
        $categories = Category::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();

        $sections = [];
        $sections[] = [
            'key' => 'new_releases',
            'title' => 'New releases',
            'items' => $active()->with('categories')->orderByDesc('created_at')->orderByDesc('id')->limit(10)->get()->map($card)->values()->all(),
        ];
        $sections[] = [
            'key' => 'popular',
            'title' => 'Popular',
            'items' => $active()->with('categories')->orderByDesc('views')->limit(10)->get()->map($card)->values()->all(),
        ];

        $featuredGenre = Category::where('is_active', true)
            ->where('slug', (string) setting('home_featured_genre', 'revenge'))
            ->first();
        if ($featuredGenre) {
            $items = $this->seriesInCategory($featuredGenre);
            if ($items->isNotEmpty()) {
                $sections[] = [
                    'key' => $featuredGenre->slug,
                    'title' => $featuredGenre->name,
                    'items' => $items->map($card)->values()->all(),
                ];
            }
        }

        $sections[] = [
            'key' => 'premium',
            'title' => 'Premium',
            'items' => $active()->where('is_premium', true)->with('categories')->orderByDesc('created_at')->orderByDesc('id')->limit(10)->get()->map($card)->values()->all(),
        ];

        foreach ($categories->take(8) as $category) {
            $items = $this->seriesInCategory($category);
            if ($items->isEmpty()) {
                continue;
            }
            $sections[] = [
                'key' => 'genre:'.$category->slug,
                'title' => $category->name,
                'category_slug' => $category->slug,
                'genre' => $category->name,
                'items' => $items->map($card)->values()->all(),
            ];
        }

        return $this->ok([
            'hero' => $hero->map($card)->values()->all(),
            'categories' => $categories->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'image_url' => AppPresenter::url($category->image) ?: null,
            ])->values()->all(),
            'sections' => $sections,
        ]);
    }

    public function genres()
    {
        $categories = Category::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
        $sections = [];

        foreach ($categories as $category) {
            $items = $this->seriesInCategory($category);
            if ($items->isEmpty()) {
                continue;
            }
            $sections[] = [
                'key' => 'genre:'.$category->slug,
                'title' => $category->name,
                'category' => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'image_url' => AppPresenter::url($category->image) ?: null,
                ],
                'items' => $items->map(fn (Series $series) => AppPresenter::seriesCard($series))->values()->all(),
            ];
        }

        return $this->ok(['sections' => $sections]);
    }

    private function seriesInCategory(Category $category, int $limit = 20)
    {
        return Series::where('status', 'active')
            ->whereHas('categories', fn ($query) => $query->where('categories.id', $category->id))
            ->with('categories')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function seriesIndex(Request $request)
    {
        $query = Series::where('status', 'active');

        if ($request->filled('category_slug')) {
            $slug = (string) $request->query('category_slug');
            $query->whereHas('categories', fn ($sub) => $sub->where('categories.slug', $slug));
        }
        if ($request->boolean('featured')) {
            $query->where('is_featured', true);
        }
        if ($request->boolean('premium')) {
            $query->where('is_premium', true);
        }
        if ($request->boolean('dubbed')) {
            $query->where('is_dubbed', true);
        }

        if ($request->query('sort') === 'popular') {
            $query->orderByDesc('views');
        } else {
            $query->orderByDesc('created_at')->orderByDesc('id');
        }

        $paginator = $query->paginate(15)->through(fn (Series $series) => AppPresenter::seriesCard($series));

        return $this->ok($paginator);
    }

    public function seriesShow(string $slug)
    {
        return $this->ok(AppPresenter::seriesCard($this->findSeries($slug)));
    }

    public function like(Request $request, string $series)
    {
        $model = $this->findSeries($series);
        $user = $request->user();

        $existing = SeriesLike::where('user_id', $user->id)->where('series_id', $model->id)->first();
        if ($existing) {
            $existing->delete();
            $model->decrement('likes');
        } else {
            SeriesLike::create(['user_id' => $user->id, 'series_id' => $model->id]);
            $model->increment('likes');
        }

        $model->refresh();

        return $this->ok([
            'is_liked' => ! $existing,
            'likes_count' => (int) $model->likes,
        ]);
    }

    public function search(Request $request)
    {
        $term = trim((string) ($request->query('q') ?? $request->query('query') ?? $request->query('term') ?? $request->query('search') ?? ''));

        $query = Series::where('status', 'active')->with('categories');
        if ($term !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $term).'%';
            $query->where(function ($sub) use ($like) {
                $sub->where('title', 'like', $like)
                    ->orWhere('synopsis', 'like', $like)
                    ->orWhereHas('categories', fn ($category) => $category->where('name', 'like', $like));
            });
            $query->orderByRaw('CASE WHEN title LIKE ? THEN 0 ELSE 1 END', [$like]);
        }
        $query->orderByDesc('views')->orderByDesc('id');

        $paginator = $query->paginate(15)->through(fn (Series $series) => AppPresenter::searchCard($series, $this->searchCount($series->id)));

        return $this->ok($paginator);
    }

    public function searchTrending()
    {
        $counts = DB::table('search_tracks')
            ->selectRaw('series_id, COUNT(*) as total')
            ->whereNotNull('series_id')
            ->groupBy('series_id')
            ->orderByDesc('total')
            ->limit(10)
            ->pluck('total', 'series_id');

        $series = Series::where('status', 'active')
            ->whereIn('id', $counts->keys()->all() ?: [0])
            ->with('categories')
            ->get()
            ->sortByDesc(fn (Series $item) => $counts[$item->id] ?? 0)
            ->values();

        if ($series->isEmpty()) {
            $series = Series::where('status', 'active')->with('categories')->orderByDesc('views')->limit(10)->get();
        }

        return $this->ok([
            'items' => $series->map(fn (Series $item) => AppPresenter::searchCard($item, (int) ($counts[$item->id] ?? 0)))->values()->all(),
        ]);
    }

    public function searchTrack(Request $request)
    {
        $seriesId = $request->input('series_id');
        $term = trim((string) ($request->input('q') ?? $request->input('query') ?? $request->input('term') ?? ''));

        if ($seriesId) {
            $series = Series::find($seriesId);
            if (! $series) {
                return $this->fail('Series not found.', 404);
            }
            DB::table('search_tracks')->insert([
                'term' => $series->title,
                'series_id' => $series->id,
                'user_id' => $request->user()?->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $this->ok(['search_count' => (int) DB::table('search_tracks')->where('series_id', $series->id)->count()]);
        }

        if ($term !== '') {
            DB::table('search_tracks')->insert([
                'term' => mb_substr($term, 0, 190),
                'series_id' => null,
                'user_id' => $request->user()?->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $this->ok(['search_count' => (int) DB::table('search_tracks')->where('term', $term)->count()]);
        }

        return $this->fail('Series not found.', 404);
    }

    public function recommendations(Request $request)
    {
        $limit = min(30, max(1, (int) $request->query('limit', 10)));
        $user = $request->user('sanctum');

        $query = Series::where('status', 'active')->with('categories');

        $genreIds = [];
        $histories = collect();
        if ($user) {
            $histories = WatchHistory::where('user_id', $user->id)->with('episode')->orderByDesc('watched_at')->get()->unique('series_id')->keyBy('series_id');
            $watchedSeriesIds = $histories->keys()->all();
            if ($watchedSeriesIds) {
                $genreIds = DB::table('category_series')->whereIn('series_id', $watchedSeriesIds)->pluck('category_id')->unique()->all();
            }
        }

        if ($genreIds) {
            $query->whereHas('categories', fn ($sub) => $sub->whereIn('categories.id', $genreIds));
        }

        $series = $query->inRandomOrder()->limit($limit)->get();

        if ($series->count() < $limit) {
            $fill = Series::where('status', 'active')
                ->with('categories')
                ->whereNotIn('id', $series->pluck('id')->all() ?: [0])
                ->inRandomOrder()
                ->limit($limit - $series->count())
                ->get();
            $series = $series->concat($fill)->values();
        }

        return $this->ok([
            'items' => $series->map(function (Series $item) use ($histories) {
                $history = $histories->get($item->id);
                $episodeNumber = (int) (optional(optional($history)->episode)->number ?? 1);
                return AppPresenter::recommendationCard($item, $episodeNumber ?: 1);
            })->values()->all(),
        ]);
    }

    public function watch(Request $request, string $slug)
    {
        $series = Series::where('status', 'active')->where('slug', $slug)->with('categories')->firstOrFail();
        $user = $request->user('sanctum');

        $perPage = 30;
        $total = $series->episodes()->where('is_active', true)->count();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($pages, max(1, (int) $request->query('episodes_page', 1)));

        $episodes = $series->episodes()->where('is_active', true)->orderBy('number')->forPage($page, $perPage)->get();
        $unlockIds = AppPresenter::unlockedEpisodeIds($user);
        $vip = $user ? $user->isVip() : false;

        $resume = AppPresenter::resumeFor($user, $series);
        $resumeData = null;
        $resumeNumber = null;
        if ($resume) {
            $resumeNumber = (int) (optional($resume->episode)->number ?? 1);
            $resumeData = [
                'episode_number' => $resumeNumber,
                'position_ms' => (int) $resume->progress_ms,
                'completed' => $this->isCompleted((int) $resume->progress_ms, (int) $resume->duration_ms),
            ];
        }

        $activeEpisode = null;
        $activeNumber = (int) $request->query('episode', 0);
        if ($activeNumber > 0) {
            $activeEpisode = $series->episodes()->where('is_active', true)->where('number', $activeNumber)->first();
        }
        if (! $activeEpisode && $resumeNumber) {
            $activeEpisode = $series->episodes()->where('is_active', true)->where('number', $resumeNumber)->first();
        }
        if (! $activeEpisode) {
            $activeEpisode = $series->episodes()->where('is_active', true)->orderBy('number')->first();
        }

        $adUnlocksToday = 0;
        if ($user) {
            $adUnlocksToday = EpisodeUnlock::where('user_id', $user->id)
                ->where('method', 'ad')
                ->whereDate('created_at', today())
                ->count();
        }

        return $this->ok([
            'series' => AppPresenter::watchSeries($series, $user),
            'episodes' => $episodes->map(fn ($episode) => AppPresenter::episode($series, $episode, $user, $unlockIds, $vip))->values()->all(),
            'episodes_page' => $page,
            'episodes_per_page' => $perPage,
            'episodes_total' => $total,
            'episodes_pages' => $pages,
            'active_episode' => $activeEpisode ? ['id' => $activeEpisode->id, 'episode_number' => (int) $activeEpisode->number] : null,
            'resume' => $resumeData,
            'unlock' => [
                'method' => (string) setting('episode_unlock_method', 'coins_ads'),
                'cost' => $this->unlockCost($series),
                'allow_vip' => setting_bool('episode_unlock_allow_vip', true),
                'daily_ad_limit' => (int) setting('daily_ad_unlock_limit', 3),
                'ad_unlocks_today' => $adUnlocksToday,
            ],
        ]);
    }

    public function unlockCost(Series $series): int
    {
        $price = (int) ($series->episode_price ?? 0);
        return $price > 0 ? $price : (int) setting('episode_unlock_cost', 20);
    }

    private function isCompleted(int $position, int $duration): bool
    {
        return $duration > 0 && ($position / $duration) >= 0.95;
    }

    private function searchCount(int $seriesId): int
    {
        return (int) DB::table('search_tracks')->where('series_id', $seriesId)->count();
    }

    private function findSeries(string $key): Series
    {
        $query = Series::where('status', 'active');
        $series = ctype_digit($key) ? $query->where('id', (int) $key)->first() : $query->where('slug', $key)->first();
        if (! $series) {
            abort(404, 'Series not found.');
        }
        return $series;
    }
}
