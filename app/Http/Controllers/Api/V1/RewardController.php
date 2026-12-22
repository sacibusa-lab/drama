<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Checkin;
use App\Models\RewardTask;
use App\Models\RewardTaskCompletion;
use App\Support\ApiPresenter;
use Illuminate\Http\Request;

class RewardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $platform = $request->query('platform') === 'ios' ? 'ios' : 'android';

        $todayCheckin = Checkin::where('user_id', $user->id)->whereDate('checked_on', today())->first();
        $lastCheckin = Checkin::where('user_id', $user->id)->orderByDesc('checked_on')->first();
        $streak = 0;
        if ($lastCheckin) {
            $streak = (int) $lastCheckin->day;
            if (! $todayCheckin && ! $lastCheckin->checked_on->isToday() && ! $lastCheckin->checked_on->isYesterday()) {
                $streak = 0;
            }
        }
        $schedule = [];
        for ($i = 1; $i <= 7; $i++) $schedule[] = ['day' => $i, 'coins' => (int) setting('reward_day_' . $i, $i * 10)];
        $nextDay = $todayCheckin ? min(7, $todayCheckin->day + 1) : ($streak >= 7 ? 1 : $streak + 1);

        $tasks = RewardTask::where('platform', $platform)->where('is_active', true)
            ->orderBy('sort_order')->orderBy('id')->get()
            ->map(function (RewardTask $task) use ($user) {
                $doneToday = RewardTaskCompletion::where('user_id', $user->id)
                    ->where('reward_task_id', $task->id)->whereDate('created_at', today())->exists();
                return [
                    'id' => $task->id,
                    'title' => $task->title,
                    'type' => $task->type,
                    'reward_coins' => (int) $task->reward_coins,
                    'target_url' => $task->target_url,
                    'completed_today' => $doneToday,
                ];
            })->values();

        return response()->json([
            'status' => true,
            'data' => [
                'coins' => (int) $user->coins,
                'checked_in_today' => (bool) $todayCheckin,
                'streak' => $streak,
                'next_day' => $nextDay,
                'next_reward' => (int) setting('reward_day_' . $nextDay, $nextDay * 10),
                'schedule' => $schedule,
                'tasks' => $tasks,
                'referral_code' => $user->referral_code ?: $user->uid,
                'invite_inviter_coins' => (int) setting('invite_inviter_coins', 50),
                'invite_invitee_coins' => (int) setting('invite_invitee_coins', 30),
                'friends_joined' => \App\Models\Referral::where('inviter_id', $user->id)->count(),
            ],
        ]);
    }

    public function checkin(Request $request)
    {
        $user = $request->user();
        if (Checkin::where('user_id', $user->id)->whereDate('checked_on', today())->exists()) {
            return response()->json(['status' => false, 'message' => "You have already claimed today's reward."], 422);
        }
        $last = Checkin::where('user_id', $user->id)->orderByDesc('checked_on')->first();
        $day = 1;
        if ($last && $last->checked_on->isYesterday()) $day = $last->day >= 7 ? 1 : $last->day + 1;
        $coins = (int) setting('reward_day_' . $day, $day * 10);
        Checkin::create(['user_id' => $user->id, 'checked_on' => today(), 'day' => $day, 'coins' => $coins]);
        $user->increment('coins', $coins);

        return response()->json([
            'status' => true,
            'message' => "You claimed +{$coins} coins!",
            'data' => ['day' => $day, 'coins' => $coins, 'balance' => (int) $user->fresh()->coins],
        ]);
    }

    public function completeTask(Request $request, RewardTask $task)
    {
        $user = $request->user();
        if (! $task->is_active) {
            return response()->json(['status' => false, 'message' => 'Task not found.'], 404);
        }
        $done = RewardTaskCompletion::where('user_id', $user->id)->where('reward_task_id', $task->id)
            ->whereDate('created_at', today())->exists();
        if ($done) {
            return response()->json(['status' => false, 'message' => 'Task already completed today.'], 422);
        }
        RewardTaskCompletion::create(['user_id' => $user->id, 'reward_task_id' => $task->id]);
        $user->increment('coins', (int) $task->reward_coins);

        return response()->json([
            'status' => true,
            'message' => 'You earned +' . $task->reward_coins . ' coins!',
            'data' => ['coins' => (int) $task->reward_coins, 'balance' => (int) $user->fresh()->coins],
        ]);
    }
}
