<?php

namespace Tests\Feature;

use App\Models\PushNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PushNotificationsPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->id = 1;
        $admin->name = 'Push Admin';
        $admin->username = 'push_admin';
        $admin->email = 'push_admin@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-PUSH01';
        $admin->role = 'super_admin';
        $admin->referral_code = 'DR-PUSH01';
        $admin->save();

        return $admin;
    }

    private function makeUser(int $id, string $name, string $email, ?string $fcmToken = null): User
    {
        $user = new User();
        $user->id = $id;
        $user->name = $name;
        $user->email = $email;
        $user->password = 'secret-password';
        $user->uid = 'DR-' . $id;
        $user->role = 'user';
        $user->referral_code = 'DR-' . $id;
        $user->fcm_token = $fcmToken;
        $user->save();

        return $user;
    }

    public function test_page_renders_manager_layout_and_history_rows(): void
    {
        $admin = $this->makeAdmin();
        PushNotification::create([
            'id' => 3,
            'title' => 'Dispatched Title',
            'body' => 'Dispatched body text',
            'audience' => 'All Users',
            'status' => 'Dispatched',
            'sent_at' => '2026-11-11 13:32:00',
        ]);
        PushNotification::create([
            'id' => 1,
            'title' => 'Mobile Title',
            'body' => 'Mobile body text',
            'audience' => 'Mobile Only',
            'status' => 'Dispatched',
            'sent_at' => '2026-08-12 21:22:00',
        ]);

        $response = $this->actingAs($admin)->get('/settings/push-notifications');

        $response->assertOk()
            ->assertSee('Firebase Push Notifications Manager')
            ->assertSee('Compose Push Message')
            ->assertSee('Smart Notifications')
            ->assertSee('FCM Dispatch History Log')
            ->assertSee('Specific User Device')
            ->assertSee('Search by name or email...')
            ->assertSee('No registered FCM token')
            ->assertSee('function pushForm()', false)
            ->assertSee('Title & Message', false)
            ->assertSee('Dispatched Title')
            ->assertSee('Nov 11, 2026 13:32')
            ->assertSee('bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 font-medium text-[10px]', false)
            ->assertSee('bg-purple-50 dark:bg-purple-950/20 text-purple-600 dark:text-purple-400 font-medium text-[10px]', false)
            ->assertSee('onsubmit="return confirm(\'Are you sure you want to delete this log entry?\');"', false);
    }

    public function test_users_payload_is_ordered_by_name_with_masked_emails_and_fcm_tokens(): void
    {
        $admin = $this->makeAdmin();
        $this->makeUser(20, 'zoe last', 'zoe-last20@mail.com');
        $this->makeUser(21, 'Amy First', 'amy-first21@mail.com', 'token-amy:APA91bABC');

        $response = $this->actingAs($admin)->get('/settings/push-notifications')->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('allUsers: JSON.parse(', $html);
        $this->assertStringNotContainsString('zoe-last20@mail.com', $html, 'raw emails must not leak into the payload');
        $this->assertStringContainsString('a•••@•••.com', $html);
        $this->assertStringContainsString('token-amy:APA91bABC', $html);
        $this->assertLessThan(
            strpos($html, '\u0022name\u0022:\u0022zoe last\u0022'),
            strpos($html, '\u0022name\u0022:\u0022Amy First\u0022'),
            'users must be ordered by name ascending'
        );
    }

    public function test_specific_user_push_requires_a_recipient_and_stores_audience(): void
    {
        $admin = $this->makeAdmin();
        $recipient = $this->makeUser(30, 'Target User', 'target30@mail.com', 'tok-30');

        $this->actingAs($admin)
            ->from('/settings/push-notifications')
            ->post('/settings/push-notifications', [
                'target_type' => 'specific_user',
                'title' => 'Hello',
                'message' => 'Specific message',
            ])
            ->assertRedirect('/settings/push-notifications')
            ->assertSessionHas('error');

        $this->assertSame(0, PushNotification::count());

        $this->actingAs($admin)
            ->from('/settings/push-notifications')
            ->post('/settings/push-notifications', [
                'target_type' => 'specific_user',
                'target_user_id' => $recipient->id,
                'title' => 'Hello',
                'message' => 'Specific message',
            ])
            ->assertRedirect('/settings/push-notifications')
            ->assertSessionHas('success');

        $notification = PushNotification::firstOrFail();
        $this->assertSame('Specific User', $notification->audience);
        $this->assertSame($recipient->id, (int) $notification->user_id);
        $this->assertSame('Dispatched', $notification->status);
    }

    public function test_smart_notification_settings_can_be_toggled(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->from('/settings/push-notifications')
            ->post('/settings/push-notifications/smart', ['continue_watching' => '1'])
            ->assertRedirect('/settings/push-notifications')
            ->assertSessionHas('success');

        $this->assertSame('0', setting('smart_notif_new_episodes'));
        $this->assertSame('1', setting('smart_notif_continue_watching'));
        $this->assertSame('0', setting('smart_notif_vip_expiring'));

        $this->actingAs($admin)
            ->get('/settings/push-notifications')
            ->assertOk()
            ->assertSee('name="continue_watching" value="1" class="mt-0.5 w-5 h-5 rounded" checked', false)
            ->assertDontSee('name="new_episode" value="1" class="mt-0.5 w-5 h-5 rounded" checked', false);
    }

    public function test_destroy_removes_the_history_entry(): void
    {
        $admin = $this->makeAdmin();
        $notification = PushNotification::create([
            'title' => 'Delete Me',
            'body' => 'Body',
            'audience' => 'All Users',
            'status' => 'Dispatched',
            'sent_at' => now(),
        ]);

        $this->actingAs($admin)
            ->from('/settings/push-notifications')
            ->delete('/settings/push-notifications/' . $notification->id)
            ->assertRedirect('/settings/push-notifications')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('push_notifications', ['id' => $notification->id]);
    }
}
