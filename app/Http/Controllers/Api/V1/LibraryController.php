<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
use App\Models\Series;
use App\Models\SeriesLike;
use App\Models\WatchHistory;
use App\Support\ApiPresenter;
use Illuminate\Http\Request;

class LibraryController extends Controller
{
    public function myList(Request $request)
    {
        $user = $request->user();
        $items = Favorite::where('user_id', $user->id)
            ->with(['series' => fn ($q) => $q->with('categories')->withCount('episodes')])
            ->latest('id')->get()
            ->filter(fn (Favorite $f) => $f->series)
            ->map(fn (Favorite $f) => ApiPresenter::seriesCard($f->series))->values();

        return response()->json(['status' => true, 'data' => $items]);
    }

    public function toggleFavorite(Request $request, Series $series)
    {
        $user = $request->user();
        $existing = Favorite::where('user_id', $user->id)->where('series_id', $series->id)->first();
        if ($existing) {
            $existing->delete();
            $isFavorite = false;
        } else {
            Favorite::create(['user_id' => $user->id, 'series_id' => $series->id]);
            $isFavorite = true;
        }

        return response()->json([
            'status' => true,
            'message' => $isFavorite ? 'Added to My List.' : 'Removed from My List.',
            'is_favorite' => $isFavorite,
        ]);
    }

    public function toggleLike(Request $request, Series $series)
    {
        $user = $request->user();
        $existing = SeriesLike::where('user_id', $user->id)->where('series_id', $series->id)->first();
        if ($existing) {
            $existing->delete();
            $series->decrement('likes', min((int) $series->likes, 1));
            $liked = false;
        } else {
            SeriesLike::create(['user_id' => $user->id, 'series_id' => $series->id]);
            $series->increment('likes');
            $liked = true;
        }

        return response()->json([
            'status' => true,
            'liked' => $liked,
            'likes' => (int) $series->fresh()->likes,
        ]);
    }

    public function history(Request $request)
    {
        $user = $request->user();
        $items = WatchHistory::where('user_id', $user->id)
            ->with(['series' => fn ($q) => $q->with('categories')->withCount('episodes'), 'episode'])
            ->orderByDesc('watched_at')->get()
            ->filter(fn (WatchHistory $h) => $h->series)
            ->map(fn (WatchHistory $h) => [
                'series' => ApiPresenter::seriesCard($h->series),
                'episode_id' => $h->episode_id,
                'episode_number' => (int) ($h->episode?->number ?? 1),
                'progress_ms' => (int) $h->progress_ms,
                'duration_ms' => (int) $h->duration_ms,
                'watched_at' => $h->watched_at?->toIso8601String(),
            ])->values();

        return response()->json(['status' => true, 'data' => $items]);
    }

    public function removeHistory(Request $request, Series $series)
    {
        $user = $request->user();
        WatchHistory::where('user_id', $user->id)->where('series_id', $series->id)->delete();
        return response()->json(['status' => true, 'message' => 'Removed from watch history.']);
    }
}
