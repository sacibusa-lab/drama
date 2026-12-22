<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Checkin;
use App\Models\Episode;
use App\Models\Referral;
use App\Models\RewardTask;
use App\Models\RewardTaskCompletion;
use App\Models\User;
use App\Support\AppPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RewardController extends ApiController
{
    public function config(Request $request)
    {
        $user = $request->user();
        $platform = $this->platform($request);

        $tasks = RewardTask::where('platform', $platform)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $state = AppPresenter::checkinState($user);
        $schedule = AppPresenter::checkinSchedule();
        $checkinCoins = $state['claimed_today'] ? 0 : (int) ($schedule[$state['day'] - 1] ?? 0);

        return $this->ok([
            'platform' => $platform,
            'enabled' => setting_bool('rewards_enabled', true),
            'checkin_schedule' => $schedule,
            'tasks' => $tasks->map(fn (RewardTask $task) => [
                'id' => $task->id,
                'platform' => $task->platform,
                'title' => $task->title,
                'type' => $task->type,
                'target_url' => $task->target_url,
                'reward_coins' => (int) $task->reward_coins,
                'sort_order' => (int) $task->sort_order,
                'is_active' => (bool) $task->is_active,
            ])->values()->all(),
            'available_coins' => (int) $tasks->sum('reward_coins') + $checkinCoins,
            'checkin' => $state,
            'server_date' => today()->toDateString(),
        ]);
    }

    public function checkin(Request $request)
    {
        $user = $request->user();
        if ($denied = $this->verifiedOrFail($user)) {
            return $denied;
        }

        if (Checkin::where('user_id', $user->id)->whereDate('checked_on', today())->exists()) {
            return $this->fail("You have already claimed today's reward.", 422);
        }

        $last = Checkin::where('user_id', $user->id)->orderByDesc('checked_on')->first();
        $day = 1;
        if ($last && Carbon::parse($last->checked_on)->isYesterday()) {
            $day = $last->day >= 7 ? 1 : ((int) $last->day + 1);
        }

        $coins = (int) setting('reward_day_'.$day, $day * 10);
        Checkin::create(['user_id' => $user->id, 'checked_on' => today(), 'day' => $day, 'coins' => $coins]);
        $user->increment('coins', $coins);
        log_activity('reward', 'Daily check-in day '.$day.' claimed (+'.$coins.' coins).', $user);

        return $this->ok([
            'day' => $day,
            'coins' => $coins,
            'streak' => $day,
            'coins_balance' => (int) $user->fresh()->coins,
        ], 'Check-in claimed');
    }

    public function claimTask(Request $request, $task)
    {
        $user = $request->user();
        if ($denied = $this->verifiedOrFail($user)) {
            return $denied;
        }

        $task = RewardTask::where('is_active', true)->find($task);
        if (! $task) {
            return $this->fail('Task not found.', 404);
        }

        $done = RewardTaskCompletion::where('user_id', $user->id)
            ->where('reward_task_id', $task->id)
            ->whereDate('created_at', today())
            ->exists();
        if ($done) {
            return $this->fail('Already claimed today.', 422);
        }

        RewardTaskCompletion::create(['user_id' => $user->id, 'reward_task_id' => $task->id]);
        $user->increment('coins', (int) $task->reward_coins);
        log_activity('reward', 'Reward task "'.$task->title.'" claimed (+'.$task->reward_coins.' coins).', $user);

        return $this->ok([
            'task_id' => $task->id,
            'coins' => (int) $task->reward_coins,
            'coins_balance' => (int) $user->fresh()->coins,
        ], 'Task reward claimed');
    }

    public function referral(Request $request)
    {
        $user = $request->user();
        $enabled = setting_bool('invite_enabled', true);
        $redeemDays = (int) setting('invite_redeem_days', 7);
        $redeemed = Referral::where('invitee_id', $user->id)->exists();
        $redeemUntil = $user->created_at ? $user->created_at->copy()->addDays($redeemDays) : null;

        return response()->json(['data' => [
            'enabled' => $enabled,
            'code' => $user->referral_code ?: $user->uid,
            'inviter_coins' => (int) setting('invite_inviter_coins', 50),
            'invitee_coins' => (int) setting('invite_invitee_coins', 30),
            'invited_count' => Referral::where('inviter_id', $user->id)->count(),
            'earned_coins' => (int) Referral::where('inviter_id', $user->id)->sum('inviter_coins'),
            'redeemed' => $redeemed,
            'can_redeem' => $enabled && ! $redeemed && $redeemUntil && $redeemUntil->isFuture(),
            'redeem_until' => AppPresenter::iso($redeemUntil),
            'share_url' => (string) config('app.url'),
        ]]);
    }

    public function redeem(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:60']]);
        $user = $request->user();
        if ($denied = $this->verifiedOrFail($user)) {
            return $denied;
        }
        if (! setting_bool('invite_enabled', true)) {
            return $this->fail('Referral program is disabled.', 403);
        }
        if (Referral::where('invitee_id', $user->id)->exists()) {
            return $this->fail('You have already redeemed a referral code.', 422);
        }

        $code = strtoupper(trim($data['code']));
        $inviter = User::where('referral_code', $code)->orWhere('uid', $code)->first();
        if (! $inviter || $inviter->id === $user->id) {
            return $this->fail('Invalid referral code.', 422);
        }

        $inviterCoins = (int) setting('invite_inviter_coins', 50);
        $inviteeCoins = (int) setting('invite_invitee_coins', 30);

        DB::transaction(function () use ($user, $inviter, $code, $inviterCoins, $inviteeCoins) {
            Referral::create([
                'inviter_id' => $inviter->id,
                'invitee_id' => $user->id,
                'code' => $code,
                'inviter_coins' => $inviterCoins,
                'invitee_coins' => $inviteeCoins,
            ]);
            $inviter->increment('coins', $inviterCoins);
            $user->increment('coins', $inviteeCoins);
            $user->referred_by = $inviter->uid;
            $user->save();
        });
        log_activity('referral', 'Referral code '.$code.' redeemed.', $user);

        return $this->ok([
            'coins' => $inviteeCoins,
            'coins_balance' => (int) $user->fresh()->coins,
        ], 'Referral code redeemed successfully.');
    }

    public function adTicket(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'in:episode,task'],
            'id' => ['required', 'integer'],
        ]);
        $user = $request->user();

        $exists = $data['type'] === 'episode'
            ? Episode::whereKey($data['id'])->exists()
            : RewardTask::whereKey($data['id'])->exists();
        if (! $exists) {
            return $this->fail('Not found.', 404);
        }

        $ticket = Str::random(48);
        DB::table('ad_tickets')->insert([
            'ticket' => $ticket,
            'user_id' => $user->id,
            'type' => $data['type'],
            'target_id' => $data['id'],
            'rewarded' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $this->ok([
            'ticket' => $ticket,
            'user_id' => (string) $user->id,
            'required' => setting_bool('ad_ssv_required', false),
        ]);
    }
}
