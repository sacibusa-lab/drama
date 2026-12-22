<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Episode;
use App\Models\EpisodeReport;
use App\Models\EpisodeUnlock;
use App\Models\Series;
use App\Models\User;
use App\Models\WatchHistory;
use App\Support\ApiPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EpisodeController extends Controller
{
    public function show(Request $request, Episode $episode)
    {
        $series = $episode->series;
        if (! $series || $series->status !== 'active' || ! $episode->is_active) {
            return response()->json(['status' => false, 'message' => 'Episode not found.'], 404);
        }
        $user = $request->user('sanctum');
        $unlockIds = $user ? EpisodeUnlock::where('user_id', $user->id)->pluck('episode_id')->all() : [];
        $locked = episode_is_locked($series, $episode, $user, $unlockIds);

        $data = ApiPresenter::episode($episode, $locked, $user);
        $data['series'] = ApiPresenter::seriesCard($series->load('categories')->loadCount('episodes'));
        $data['unlock_price'] = (int) ($series->episode_price ?: setting('episode_unlock_cost', 20));
        $data['coins'] = $user ? (int) $user->coins : null;
        $data['vip'] = $user ? $user->isVip() : false;

        return response()->json(['status' => true, 'data' => $data]);
    }

    public function unlock(Request $request, Episode $episode)
    {
        $user = $request->user();
        $series = $episode->series;
        $method = (string) $request->input('method', 'coins');

        if (EpisodeUnlock::where('user_id', $user->id)->where('episode_id', $episode->id)->exists()
            || $user->isVip()
            || $episode->number <= (int) $series->free_episodes) {
            return response()->json([
                'status' => true,
                'message' => 'Episode is already unlocked.',
                'data' => $this->unlockedPayload($episode, $user->fresh()),
            ]);
        }

        if ($method === 'vip') {
            return response()->json(['status' => false, 'message' => 'An active VIP membership is required to unlock this episode.'], 422);
        }

        if ($method === 'ad') {
            $limit = (int) setting('daily_ad_unlock_limit', 3);
            $used = EpisodeUnlock::where('user_id', $user->id)->where('method', 'ad')->whereDate('created_at', today())->count();
            if ($limit <= 0 || $used >= $limit) {
                return response()->json(['status' => false, 'message' => 'Daily ad unlock limit reached. Please try again tomorrow.'], 422);
            }
            EpisodeUnlock::create(['user_id' => $user->id, 'episode_id' => $episode->id, 'method' => 'ad', 'coins_spent' => 0]);
            log_activity('unlock', 'Episode ' . $episode->number . ' unlocked via rewarded ad.', $user);
            return response()->json([
                'status' => true,
                'message' => 'Episode unlocked successfully!',
                'data' => $this->unlockedPayload($episode, $user->fresh()),
            ]);
        }

        $price = (int) ($series->episode_price ?: setting('episode_unlock_cost', 20));
        if ($user->coins < $price) {
            return response()->json(['status' => false, 'message' => 'Not enough coins. Please top up your wallet.'], 422);
        }

        DB::transaction(function () use ($user, $episode, $price) {
            $fresh = User::lockForUpdate()->find($user->id);
            if ($fresh->coins >= $price) {
                $fresh->decrement('coins', $price);
                EpisodeUnlock::create(['user_id' => $fresh->id, 'episode_id' => $episode->id, 'method' => 'coins', 'coins_spent' => $price]);
            }
        });

        log_activity('unlock', 'Episode ' . $episode->number . ' unlocked with ' . $price . ' coins.', $user);

        return response()->json([
            'status' => true,
            'message' => 'Episode unlocked successfully!',
            'data' => $this->unlockedPayload($episode, $user->fresh()),
        ]);
    }

    public function start(Request $request, Episode $episode)
    {
        $user = $request->user();
        if ($episode->series && $episode->is_active) {
            DB::table('episode_starts')->insert([
                'user_id' => $user->id,
                'series_id' => $episode->series_id,
                'episode_id' => $episode->id,
                'started_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        return response()->json(['status' => true]);
    }

    public function progress(Request $request, Episode $episode)
    {
        $user = $request->user();
        $data = $request->validate([
            'progress_ms' => ['required', 'integer', 'min:0'],
            'duration_ms' => ['nullable', 'integer', 'min:0'],
        ]);

        $history = WatchHistory::firstOrNew(['user_id' => $user->id, 'series_id' => $episode->series_id]);
        $history->episode_id = $episode->id;
        $history->progress_ms = (int) $data['progress_ms'];
        $history->duration_ms = (int) ($data['duration_ms'] ?? $history->duration_ms ?? 0);
        $history->watched_at = now();
        $history->save();

        return response()->json(['status' => true, 'message' => 'Progress saved.']);
    }

    public function report(Request $request, Episode $episode)
    {
        $user = $request->user();
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:120'],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);
        $report = EpisodeReport::create([
            'user_id' => $user->id,
            'episode_id' => $episode->id,
            'series_id' => $episode->series_id,
            'reason' => $data['reason'],
            'details' => $data['details'] ?? null,
            'status' => 'pending',
        ]);
        log_activity('report', 'Reported episode ' . $episode->number . ': ' . $data['reason'], $user);

        return response()->json(['status' => true, 'message' => 'Report submitted successfully. Thank you for letting us know.', 'id' => $report->id]);
    }

    private function unlockedPayload(Episode $episode, ?User $user): array
    {
        $data = ApiPresenter::episode($episode, false, $user);
        $data['coins'] = $user ? (int) $user->coins : null;
        return $data;
    }
}
