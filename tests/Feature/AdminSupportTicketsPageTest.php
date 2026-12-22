<?php

namespace Tests\Feature;

use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminSupportTicketsPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->name = 'Tickets Admin';
        $admin->username = 'tickets_admin_' . Str::lower(Str::random(4));
        $admin->email = 'tickets_admin_' . Str::lower(Str::random(6)) . '@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-' . Str::upper(Str::random(6));
        $admin->role = 'super_admin';
        $admin->referral_code = $admin->uid;
        $admin->save();

        return $admin;
    }

    private function makeCustomer(string $name): User
    {
        $user = new User();
        $user->name = $name;
        $user->username = Str::lower(Str::random(8));
        $user->email = Str::lower(Str::random(8)) . '@example.com';
        $user->password = 'secret-password';
        $user->uid = 'DR-' . Str::upper(Str::random(6));
        $user->role = 'user';
        $user->referral_code = $user->uid;
        $user->save();

        return $user;
    }

    private function makeTicket(User $user, string $subject, string $body, string $reply = null, string $status = 'open'): SupportTicket
    {
        $ticket = SupportTicket::create(['user_id' => $user->id, 'subject' => $subject, 'status' => $status]);
        SupportTicketMessage::create(['support_ticket_id' => $ticket->id, 'user_id' => $user->id, 'sender_type' => 'user', 'body' => $body]);
        if ($reply !== null) {
            SupportTicketMessage::create(['support_ticket_id' => $ticket->id, 'user_id' => $user->id, 'sender_type' => 'support', 'body' => $reply]);
        }

        return $ticket;
    }

    public function test_admin_ticket_list_renders_rows_filters_and_empty_state(): void
    {
        $admin = $this->makeAdmin();
        $customer = $this->makeCustomer('Demo User');
        $open = $this->makeTicket($customer, 'f', 't', 'Thanks for contacting us.\nPlease describe your issue in detail.');
        $closed = $this->makeTicket($customer, 'Closed subject', 'body', null, 'closed');

        $response = $this->actingAs($admin)->get('/admin/support-tickets');

        $response->assertOk()
            ->assertSee('Support Tickets')
            ->assertSee('User-to-support tickets with threaded replies.')
            ->assertSee(url('/admin/support-tickets?status=open'))
            ->assertSee(url('/admin/support-tickets?status=closed'))
            ->assertSee('bg-indigo-50 text-indigo-600 border-indigo-200', false)
            ->assertSee('Tickets')
            ->assertSee('Last Message')
            ->assertSee('Updated')
            ->assertSee('#' . $open->id)
            ->assertSee('#' . $closed->id)
            ->assertSee('Demo User')
            ->assertSee('Thanks for contacting us. Please describe your issue in detail.')
            ->assertSee('data-lucide="message-circle" class="w-2.5 h-2.5"></i> Open', false)
            ->assertSee(url('/admin/support-tickets/' . $open->id))
            ->assertSee('data-lucide="arrow-right" class="w-4 h-4"', false);

        $this->actingAs($admin)
            ->get('/admin/support-tickets?status=closed')
            ->assertOk()
            ->assertSee('Closed subject')
            ->assertDontSee('>f</div>', false);

        $this->actingAs($admin)
            ->get('/admin/support-tickets?status=open')
            ->assertOk()
            ->assertSee('>f</div>', false)
            ->assertDontSee('Closed subject');

        SupportTicket::query()->update(['status' => 'pending']);
        $this->actingAs($admin)
            ->get('/admin/support-tickets?status=closed')
            ->assertOk()
            ->assertSee('No support tickets yet.');
    }

    public function test_admin_ticket_detail_renders_conversation_and_reply_form(): void
    {
        $admin = $this->makeAdmin();
        $customer = $this->makeCustomer('Demo User');
        $ticket = $this->makeTicket($customer, 'f', 'Hello from user', 'Obrigado por entrar em contato.\nDescreva seu problema.');

        $response = $this->actingAs($admin)->get('/admin/support-tickets/' . $ticket->id);

        $response->assertOk()
            ->assertSee('#' . $ticket->id)
            ->assertSee('User: <span class="font-semibold text-slate-700 dark:text-zinc-200">Demo User</span>', false)
            ->assertSee('Conversation')
            ->assertSee('Hello from user')
            ->assertSee('Obrigado por entrar em contato. Descreva seu problema.')
            ->assertSee('bg-indigo-50 dark:bg-indigo-950/40 border-indigo-200 dark:border-indigo-900/40', false)
            ->assertSee('bg-slate-50 dark:bg-zinc-900/40 border-slate-200 dark:border-zinc-800', false)
            ->assertSee('Reply')
            ->assertSee('name="message"', false)
            ->assertSee('Send Reply')
            ->assertSee('action="' . url('/admin/support-tickets/' . $ticket->id . '/reply') . '"', false)
            ->assertSee("onsubmit=\"return confirm('Close this ticket?');\"", false)
            ->assertSee(url('/admin/support-tickets/' . $ticket->id . '/close'));
    }

    public function test_admin_can_reply_and_close_a_ticket(): void
    {
        $admin = $this->makeAdmin();
        $customer = $this->makeCustomer('Ticket Owner');
        $ticket = $this->makeTicket($customer, 'Refund request', 'Please refund.');

        $this->actingAs($admin)
            ->post('/admin/support-tickets/' . $ticket->id . '/reply', ['message' => 'We are on it.'])
            ->assertRedirect()
            ->assertSessionHas('success', 'Reply sent.');

        $this->assertDatabaseHas('support_ticket_messages', [
            'support_ticket_id' => $ticket->id,
            'sender_type' => 'admin',
            'body' => 'We are on it.',
        ]);

        $this->actingAs($admin)
            ->post('/admin/support-tickets/' . $ticket->id . '/close')
            ->assertRedirect()
            ->assertSessionHas('success', 'Ticket closed.');

        $this->assertSame('closed', $ticket->fresh()->status);
    }
}
