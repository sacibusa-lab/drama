<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Favorite;
use App\Models\Series;
use App\Models\WatchHistory;
use App\Support\AppPresenter;
use Illuminate\Http\Request;

class LibraryController extends ApiController
{
    public function myList(Request $request)
    {
        $paginator = $request->user()->favorites()
            ->orderByDesc('favorites.created_at')
            ->paginate(15)
            ->through(fn (Series $series) => AppPresenter::seriesCard($series));

        return $this->ok($paginator);
    }

    public function myListIds(Request $request)
    {
        $ids = $request->user()->favorites()->pluck('series.id')->map(fn ($id) => (int) $id)->values()->all();

        return $this->ok(['ids' => $ids]);
    }

    public function toggle(Request $request, $series)
    {
        $model = Series::where('status', 'active');
        $model = ctype_digit((string) $series) ? $model->where('id', (int) $series)->first() : $model->where('slug', $series)->first();
        if (! $model) {
            return $this->fail('Series not found.', 404);
        }

        $user = $request->user();
        $existing = Favorite::where('user_id', $user->id)->where('series_id', $model->id)->first();
        if ($existing) {
            $existing->delete();
        } else {
            Favorite::create(['user_id' => $user->id, 'series_id' => $model->id]);
        }

        return $this->ok(['is_favorited' => ! $existing]);
    }

    public function continueWatching(Request $request)
    {
        $rows = WatchHistory::where('user_id', $request->user()->id)
            ->with(['series' => fn ($query) => $query->withCount(['episodes as episodes_total']), 'episode'])
            ->orderByDesc('watched_at')
            ->get()
            ->unique('series_id')
            ->take(20)
            ->values();

        return $this->ok($rows->map(function (WatchHistory $row) {
            $series = $row->series;
            $duration = (int) $row->duration_ms;
            $position = (int) $row->progress_ms;

            return [
                'series' => [
                    'id' => $series->id,
                    'slug' => $series->slug,
                    'title' => $series->title,
                    'poster_url' => AppPresenter::url($series->poster),
                    'featured_image_url' => AppPresenter::url($series->featured_image) ?: AppPresenter::url($series->poster),
                    'is_premium' => (bool) $series->is_premium,
                    'episodes_total' => (int) ($series->episodes_total ?? $series->episodes()->count()),
                ],
                'episode_number' => (int) (optional($row->episode)->number ?? 1),
                'position_ms' => $position,
                'duration_ms' => $duration,
                'progress' => $duration > 0 ? round(min(1, $position / $duration), 3) : 0,
                'completed' => $duration > 0 && ($position / $duration) >= 0.95,
                'updated_at' => AppPresenter::iso($row->watched_at ?? $row->updated_at),
            ];
        })->all());
    }

    public function progress(Request $request)
    {
        $data = $request->validate([
            'series_id' => ['required', 'integer'],
            'episode_number' => ['required', 'integer'],
            'position_ms' => ['required', 'integer', 'min:0'],
            'duration_ms' => ['nullable', 'integer', 'min:0'],
        ]);
        $series = Series::find($data['series_id']);
        if (! $series) {
            return $this->fail('Series not found.', 404);
        }
        $episode = $series->episodes()->where('number', $data['episode_number'])->first();
        if (! $episode) {
            return $this->fail('Episode not found.', 404);
        }

        WatchHistory::updateOrCreate(
            ['user_id' => $request->user()->id, 'series_id' => $series->id],
            [
                'episode_id' => $episode->id,
                'progress_ms' => (int) $data['position_ms'],
                'duration_ms' => (int) ($data['duration_ms'] ?? 0),
                'watched_at' => now(),
            ]
        );

        return $this->ok();
    }

    public function clearContinueWatching(Request $request)
    {
        WatchHistory::where('user_id', $request->user()->id)->delete();

        return $this->ok();
    }

    public function destroyContinueWatching(Request $request, $series)
    {
        $query = WatchHistory::where('user_id', $request->user()->id);
        if (ctype_digit((string) $series)) {
            $query->where('series_id', (int) $series);
        } else {
            $seriesId = Series::where('slug', $series)->value('id');
            $query->where('series_id', (int) $seriesId);
        }
        $query->delete();

        return $this->ok();
    }
}
