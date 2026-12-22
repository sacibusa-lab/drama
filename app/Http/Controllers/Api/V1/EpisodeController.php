<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Episode;
use App\Models\EpisodeReport;
use App\Models\EpisodeUnlock;
use App\Support\AppPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EpisodeController extends ApiController
{
    public function unlock(Request $request, $episode)
    {
        $data = $request->validate(['method' => ['nullable', 'in:coins,ad']]);
        $user = $request->user();
        $episode = Episode::with('series')->findOrFail($episode);
        $series = $episode->series;

        $method = $data['method'] ?? 'coins';
        $unlockIds = AppPresenter::unlockedEpisodeIds($user);
        $isFree = ! $series->is_premium || $episode->number <= (int) $series->free_episodes;
        if ($isFree || $user->isVip() || in_array($episode->id, $unlockIds, true)) {
            if ($method === 'ad' && $this->verifiedAdTicket($request, $episode)) {
                return $this->ok(['episode_id' => $episode->id, 'unlock_method' => 'ad'], 'Episode unlocked successfully.');
            }
            return $this->ok(null, 'Already unlocked.');
        }

        if ($method === 'coins') {
            $cost = (int) ($series->episode_price > 0 ? $series->episode_price : setting('episode_unlock_cost', 20));
            if ((int) $user->coins < $cost) {
                return $this->fail('Insufficient coins.', 422);
            }
            DB::transaction(function () use ($user, $episode, $cost) {
                $user->decrement('coins', $cost);
                EpisodeUnlock::create([
                    'user_id' => $user->id,
                    'episode_id' => $episode->id,
                    'method' => 'coins',
                    'coins_spent' => $cost,
                ]);
            });
            log_activity('unlock', 'Episode '.$episode->number.' of '.$series->title.' unlocked with coins.', $user);

            return $this->ok(['episode_id' => $episode->id, 'unlock_method' => 'coins'], 'Episode unlocked successfully.');
        }

        $limit = (int) setting('daily_ad_unlock_limit', 3);
        $used = EpisodeUnlock::where('user_id', $user->id)
            ->where('method', 'ad')
            ->whereDate('created_at', today())
            ->count();
        if ($limit > 0 && $used >= $limit) {
            return $this->fail('Daily ad limit reached.', 422);
        }

        if (setting_bool('ad_ssv_required', false) && ! $this->verifiedAdTicket($request, $episode)) {
            return $this->fail('Ad reward not verified.', 422);
        }

        EpisodeUnlock::create([
            'user_id' => $user->id,
            'episode_id' => $episode->id,
            'method' => 'ad',
            'coins_spent' => 0,
        ]);
        log_activity('unlock', 'Episode '.$episode->number.' of '.$series->title.' unlocked with a rewarded ad.', $user);

        return $this->ok(['episode_id' => $episode->id, 'unlock_method' => 'ad'], 'Episode unlocked successfully.');
    }

    private function verifiedAdTicket(Request $request, Episode $episode): bool
    {
        $ticket = (string) $request->input('ticket', '');
        if ($ticket === '') {
            return false;
        }
        $row = DB::table('ad_tickets')
            ->where('ticket', $ticket)
            ->where('user_id', $request->user()->id)
            ->where('type', 'episode')
            ->where('target_id', $episode->id)
            ->first();

        return $row && $row->rewarded;
    }

    public function report(Request $request, $episode)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:190'],
            'details' => ['nullable', 'string', 'max:2000'],
        ]);
        $user = $request->user();
        $episode = Episode::with('series')->findOrFail($episode);

        $pending = EpisodeReport::where('user_id', $user->id)
            ->where('episode_id', $episode->id)
            ->where('status', 'pending')
            ->exists();
        if ($pending) {
            return $this->fail('You have already submitted a pending report for this episode. Please wait while our team reviews it.', 422);
        }

        $report = EpisodeReport::create([
            'user_id' => $user->id,
            'episode_id' => $episode->id,
            'series_id' => $episode->series_id,
            'reason' => $data['reason'],
            'details' => $data['details'] ?? null,
            'status' => 'pending',
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Report successfully submitted. Thank you for your feedback.',
            'data' => [
                'episode_id' => $episode->id,
                'user_id' => $user->id,
                'reason' => $report->reason,
                'details' => $report->details,
                'status' => $report->status,
                'updated_at' => $report->updated_at?->toJSON(),
                'created_at' => $report->created_at?->toJSON(),
                'id' => $report->id,
            ],
        ], 201);
    }
}
