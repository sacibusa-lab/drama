<?php

namespace App\Http\Controllers;

use App\Models\Episode;
use App\Models\EpisodeReport;
use App\Models\EpisodeUnlock;
use App\Models\Series;
use App\Models\SeriesLike;
use App\Models\WatchHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WatchController extends Controller
{
    private function streamUrl(Episode $episode, $user = null): string
    {
        if (!$episode->video_path) return '';
        $expires = time() + 7200;
        $path = $episode->video_path;
        $uid = $user?->id ?? 0;
        $sig = hash_hmac('sha256', $path . '|' . $expires . '|' . $uid, config('app.key'));
        return url('/video-stream') . '?' . http_build_query([
            'expires' => $expires, 'path' => $path, 'uid' => $uid, 'signature' => $sig,
        ]);
    }

    private function isLocked(Series $series, Episode $episode, $user, array $unlockIds): bool
    {
        if (!$series->is_premium) return false;
        if ($episode->number <= (int) $series->free_episodes) return false;
        if ($user && $user->isVip()) return false;
        if ($user && in_array($episode->id, $unlockIds, true)) return false;
        return true;
    }

    public function show(Request $request, string $slug)
    {
        $series = Series::where('slug', $slug)->where('status', 'active')->with('categories')->firstOrFail();
        $episodes = $series->episodes()->get();
        if ($episodes->isEmpty()) abort(404);

        $user = $request->user();
        $history = $user ? WatchHistory::where('user_id', $user->id)->where('series_id', $series->id)->first() : null;
        $resumeEp = 1;
        if ($history && $history->episode_id) {
            $resumeEp = $episodes->firstWhere('id', $history->episode_id)?->number ?? 1;
        }

        $maxEp = $episodes->max('number');
        $episodeNumber = (int) $request->query('episode', $resumeEp ?: 1);
        if ($episodeNumber < 1 || $episodeNumber > $maxEp) $episodeNumber = 1;
        $current = $episodes->firstWhere('number', $episodeNumber) ?? $episodes->first();
        $episodeNumber = $current->number;

        $unlockIds = $user ? EpisodeUnlock::where('user_id', $user->id)->pluck('episode_id')->all() : [];
        $lockedMap = [];
        $episodesMap = [];
        foreach ($episodes as $ep) {
            $locked = $this->isLocked($series, $ep, $user, $unlockIds);
            $lockedMap[$ep->id] = $locked;
            $videoUrl = '';
            if (!$locked) {
                $videoUrl = $ep->source_type === 'upload' ? $this->streamUrl($ep, $user) : ($ep->video_url ?? '');
            }
            $episodesMap[(string) $ep->number] = [
                'id' => $ep->id,
                'number' => $ep->number,
                'video_url' => $videoUrl,
                'embed_code' => $ep->source_type === 'embed' ? $ep->embed_code : null,
                'source_type' => $ep->source_type,
                'is_locked' => $locked,
                'page_url' => url('/watch/' . $series->slug . '?episode=' . $ep->number),
            ];
        }

        $currentLocked = $lockedMap[$current->id] ?? true;
        $currentVideoUrl = $currentLocked ? '' : ($episodesMap[(string) $episodeNumber]['video_url'] ?? '');
        $resumeMs = ($history && $history->episode_id == $current->id) ? (int) $history->progress_ms : 0;

        $episodePrice = (int) ($series->episode_price ?: setting('episode_unlock_cost', 20));
        $isVip = $user && $user->isVip();
        $adLimit = (int) setting('daily_ad_unlock_limit', 3);
        $adUsed = $user ? EpisodeUnlock::where('user_id', $user->id)->where('method', 'ad')->whereDate('created_at', today())->count() : 0;
        $adLeft = max(0, $adLimit - $adUsed);
        $vastVisible = setting_bool('web_vast_status', true) && trim((string) setting('web_vast_url', '')) !== '' && ads_visible_for_user($user);
        $allowAd = setting('episode_unlock_method', 'coins_ads') === 'coins_ads' && $adLimit > 0
            && setting_bool('web_ad_unlock_enabled', true) && $vastVisible;

        $similar = Series::where('status', 'active')->where('id', '!=', $series->id)->with('categories')->orderByDesc('id')->take(9)->get();

        $favorites = $user ? $user->favorites()->pluck('series.id')->all() : [];
        $likes = $user ? SeriesLike::where('user_id', $user->id)->where('series_id', $series->id)->exists() : false;

        // Count live view and episode start analytics
        try { $series->increment('views'); } catch (\Throwable $e) {}
        try { DB::table('episode_starts')->insert(['user_id' => $user?->id, 'series_id' => $series->id, 'episode_id' => $current->id, 'started_at' => now(), 'created_at' => now(), 'updated_at' => now()]); } catch (\Throwable $e) {}

        return view('public.watch', [
            'series' => $series,
            'episodes' => $episodes,
            'currentEpisode' => $current,
            'episodeNumber' => $episodeNumber,
            'episodesMap' => $episodesMap,
            'lockedMap' => $lockedMap,
            'currentLocked' => $currentLocked,
            'currentVideoUrl' => $currentVideoUrl,
            'resumeEp' => $resumeEp,
            'resumeMs' => $resumeMs,
            'episodePrice' => $episodePrice,
            'isVip' => $isVip,
            'adLeft' => $adLeft,
            'allowAd' => $allowAd,
            'similar' => $similar,
            'isFavorited' => in_array($series->id, $favorites, true),
            'isLiked' => $likes,
            'adMinSeconds' => max(5, (int) setting('web_ad_min_seconds', 15)),
            'vastConfig' => [
                'enabled' => $vastVisible,
                'url' => $vastVisible ? setting('web_vast_url', '') : '',
                'skipSeconds' => (int) setting('web_vast_skip_seconds', 5),
                'frequency' => (int) setting('web_vast_frequency', 2),
            ],
        ]);
    }

    public function stream(Request $request)
    {
        $expires = (int) $request->query('expires', 0);
        $path = (string) $request->query('path', '');
        $uid = (int) $request->query('uid', 0);
        $signature = (string) $request->query('signature', '');
        $expected = hash_hmac('sha256', $path . '|' . $expires . '|' . $uid, config('app.key'));
        if ($expires < time() || !hash_equals($expected, $signature)) {
            abort(403, 'Invalid or expired video link.');
        }
        $path = ltrim(str_replace('\\', '/', $path), '/');
        if (!str_starts_with($path, 'media/') || str_contains($path, '..')) abort(403);
        $full = media_storage_path($path);
        if (!is_file($full)) abort(404);
        return response()->file($full, [
            'Content-Type' => mime_content_type($full) ?: 'video/mp4',
            'Cache-Control' => 'public, max-age=3600',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }

    public function favorite(Request $request, Series $series)
    {
        if (!$request->user()) return response()->json(['status' => 'error', 'message' => 'Unauthenticated.'], 401);
        $existing = $request->user()->favorites()->where('series_id', $series->id)->first();
        if ($existing) {
            $request->user()->favorites()->detach($series->id);
            $favorited = false;
        } else {
            $request->user()->favorites()->attach($series->id);
            $favorited = true;
        }
        return response()->json(['status' => 'success', 'favorited' => $favorited]);
    }

    public function like(Request $request, Series $series)
    {
        if (!$request->user()) return response()->json(['status' => 'error', 'message' => 'Unauthenticated.'], 401);
        $existing = SeriesLike::where('user_id', $request->user()->id)->where('series_id', $series->id)->first();
        if ($existing) {
            $existing->delete();
            $series->decrement('likes');
            $liked = false;
        } else {
            SeriesLike::create(['user_id' => $request->user()->id, 'series_id' => $series->id]);
            $series->increment('likes');
            $liked = true;
        }
        return response()->json(['status' => 'success', 'liked' => $liked, 'likes' => $series->fresh()->likes]);
    }

    public function favoriteToggle(Request $request, Series $series)
    {
        return $this->favorite($request, $series);
    }

    public function watchProgress(Request $request)
    {
        $user = $request->user();
        if (!$user) return response()->json(['status' => 'error'], 401);
        $data = $request->validate([
            'series_id' => ['required', 'integer'],
            'episode_number' => ['required', 'integer'],
            'position_ms' => ['required', 'integer', 'min:0'],
            'duration_ms' => ['nullable', 'integer', 'min:0'],
        ]);
        $series = Series::find($data['series_id']);
        if (!$series) return response()->json(['status' => 'error'], 404);
        $episode = Episode::where('series_id', $series->id)->where('number', $data['episode_number'])->first();
        if (!$episode) return response()->json(['status' => 'error'], 404);
        WatchHistory::updateOrCreate(
            ['user_id' => $user->id, 'series_id' => $series->id],
            [
                'episode_id' => $episode->id,
                'progress_ms' => $data['position_ms'],
                'duration_ms' => $data['duration_ms'] ?? 0,
                'watched_at' => now(),
            ]
        );
        return response()->json(['status' => 'success']);
    }

    public function removeHistory(Request $request, Series $series)
    {
        if (!$request->user()) return response()->json(['status' => 'error'], 401);
        WatchHistory::where('user_id', $request->user()->id)->where('series_id', $series->id)->delete();
        return response()->json(['status' => 'success']);
    }

    public function report(Request $request, Episode $episode)
    {
        if (!$request->user()) return response()->json(['status' => 'error', 'message' => 'Please sign in to report this episode.'], 401);
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:100'],
            'details' => ['nullable', 'string', 'max:2000'],
        ]);
        $exists = EpisodeReport::where('user_id', $request->user()->id)->where('episode_id', $episode->id)->where('status', 'pending')->exists();
        if ($exists) {
            return response()->json(['status' => 'error', 'message' => 'You have already submitted a pending report for this episode. Please wait while our team reviews it.']);
        }
        EpisodeReport::create([
            'user_id' => $request->user()->id,
            'episode_id' => $episode->id,
            'series_id' => $episode->series_id,
            'reason' => $data['reason'],
            'details' => $data['details'] ?? null,
            'status' => 'pending',
        ]);
        return response()->json(['status' => 'success', 'message' => 'Report submitted successfully!']);
    }

    /**
     * Issues a one-time ticket for the rewarded "watch an ad to unlock" flow on the web player.
     */
    public function adTicket(Request $request, Episode $episode)
    {
        $user = $request->user();
        $series = $episode->series;
        $vastReady = setting_bool('web_vast_status', true) && trim((string) setting('web_vast_url', '')) !== '';
        if (! setting_bool('web_ad_unlock_enabled', true) || ! $vastReady || ! ads_visible_for_user($user)) {
            return response()->json(['status' => false, 'message' => 'Ad unlock is not available right now.'], 422);
        }

        $needsUnlock = $series
            && $series->is_premium
            && $episode->number > (int) $series->free_episodes
            && ! $user->isVip()
            && ! EpisodeUnlock::where('user_id', $user->id)->where('episode_id', $episode->id)->exists();
        if (! $needsUnlock) {
            return response()->json(['status' => false, 'message' => 'This episode does not need an unlock.'], 422);
        }

        $limit = (int) setting('daily_ad_unlock_limit', 3);
        $used = EpisodeUnlock::where('user_id', $user->id)->where('method', 'ad')->whereDate('created_at', today())->count();
        if ($limit <= 0 || $used >= $limit) {
            return response()->json(['status' => false, 'message' => 'Daily ad unlock limit reached. Please try again tomorrow.'], 422);
        }

        $ticket = Str::random(48);
        DB::table('ad_tickets')->insert([
            'ticket' => $ticket,
            'user_id' => $user->id,
            'type' => 'episode',
            'target_id' => $episode->id,
            'rewarded' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'status' => true,
            'ticket' => $ticket,
            'min_seconds' => max(5, (int) setting('web_ad_min_seconds', 15)),
            'vast_url' => (string) setting('web_vast_url', ''),
        ]);
    }

    public function unlock(Request $request, Episode $episode)
    {
        $user = $request->user();
        if (!$user) return redirect('/login');
        $series = $episode->series;
        $method = $request->input('method', 'coins');
        $redirect = redirect()->to(url('/watch/' . $series->slug . '?episode=' . $episode->number));

        if (EpisodeUnlock::where('user_id', $user->id)->where('episode_id', $episode->id)->exists() || $user->isVip() || $episode->number <= (int) $series->free_episodes) {
            return $redirect;
        }

        if ($method === 'vip') {
            if (!$user->isVip()) return $redirect->with('error', 'An active VIP membership is required to unlock this episode.');
            EpisodeUnlock::firstOrCreate(['user_id' => $user->id, 'episode_id' => $episode->id], ['method' => 'vip', 'coins_spent' => 0]);
            return $redirect;
        }

        if ($method === 'ad') {
            $limit = (int) setting('daily_ad_unlock_limit', 3);
            $used = EpisodeUnlock::where('user_id', $user->id)->where('method', 'ad')->whereDate('created_at', today())->count();
            if ($limit <= 0 || $used >= $limit) return $redirect->with('error', 'Daily ad unlock limit reached. Please try again tomorrow.');

            $minSeconds = max(5, (int) setting('web_ad_min_seconds', 15));
            $ticketCode = (string) $request->input('ticket', '');
            $ticket = $ticketCode === '' ? null : DB::table('ad_tickets')
                ->where('ticket', $ticketCode)
                ->where('user_id', $user->id)
                ->where('type', 'episode')
                ->where('target_id', $episode->id)
                ->where('rewarded', false)
                ->first();
            if (!$ticket) {
                return $redirect->with('error', 'Please watch the ad to unlock this episode.');
            }
            $issuedAt = \Illuminate\Support\Carbon::parse($ticket->created_at);
            if ($issuedAt->gt(now()->subSeconds($minSeconds)) || $issuedAt->lt(now()->subHours(2))) {
                return $redirect->with('error', 'The ad must be watched for the full time before unlocking. Please try again.');
            }
            DB::table('ad_tickets')->where('id', $ticket->id)->update(['rewarded' => true, 'rewarded_at' => now(), 'updated_at' => now()]);
            EpisodeUnlock::create(['user_id' => $user->id, 'episode_id' => $episode->id, 'method' => 'ad', 'coins_spent' => 0]);
            return $redirect->with('success', 'Episode unlocked!');
        }

        // coins
        $price = (int) ($series->episode_price ?: setting('episode_unlock_cost', 20));
        if ($user->coins < $price) return $redirect->with('error', 'Not enough coins. Please top up your wallet.');
        DB::transaction(function () use ($user, $episode, $price) {
            $fresh = \App\Models\User::lockForUpdate()->find($user->id);
            if ($fresh->coins >= $price) {
                $fresh->decrement('coins', $price);
                EpisodeUnlock::create(['user_id' => $fresh->id, 'episode_id' => $episode->id, 'method' => 'coins', 'coins_spent' => $price]);
            }
        });
        return $redirect->with('success', 'Episode unlocked successfully!');
    }
}
