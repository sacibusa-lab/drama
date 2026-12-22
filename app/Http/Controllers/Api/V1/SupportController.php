<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Support\AppPresenter;
use Illuminate\Http\Request;

class SupportController extends ApiController
{
    public function index(Request $request)
    {
        $user = $request->user();
        $paginator = SupportTicket::where('user_id', $user->id)
            ->withCount([])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->paginate(20);

        $paginator->setCollection($paginator->getCollection()->map(function (SupportTicket $ticket) {
            $last = SupportTicketMessage::where('support_ticket_id', $ticket->id)->orderByDesc('id')->first();

            return [
                'id' => $ticket->id,
                'subject' => $ticket->subject,
                'status' => $ticket->status,
                'last_message' => $last?->body,
                'last_message_at' => AppPresenter::iso($ticket->last_message_at ?? $last?->created_at),
                'closed_at' => AppPresenter::iso($ticket->closed_at),
                'created_at' => AppPresenter::iso($ticket->created_at),
            ];
        }));

        return $this->ok($paginator);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:5000'],
        ]);
        $user = $request->user();

        $ticket = SupportTicket::create([
            'user_id' => $user->id,
            'subject' => $data['subject'],
            'status' => 'open',
            'last_message_at' => now(),
        ]);
        $message = SupportTicketMessage::create([
            'support_ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'sender_type' => 'user',
            'body' => $data['message'],
        ]);
        SupportTicketMessage::create([
            'support_ticket_id' => $ticket->id,
            'user_id' => null,
            'sender_type' => 'support',
            'body' => "Thanks for contacting us.\nPlease describe your issue in detail and we will get back to you as soon as possible.",
        ]);
        $ticket->last_message_at = $message->created_at ?: now();
        $ticket->save();
        log_activity('support', 'Opened support ticket #'.$ticket->id.' ('.$ticket->subject.').', $user);

        return $this->ok(['id' => $ticket->id]);
    }

    public function show(Request $request, $ticket)
    {
        $model = SupportTicket::where('user_id', $request->user()->id)->find($ticket);
        if (! $model) {
            return $this->fail('Ticket not found.', 404);
        }
        $messages = SupportTicketMessage::where('support_ticket_id', $model->id)->orderBy('id')->get();

        return $this->ok([
            'id' => $model->id,
            'subject' => $model->subject,
            'status' => $model->status,
            'last_message_at' => AppPresenter::iso($model->last_message_at),
            'closed_at' => AppPresenter::iso($model->closed_at),
            'created_at' => AppPresenter::iso($model->created_at),
            'messages' => $messages->map(fn (SupportTicketMessage $message) => [
                'id' => $message->id,
                'sender' => $message->sender_type,
                'body' => $message->body,
                'created_at' => AppPresenter::iso($message->created_at),
            ])->values()->all(),
        ]);
    }

    public function reply(Request $request, $ticket)
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:5000']]);
        $user = $request->user();
        $model = SupportTicket::where('user_id', $user->id)->find($ticket);
        if (! $model) {
            return $this->fail('Ticket not found.', 404);
        }

        $message = SupportTicketMessage::create([
            'support_ticket_id' => $model->id,
            'user_id' => $user->id,
            'sender_type' => 'user',
            'body' => $data['message'],
        ]);
        $model->last_message_at = $message->created_at ?: now();
        $model->save();

        return $this->ok(['ok' => true]);
    }
}
