<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationsPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->id = 1;
        $admin->name = 'Notif Admin';
        $admin->username = 'notif_admin';
        $admin->email = 'notif_admin@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-ADMIN1';
        $admin->role = 'super_admin';
        $admin->referral_code = 'DR-ADMIN1';
        $admin->save();

        return $admin;
    }

    private function notify(User $user, string $title, string $body, string $kind = 'new_user', ?\Carbon\Carbon $readAt = null, ?\Carbon\Carbon $createdAt = null)
    {
        return $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\AdminNotification',
            'data' => ['title' => $title, 'body' => $body, 'kind' => $kind],
            'read_at' => $readAt,
            'created_at' => $createdAt ?? now()->subDays(4),
            'updated_at' => $createdAt ?? now()->subDays(4),
        ]);
    }

    public function test_notifications_page_renders_unread_and_read_cards(): void
    {
        $admin = $this->makeAdmin();
        $unread = $this->notify($admin, 'New User Registration', 'New mobile user registered: sbhshs snhsh (DR-T6B1IL)', 'new_user');
        $readUser = $this->notify($admin, 'New User Registration', 'New mobile user registered: vipex (DR-BDZZCS)', 'new_user', now()->subDays(6), now()->subDays(6));
        $readPayment = $this->notify($admin, 'New Payment Received', 'Payment received for 50000 coins via stripe', 'payment', now()->subDays(6), now()->subDays(6));

        $response = $this->actingAs($admin)->get('/notifications');

        $response->assertOk()
            ->assertSee('Notifications Center')
            ->assertSee('View system alerts, user registration events, and automated notifications.')
            ->assertSee('Mark All as Read')
            ->assertSee('data-lucide="check-circle"', false)
            ->assertSee('All Notifications (3)')
            ->assertSee('Unread Only (1)')
            ->assertSee('border-b-2 border-indigo-600 text-indigo-600 dark:text-indigo-400 font-bold', false)
            ->assertSee('border-b-2 border-transparent text-slate-500 dark:text-zinc-400 hover:text-slate-900', false)
            ->assertSee('linear-card p-4 flex items-start justify-between gap-4 border-l-4 border-l-indigo-500 font-medium', false)
            ->assertSee('linear-card p-4 flex items-start justify-between gap-4 opacity-75', false)
            ->assertSee('New mobile user registered: sbhshs snhsh (DR-T6B1IL)')
            ->assertSee('Payment received for 50000 coins via stripe')
            ->assertSee('data-lucide="credit-card" class="w-5 h-5"', false)
            ->assertSee('data-lucide="user-plus" class="w-5 h-5"', false)
            ->assertSee('w-2 h-2 rounded-full bg-indigo-600', false)
            ->assertSee('4 days ago')
            ->assertSee(url('/notifications/' . $unread->id . '/read'))
            ->assertSee(url('/notifications/' . $unread->id))
            ->assertDontSee(url('/notifications/' . $readUser->id . '/read'))
            ->assertSee(url('/notifications/' . $readPayment->id))
            ->assertSee('title="Mark as Read"', false)
            ->assertSee('title="Delete"', false)
            ->assertSee('<input type="hidden" name="_method" value="DELETE">', false);
    }

    public function test_unread_filter_only_lists_unread_notifications(): void
    {
        $admin = $this->makeAdmin();
        $unread = $this->notify($admin, 'New User Registration', 'pending item');
        $read = $this->notify($admin, 'New Payment Received', 'settled item', 'payment', now()->subDays(6), now()->subDays(6));

        $this->actingAs($admin)
            ->get('/notifications?filter=unread')
            ->assertOk()
            ->assertSee('pending item')
            ->assertSee(url('/notifications/' . $unread->id . '/read'))
            ->assertDontSee(url('/notifications/' . $read->id));
    }

    public function test_notifications_can_be_marked_read_individually_and_in_bulk(): void
    {
        $admin = $this->makeAdmin();
        $one = $this->notify($admin, 'New User Registration', 'first');
        $two = $this->notify($admin, 'New User Registration', 'second');

        $this->actingAs($admin)
            ->post('/notifications/' . $one->id . '/read')
            ->assertRedirect();

        $this->assertNotNull($one->fresh()->read_at);
        $this->assertNull($two->fresh()->read_at);

        $this->actingAs($admin)
            ->post('/notifications/read-all')
            ->assertRedirect()
            ->assertSessionHas('success', 'All notifications marked as read.');

        $this->assertSame(0, $admin->unreadNotifications()->count());
    }

    public function test_notification_can_be_deleted(): void
    {
        $admin = $this->makeAdmin();
        $notif = $this->notify($admin, 'New User Registration', 'to delete');

        $this->actingAs($admin)
            ->delete('/notifications/' . $notif->id)
            ->assertRedirect()
            ->assertSessionHas('success', 'Notification deleted.');

        $this->assertSame(0, $admin->notifications()->count());
    }
}
