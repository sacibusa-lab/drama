<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class EarnRewardsTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(int $coins = 0): User
    {
        $user = new User();
        $user->name = 'Rewards User';
        $user->username = 'rewards_' . Str::lower(Str::random(6));
        $user->email = 'rewards_' . Str::lower(Str::random(8)) . '@example.com';
        $user->password = 'secret-password';
        $user->uid = 'DR-' . Str::upper(Str::random(6));
        $user->role = 'user';
        $user->coins = $coins;
        $user->referral_code = $user->uid;
        $user->save();

        return $user;
    }

    public function test_earn_rewards_page_renders_reward_center_content(): void
    {
        $this->actingAs($this->makeUser(120))
            ->get('/earn-rewards')
            ->assertOk()
            ->assertSee('Reward Center')
            ->assertSee('Claim daily check-in rewards, complete quests, and earn free coins.', false)
            ->assertSee('MY COINS BALANCE')
            ->assertSee('ACTIVE STREAK')
            ->assertSee('TODAY&#039;S REWARD', false)
            ->assertSee('7-Day Check-in Schedule')
            ->assertSee('Resets every 7 days')
            ->assertSee('Claim Today’s Reward (+10)', false)
            ->assertSee('No active tasks right now')
            ->assertSee('You’re all caught up! Check back tomorrow or check in daily to keep your streak.', false);
    }

    public function test_claiming_checkin_credits_coins_and_shows_claimed_state(): void
    {
        $user = $this->makeUser(0);

        $this->actingAs($user)
            ->post('/rewards/checkin', ['platform' => 'web'])
            ->assertRedirect();

        $this->assertSame(10, (int) $user->fresh()->coins);

        $this->actingAs($user->fresh())
            ->get('/earn-rewards')
            ->assertOk()
            ->assertSee('Claimed today')
            ->assertSee('Already claimed today.')
            ->assertSee('Come back tomorrow for more rewards')
            ->assertDontSee('Claim Today’s Reward (+10)', false);
    }
}
