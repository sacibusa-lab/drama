@extends('layouts.public')
@section('title', 'Help & Support - ' . setting('app_name', 'DrameReel'))
@section('content')
<div x-data="{ 
        openTicketModal: false,
        activeTab: 'all'
    }" class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-6 sm:space-y-8">

    <div class="rounded-2xl p-5 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-5 shadow-2xl" style="background-color: #09090b; border: 1px solid #18181b;">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl flex items-center justify-center shrink-0 text-white shadow-inner" style="background-color: #121215; border: 1px solid #1f1f25;">
                <i data-lucide="headphones" class="w-6 h-6 text-zinc-100"></i>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-white tracking-tight">Help &amp; Support</h1>
                <p class="text-xs sm:text-sm text-zinc-400 mt-0.5">Get assistance, report issues, or track your customer support tickets.</p>
            </div>
        </div>

        <button
            @click="openTicketModal = true"
            type="button"
            class="inline-flex items-center justify-center gap-2 bg-white hover:bg-zinc-200 text-zinc-950 text-xs sm:text-sm font-extrabold px-5 py-2.5 rounded-xl transition-all shadow-lg hover:shadow-white/10 active:scale-95 shrink-0"
        >
            <i data-lucide="plus" class="w-4 h-4 text-zinc-950"></i>
            <span>Open New Ticket</span>
        </button>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-6">
        <div class="rounded-2xl p-5 relative overflow-hidden transition shadow-xl" style="background-color: #09090b; border: 1px solid #18181b;">
            <div class="flex items-center justify-between text-zinc-400">
                <span class="text-[11px] font-bold tracking-wider uppercase">TOTAL TICKETS</span>
                <div class="w-7 h-7 rounded-lg flex items-center justify-center text-zinc-300" style="background-color: #121215; border: 1px solid #1f1f25;">
                    <i data-lucide="ticket" class="w-3.5 h-3.5"></i>
                </div>
            </div>
            <div class="text-3xl sm:text-4xl font-extrabold text-white mt-3 leading-none">{{ $total }}</div>
            <p class="text-xs text-zinc-400 mt-2 font-medium">All-time customer requests</p>
        </div>

        <div class="rounded-2xl p-5 relative overflow-hidden transition shadow-xl" style="background-color: #09090b; border: 1px solid #18181b;">
            <div class="flex items-center justify-between text-emerald-400">
                <span class="text-[11px] font-bold tracking-wider uppercase">ACTIVE / OPEN</span>
                <div class="w-7 h-7 rounded-lg bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400">
                    <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                </div>
            </div>
            <div class="text-3xl sm:text-4xl font-extrabold text-emerald-400 mt-3 leading-none">{{ $open }}</div>
            <p class="text-xs text-zinc-400 mt-2 font-medium">Awaiting reply or under review</p>
        </div>

        <div class="rounded-2xl p-5 relative overflow-hidden transition shadow-xl" style="background-color: #09090b; border: 1px solid #18181b;">
            <div class="flex items-center justify-between text-zinc-400">
                <span class="text-[11px] font-bold tracking-wider uppercase">RESOLVED / CLOSED</span>
                <div class="w-7 h-7 rounded-lg flex items-center justify-center text-zinc-400" style="background-color: #121215; border: 1px solid #1f1f25;">
                    <i data-lucide="check" class="w-3.5 h-3.5"></i>
                </div>
            </div>
            <div class="text-3xl sm:text-4xl font-extrabold text-zinc-300 mt-3 leading-none">{{ $closed }}</div>
            <p class="text-xs text-zinc-400 mt-2 font-medium">Completed inquiries</p>
        </div>
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-1">
        <div class="inline-flex p-1 rounded-xl self-start shadow-md" style="background-color: #09090b; border: 1px solid #18181b;">
            <a
                href="{{ url('/support-tickets?status=all' . ($search !== '' ? '&search=' . urlencode($search) : '')) }}"
                class="px-4 py-1.5 rounded-lg text-xs font-bold transition-all {{ $status === 'all' ? 'bg-zinc-800 text-white shadow' : 'text-zinc-400 hover:text-white' }}"
            >
                All Tickets
            </a>
            <a
                href="{{ url('/support-tickets?status=open' . ($search !== '' ? '&search=' . urlencode($search) : '')) }}"
                class="px-4 py-1.5 rounded-lg text-xs font-bold transition-all {{ $status === 'open' ? 'bg-zinc-800 text-white shadow' : 'text-zinc-400 hover:text-white' }}"
            >
                Open
            </a>
            <a
                href="{{ url('/support-tickets?status=closed' . ($search !== '' ? '&search=' . urlencode($search) : '')) }}"
                class="px-4 py-1.5 rounded-lg text-xs font-bold transition-all {{ $status === 'closed' ? 'bg-zinc-800 text-white shadow' : 'text-zinc-400 hover:text-white' }}"
            >
                Closed
            </a>
        </div>

        <form method="GET" action="{{ url('/support-tickets') }}" class="w-full sm:w-80">
            @if($status !== 'all')
            <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <div class="relative flex items-center">
                <i data-lucide="search" class="w-4 h-4 text-zinc-500 absolute left-3.5 pointer-events-none"></i>
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search by subject or #ID..."
                    class="w-full rounded-xl pl-10 pr-4 py-2 text-xs text-white placeholder-zinc-500 focus:outline-none transition shadow-md"
                    style="background-color: #09090b; border: 1px solid #18181b;"
                >
            </div>
        </form>
    </div>

    <div class="rounded-2xl overflow-hidden shadow-2xl" style="background-color: #09090b; border: 1px solid #18181b;">
        <div class="divide-y" style="border-color: #18181b;">
            @forelse($tickets as $ticket)
            @php $last = $ticket->messages->first(); @endphp
            <a
                href="{{ url('/support-tickets/' . $ticket->id) }}"
                class="block p-5 sm:p-6 transition-colors group hover:bg-[#121216]"
                style="border-color: #18181b;"
            >
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="space-y-1.5 min-w-0 flex-1">
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <span class="px-2 py-0.5 rounded text-xs font-bold text-zinc-400" style="background-color: #121215; border: 1px solid #202025;">#{{ $ticket->id }}</span>
                            <h4 class="text-sm sm:text-base font-bold text-white group-hover:text-rose-400 transition-colors truncate">
                                {{ $ticket->subject }}
                            </h4>
                            @if($ticket->status === 'open')
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 uppercase tracking-wider">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                Open
                            </span>
                            @else
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-zinc-500/10 border border-zinc-500/20 text-zinc-400 uppercase tracking-wider">
                                <span class="w-1.5 h-1.5 rounded-full bg-zinc-400"></span>
                                Closed
                            </span>
                            @endif
                        </div>

                        <p class="text-xs text-zinc-400 line-clamp-1">
                            {{ $last?->body ?? '' }}
                        </p>
                    </div>

                    <div class="flex items-center sm:flex-col sm:items-end justify-between gap-1 text-xs text-zinc-400 shrink-0">
                        <div class="flex items-center gap-1.5 text-zinc-400 text-[11px] font-medium">
                            <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                            <span>{{ $ticket->updated_at->diffForHumans() }}</span>
                        </div>
                        <span class="text-zinc-400 group-hover:text-white flex items-center gap-1 font-semibold text-xs mt-1 transition-colors">
                            View Thread
                            <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                        </span>
                    </div>
                </div>
            </a>
            @empty
            <div class="p-10 text-center text-sm text-zinc-500">
                No support tickets found.
            </div>
            @endforelse
        </div>
    </div>

    <div
        x-show="openTicketModal"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-md"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
    >
        <div
            @click.away="openTicketModal = false"
            class="rounded-2xl max-w-lg w-full p-6 sm:p-7 shadow-2xl space-y-6 relative transform transition-all"
            style="background-color: #09090b; border: 1px solid #1f1f25;"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95 translate-y-2"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 translate-y-2"
        >
            <div class="flex items-center justify-between pb-3" style="border-bottom: 1px solid #18181b;">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl flex items-center justify-center text-white" style="background-color: #121215; border: 1px solid #1f1f25;">
                        <i data-lucide="headphones" class="w-4.5 h-4.5 text-zinc-300"></i>
                    </div>
                    <h2 class="text-base sm:text-lg font-bold text-white tracking-tight">Open a Support Ticket</h2>
                </div>

                <button
                    @click="openTicketModal = false"
                    type="button"
                    class="p-1.5 text-zinc-400 hover:text-white rounded-lg transition-colors"
                    style="background-color: #121215;"
                >
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form action="{{ url('/support-tickets') }}" method="POST" class="space-y-5">
                @csrf
                <div>
                    <label class="block text-[10px] font-extrabold uppercase tracking-wider text-zinc-400 mb-2">
                        SUBJECT / INQUIRY TOPIC <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="subject"
                        required
                        maxlength="160"
                        placeholder="e.g. Issue with Coin recharge, Video playback, etc."
                        class="w-full rounded-xl px-4 py-3 text-xs sm:text-sm text-white placeholder-zinc-500 focus:outline-none transition shadow-inner"
                        style="background-color: #060608; border: 1px solid #1f1f25;"
                        onfocus="this.style.borderColor='rgba(225, 29, 72, 0.6)'"
                        onblur="this.style.borderColor='#1f1f25'"
                    >
                </div>

                <div>
                    <label class="block text-[10px] font-extrabold uppercase tracking-wider text-zinc-400 mb-2">
                        MESSAGE DESCRIPTION <span class="text-rose-500">*</span>
                    </label>
                    <textarea
                        name="message"
                        rows="4"
                        required
                        maxlength="5000"
                        placeholder="Please describe the issue or inquiry in detail so our support team can assist you..."
                        class="w-full rounded-xl px-4 py-3 text-xs sm:text-sm text-white placeholder-zinc-500 focus:outline-none transition shadow-inner resize-none"
                        style="background-color: #060608; border: 1px solid #1f1f25;"
                        onfocus="this.style.borderColor='rgba(225, 29, 72, 0.6)'"
                        onblur="this.style.borderColor='#1f1f25'"
                    ></textarea>
                </div>

                <div class="flex items-center gap-2 text-xs text-zinc-400 font-medium pt-1">
                    <i data-lucide="info" class="w-3.5 h-3.5 text-zinc-400 shrink-0"></i>
                    <span>Our support team typically replies within 24 hours.</span>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3" style="border-top: 1px solid #18181b;">
                    <button
                        @click="openTicketModal = false"
                        type="button"
                        class="px-4 py-2.5 rounded-xl text-zinc-300 hover:text-white text-xs sm:text-sm font-bold transition-all"
                        style="background-color: #121215; border: 1px solid #1f1f25;"
                    >
                        Cancel
                    </button>

                    <button
                        type="submit"
                        class="inline-flex items-center gap-2 bg-white hover:bg-zinc-200 text-zinc-950 text-xs sm:text-sm font-extrabold px-5 py-2.5 rounded-xl transition-all shadow-md active:scale-95"
                    >
                        <i data-lucide="send" class="w-3.5 h-3.5 text-zinc-950"></i>
                        <span>Submit Ticket</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
