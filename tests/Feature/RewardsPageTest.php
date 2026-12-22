<?php

namespace Tests\Feature;

use App\Models\RewardTask;
use App\Models\User;
use App\Support\SettingStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RewardsPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->name = 'Rewards Admin';
        $admin->username = 'rewards_admin_' . Str::lower(Str::random(5));
        $admin->email = 'rewards_admin_' . Str::lower(Str::random(6)) . '@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-' . Str::upper(Str::random(6));
        $admin->role = 'super_admin';
        $admin->referral_code = $admin->uid;
        $admin->save();

        return $admin;
    }

    private function seedTasks(): array
    {
        $ad = RewardTask::create([
            'platform' => 'android',
            'title' => 'Task 1',
            'type' => 'ad',
            'reward_coins' => 20,
            'is_active' => true,
            'sort_order' => 0,
        ]);
        $link = RewardTask::create([
            'platform' => 'android',
            'title' => 'telegram',
            'type' => 'link',
            'target_url' => 'https://web.telegram.org/',
            'reward_coins' => 40,
            'is_active' => true,
            'sort_order' => 0,
        ]);

        return [$ad, $link];
    }

    public function test_page_renders_platform_tabs_checkin_form_and_task_tables(): void
    {
        [$ad, $link] = $this->seedTasks();

        $response = $this->actingAs($this->makeAdmin())->get('/payments/rewards');

        $response->assertOk()
            ->assertSee('Rewards System')
            ->assertSee('Configure coin rewards, weekly check-ins, and manual tasks.')
            ->assertSee('Add Task')
            ->assertSee('Website Ads')
            ->assertSee('Android Ads')
            ->assertSee('iOS Ads')
            ->assertSee("x-show=\"tab === 'web'\"", false)
            ->assertSee("x-show=\"tab === 'android'\"", false)
            ->assertSee("x-show=\"tab === 'ios'\"", false)
            ->assertSee('Daily Check-in')
            ->assertSee('Day 1 to 7 schedule')
            ->assertSee('Set how many coins users earn daily.')
            ->assertSee('Online')
            ->assertSee('Update Schedule')
            ->assertSee('Reward Tasks')
            ->assertSee('Task Title')
            ->assertSee('Type')
            ->assertSee('Reward')
            ->assertSee('Actions')
            ->assertSee('Task 1')
            ->assertSee('telegram')
            ->assertSee('+20')
            ->assertSee('+40')
            ->assertSee('data-lucide="play"', false)
            ->assertSee('data-lucide="link"', false)
            ->assertSee('No tasks created yet.')
            ->assertSee('openEdit({"id":' . $ad->id . ',"platform":"android","title":"Task 1","type":"ad","target_url":null,"reward_coins":20,"is_active":true,"sort_order":0,', false)
            ->assertSee('openEdit({"id":' . $link->id . ',"platform":"android","title":"telegram","type":"link","target_url":"https:\/\/web.telegram.org\/","reward_coins":40,"is_active":true,"sort_order":0,', false)
            ->assertSee('action="' . url('/payments/rewards/tasks/' . $ad->id) . '"', false)
            ->assertSee('action="' . url('/payments/rewards/tasks/' . $link->id) . '"', false)
            ->assertSee('data-confirm-task-delete', false);
    }

    public function test_page_uses_saved_daily_schedule_values(): void
    {
        setting_put('reward_day_1', '11');
        setting_put('reward_day_7', '77');
        SettingStore::flush();

        $this->actingAs($this->makeAdmin())
            ->get('/payments/rewards')
            ->assertOk()
            ->assertSee('name="day_1" type="number" min="0" value="11"', false)
            ->assertSee('name="day_7" type="number" min="0" value="77"', false);
    }

    public function test_task_can_be_created_updated_and_deleted(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/payments/rewards/tasks', [
                'platform' => 'ios',
                'title' => 'QA Task',
                'type' => 'link',
                'target_url' => 'https://example.com/qa',
                'reward_coins' => 15,
                'sort_order' => 2,
                'is_active' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Reward task created.');

        $task = RewardTask::where('title', 'QA Task')->first();
        $this->assertNotNull($task);
        $this->assertSame('ios', $task->platform);
        $this->assertSame('https://example.com/qa', $task->target_url);
        $this->assertSame(15, (int) $task->reward_coins);
        $this->assertTrue($task->is_active);

        $this->actingAs($admin)
            ->put('/payments/rewards/tasks/' . $task->id, [
                'platform' => 'ios',
                'title' => 'QA Task Updated',
                'type' => 'ad',
                'reward_coins' => 25,
                'sort_order' => 0,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Reward task updated.');

        $task->refresh();
        $this->assertSame('QA Task Updated', $task->title);
        $this->assertSame('ad', $task->type);
        $this->assertSame(25, (int) $task->reward_coins);
        $this->assertFalse($task->is_active);

        $this->actingAs($admin)
            ->delete('/payments/rewards/tasks/' . $task->id)
            ->assertRedirect()
            ->assertSessionHas('success', 'Reward task deleted.');

        $this->assertNull(RewardTask::find($task->id));
    }

    public function test_daily_schedule_can_be_saved_per_platform(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->put('/payments/rewards/settings', [
                'platform' => 'android',
                'enabled' => '1',
                'day_1' => 5, 'day_2' => 10, 'day_3' => 15, 'day_4' => 20,
                'day_5' => 25, 'day_6' => 30, 'day_7' => 99,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Reward schedule updated.');

        SettingStore::flush();
        $saved = json_decode((string) setting('rewards_platforms'), true);
        $this->assertTrue($saved['android']['enabled']);
        $this->assertSame(99, $saved['android']['days'][7]);

        $this->actingAs($admin)
            ->put('/payments/rewards/settings', [
                'platform' => 'web',
                'enabled' => '0',
                'day_1' => 1, 'day_2' => 2, 'day_3' => 3, 'day_4' => 4,
                'day_5' => 5, 'day_6' => 6, 'day_7' => 7,
            ])
            ->assertRedirect();

        SettingStore::flush();
        $this->assertSame('0', setting('rewards_enabled'));
        $this->assertSame('7', setting('reward_day_7'));
    }
}
