<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use Illuminate\Http\Request;

class SupportTicketController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'all');
        $query = SupportTicket::with(['user', 'messages'])->withCount('messages');
        if ($status === 'open') $query->where('status', 'open');
        elseif ($status === 'closed') $query->where('status', 'closed');
        $tickets = $query->orderByDesc('updated_at')->paginate(10)->withQueryString();
        return view('admin.support-tickets.index', compact('tickets', 'status'));
    }

    public function show(SupportTicket $ticket)
    {
        $ticket->load(['user', 'messages.user']);
        return view('admin.support-tickets.show', compact('ticket'));
    }

    public function reply(Request $request, SupportTicket $ticket)
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:5000']]);
        SupportTicketMessage::create([
            'support_ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'sender_type' => 'admin',
            'body' => $data['message'],
        ]);
        if ($ticket->status === 'closed') $ticket->status = 'open';
        $ticket->touch();
        $ticket->save();
        log_activity('reply', 'Replied to support ticket #' . $ticket->id . '.', $request->user());
        return back()->with('success', 'Reply sent.');
    }

    public function close(Request $request, SupportTicket $ticket)
    {
        $ticket->status = 'closed';
        $ticket->save();
        log_activity('update', 'Closed support ticket #' . $ticket->id . '.', $request->user());
        return back()->with('success', 'Ticket closed.');
    }
}
