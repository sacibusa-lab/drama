<?php

namespace Tests\Feature;

use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SupportTicketsPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(): User
    {
        $user = new User();
        $user->name = 'Ticket User';
        $user->username = 'ticket_' . Str::lower(Str::random(6));
        $user->email = 'ticket_' . Str::lower(Str::random(8)) . '@example.com';
        $user->password = 'secret-password';
        $user->uid = 'DR-' . Str::upper(Str::random(6));
        $user->role = 'user';
        $user->referral_code = $user->uid;
        $user->save();

        return $user;
    }

    private function makeTicket(User $user, string $subject, string $body, string $status = 'open'): SupportTicket
    {
        $ticket = SupportTicket::create(['user_id' => $user->id, 'subject' => $subject, 'status' => $status]);
        SupportTicketMessage::create(['support_ticket_id' => $ticket->id, 'user_id' => $user->id, 'sender_type' => 'user', 'body' => $body]);

        return $ticket;
    }

    public function test_support_page_renders_header_stats_tabs_search_and_modal(): void
    {
        $user = $this->makeUser();
        $ticket = $this->makeTicket($user, 'Coin recharge issue', 'My coins did not arrive.');

        $this->actingAs($user)
            ->get('/support-tickets')
            ->assertOk()
            ->assertSee('Help &amp; Support', false)
            ->assertSee('Open New Ticket')
            ->assertSee('TOTAL TICKETS')
            ->assertSee('ACTIVE / OPEN')
            ->assertSee('RESOLVED / CLOSED')
            ->assertSee('All Tickets')
            ->assertSee('Search by subject or #ID...')
            ->assertSee('Coin recharge issue')
            ->assertSee('View Thread')
            ->assertSee('Open a Support Ticket')
            ->assertSee('SUBJECT / INQUIRY TOPIC')
            ->assertSee('MESSAGE DESCRIPTION')
            ->assertSee('Our support team typically replies within 24 hours.')
            ->assertSee('Submit Ticket')
            ->assertSee('support-tickets/' . $ticket->id, false);
    }

    public function test_support_page_filters_tickets_by_search_and_status(): void
    {
        $user = $this->makeUser();
        $open = $this->makeTicket($user, 'Playback buffering', 'Video stalls on episode 3.');
        $closed = $this->makeTicket($user, 'Password reset', 'Cannot log in.', 'closed');

        $this->actingAs($user)
            ->get('/support-tickets?search=buffering')
            ->assertOk()
            ->assertSee('Playback buffering')
            ->assertDontSee('Password reset');

        $this->actingAs($user)
            ->get('/support-tickets?search=' . urlencode('#' . $open->id))
            ->assertOk()
            ->assertSee('Playback buffering')
            ->assertDontSee('Password reset');

        $this->actingAs($user)
            ->get('/support-tickets?status=closed')
            ->assertOk()
            ->assertSee('Password reset')
            ->assertDontSee('Playback buffering');
    }

    public function test_ticket_subject_is_limited_to_160_characters(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->post('/support-tickets', ['subject' => Str::repeat('a', 161), 'message' => 'Hello'])
            ->assertSessionHasErrors('subject');

        $this->assertSame(0, SupportTicket::count());
    }
}
