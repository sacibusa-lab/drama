<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Episode;
use App\Models\EpisodeUnlock;
use App\Models\RewardTask;
use App\Models\RewardTaskCompletion;
use App\Models\User;
use App\Services\AdMobSsvVerifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdController extends ApiController
{
    /**
     * AdMob rewarded-ad server-side verification callback (called by Google, no app key).
     */
    public function ssv(Request $request, AdMobSsvVerifier $verifier)
    {
        if (! $verifier->verify($request)) {
            log_activity('webhook', 'AdMob SSV callback rejected (invalid signature).');
            return response('Invalid signature', 403);
        }

        $userId = (int) $request->query('user_id');
        $custom = (string) $request->query('custom_data', '');
        $user = $userId ? User::find($userId) : null;

        if ($user && $custom !== '') {
            $ticket = DB::table('ad_tickets')->where('ticket', $custom)->where('user_id', $user->id)->first();
            if ($ticket) {
                $this->rewardTicket($user, $ticket);
            } else {
                $data = json_decode($custom, true);
                if (is_array($data) && ! empty($data['episode_id'])) {
                    $this->grantEpisodeUnlock($user, (int) $data['episode_id']);
                }
            }
        }

        log_activity('webhook', 'AdMob SSV callback received.');

        return response('OK', 200);
    }

    private function rewardTicket(User $user, object $ticket): void
    {
        if ($ticket->rewarded) {
            return;
        }
        DB::table('ad_tickets')->where('id', $ticket->id)->update([
            'rewarded' => true,
            'rewarded_at' => now(),
            'updated_at' => now(),
        ]);

        if ($ticket->type === 'episode') {
            $this->grantEpisodeUnlock($user, (int) $ticket->target_id);
            return;
        }

        if ($ticket->type === 'task') {
            $task = RewardTask::find($ticket->target_id);
            if (! $task || ! $task->is_active) {
                return;
            }
            $done = RewardTaskCompletion::where('user_id', $user->id)
                ->where('reward_task_id', $task->id)
                ->whereDate('created_at', today())
                ->exists();
            if ($done) {
                return;
            }
            RewardTaskCompletion::create(['user_id' => $user->id, 'reward_task_id' => $task->id]);
            $user->increment('coins', (int) $task->reward_coins);
            log_activity('reward', 'Reward task "'.$task->title.'" completed via rewarded ad.', $user);
        }
    }

    private function grantEpisodeUnlock(User $user, int $episodeId): void
    {
        $episode = Episode::with('series')->find($episodeId);
        if (! $episode) {
            return;
        }
        $series = $episode->series;
        if ($series && $series->is_premium && $episode->number > (int) $series->free_episodes) {
            $limit = (int) setting('daily_ad_unlock_limit', 3);
            $used = EpisodeUnlock::where('user_id', $user->id)
                ->where('method', 'ad')
                ->whereDate('created_at', today())
                ->count();
            if ($limit > 0 && $used >= $limit) {
                log_activity('webhook', 'AdMob SSV unlock ignored: daily ad unlock limit reached.', $user);
                return;
            }
        }
        if (EpisodeUnlock::where('user_id', $user->id)->where('episode_id', $episode->id)->exists()) {
            return;
        }
        EpisodeUnlock::create(['user_id' => $user->id, 'episode_id' => $episode->id, 'method' => 'ad', 'coins_spent' => 0]);
        log_activity('unlock', 'Episode '.$episode->number.' unlocked via rewarded ad (AdMob SSV).', $user);
    }
}
