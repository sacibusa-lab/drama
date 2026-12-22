<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdPlacementsPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->name = 'Ads Admin';
        $admin->username = 'ads_admin';
        $admin->email = 'ads_admin@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-ADSADM1';
        $admin->role = 'super_admin';
        $admin->referral_code = 'DR-ADSADM1';
        $admin->save();

        return $admin;
    }

    public function test_page_renders_the_demo_ad_placement_cards(): void
    {
        $html = $this->actingAs($this->makeAdmin())->get('/payments/ad-placements')->assertOk()->getContent();

        $this->assertStringContainsString('Ad Placements', $html);
        $this->assertStringContainsString('Decide where the mobile app shows ads, which format and network each place uses, and how often.', $html);
        $this->assertStringContainsString('href="' . url('/settings') . '">Settings &rarr; Ads</a>', $html);
        $this->assertStringContainsString('Limits for all full-screen ads', $html);
        $this->assertStringContainsString('Minimum gap between two ads (seconds)', $html);
        $this->assertStringContainsString('Maximum per viewer per day (0 = no limit)', $html);
        $this->assertStringContainsString('No ads for new users during (minutes)', $html);

        foreach ([
            'Home — bottom banner',
            'My List — bottom banner',
            'Search — bottom banner',
            'Player — before an episode',
            'Player — between episodes',
            'Player — when leaving',
            'Reels — while swiping',
            'Unlock an episode by watching an ad',
            'Rewards — &quot;watch an ad&quot; tasks',
        ] as $title) {
            $this->assertStringContainsString($title, $html);
        }

        $this->assertStringContainsString('>Banner</span>', $html);
        $this->assertStringContainsString('>Full-screen</span>', $html);
        $this->assertStringContainsString('>Rewarded</span>', $html);
        $this->assertStringContainsString('<option value="auto" selected>Automatic</option>', $html);
        $this->assertStringContainsString('<option value="levelplay" >LevelPlay (ironSource)</option>', $html);
        $this->assertStringContainsString('Save placements', $html);

        // Demo defaults: home banner on, my list / search / between episodes off
        $this->assertStringContainsString('name="placements[home_banner][enabled]" value="1" class="rounded w-5 h-5" checked>', $html);
        $this->assertStringContainsString('name="placements[my_list_banner][enabled]" value="1" class="rounded w-5 h-5" >', $html);
        $this->assertStringContainsString('name="placements[watch_between_episodes][enabled]" value="1" class="rounded w-5 h-5" >', $html);
        // Rewarded placements have no VIP checkbox
        $this->assertStringNotContainsString('placements[unlock_episode][hide_for_vip]', $html);
        $this->assertStringNotContainsString('placements[rewards_task][hide_for_vip]', $html);

        // Format select only on the two video placements, with per-placement option order
        $this->assertStringContainsString('<option value="vast" selected>VAST video in the player</option>', $html);
        $this->assertStringContainsString('<option value="interstitial" selected>Interstitial (full-screen)</option>', $html);
        $this->assertStringContainsString('for="f_watch_preroll"', $html);
        $this->assertStringNotContainsString('for="f_watch_exit"', $html);
        $this->assertStringNotContainsString('for="f_reels_swipe"', $html);

        // Helper texts for counters
        $this->assertStringContainsString('>times the player is closed</p>', $html);
        $this->assertStringContainsString('>times of each app session</p>', $html);
        $this->assertStringContainsString('>swipes of each app session</p>', $html);
    }

    public function test_saving_placements_stores_booleans_networks_formats_and_counters(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->from('/payments/ad-placements')
            ->put('/payments/ad-placements', [
                'global' => ['cooldown_seconds' => 90, 'max_per_day' => 10, 'new_user_grace_minutes' => 30],
                'placements' => [
                    'home_banner' => ['enabled' => '1', 'hide_for_vip' => '1', 'network' => 'levelplay'],
                    'my_list_banner' => ['network' => 'automatic'],
                    'watch_preroll' => ['enabled' => '1', 'hide_for_vip' => '1', 'format' => 'interstitial', 'network' => 'admob', 'every' => 4, 'start_after' => 2],
                    'watch_between_episodes' => ['enabled' => '1', 'format' => 'vast', 'network' => 'applovin', 'every' => 5, 'start_after' => 1],
                    'unlock_episode' => ['enabled' => '1', 'network' => 'unity'],
                ],
            ])
            ->assertRedirect('/payments/ad-placements')
            ->assertSessionHas('success');

        $config = json_decode(setting('ad_placements'), true);

        $this->assertSame(['cooldown_seconds' => 90, 'max_per_day' => 10, 'new_user_grace_minutes' => 30], $config['global']);
        $this->assertSame(['enabled' => true, 'hide_for_vip' => true, 'network' => 'levelplay'], $config['placements']['home_banner']);
        $this->assertSame(['enabled' => false, 'hide_for_vip' => false, 'network' => 'auto'], $config['placements']['my_list_banner']);
        $this->assertSame(['enabled' => true, 'hide_for_vip' => true, 'format' => 'interstitial', 'network' => 'admob', 'every' => 4, 'start_after' => 2], $config['placements']['watch_preroll']);
        $this->assertSame(['enabled' => true, 'hide_for_vip' => false, 'format' => 'vast', 'network' => 'applovin', 'every' => 5, 'start_after' => 1], $config['placements']['watch_between_episodes']);
        $this->assertSame(['enabled' => true, 'network' => 'unity'], $config['placements']['unlock_episode']);
        $this->assertSame(['enabled' => false, 'network' => 'auto'], $config['placements']['rewards_task']);
        $this->assertDatabaseHas('activity_logs', ['event' => 'update', 'description' => 'Updated ad placements.']);
    }

    public function test_legacy_network_values_are_normalised_when_rendered(): void
    {
        setting_put('ad_placements', json_encode([
            'global' => ['cooldown_seconds' => 60, 'max_per_day' => 20, 'new_user_grace_minutes' => 0],
            'placements' => [
                'home_banner' => ['enabled' => true, 'hide_for_vip' => true, 'network' => 'automatic'],
                'watch_preroll' => ['enabled' => true, 'hide_for_vip' => true, 'format' => 'vast', 'network' => 'ironsource', 'every' => 1, 'start_after' => 0],
            ],
        ]));

        $html = $this->actingAs($this->makeAdmin())->get('/payments/ad-placements')->assertOk()->getContent();

        $this->assertStringContainsString('id="n_home_banner" name="placements[home_banner][network]"', $html);
        $this->assertMatchesRegularExpression('/id="n_home_banner"[^>]*>\s*<option value="auto" selected>Automatic<\/option>/', $html);
        $this->assertMatchesRegularExpression('/id="n_watch_preroll"[^>]*>.*?<option value="levelplay" selected>LevelPlay \(ironSource\)<\/option>/s', $html);
    }
}
