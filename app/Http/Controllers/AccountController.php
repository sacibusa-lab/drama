<?php

namespace App\Http\Controllers;

use App\Models\Checkin;
use App\Models\CoinPackage;
use App\Models\EpisodeUnlock;
use App\Models\MembershipPackage;
use App\Models\Referral;
use App\Models\RewardTask;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\Transaction;
use App\Models\WatchHistory;
use App\Services\PaystackService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AccountController extends Controller
{
    public function myAccount(Request $request)
    {
        $user = $request->user();
        $favorites = $user->favorites()->with('categories')->orderByDesc('favorites.created_at')->get();
        $histories = WatchHistory::where('user_id', $user->id)->with(['series.categories', 'episode'])->orderByDesc('watched_at')->get();
        $transactions = $user->transactions()->take(50)->get();
        $unlocks = EpisodeUnlock::where('user_id', $user->id)->with(['episode.series'])->latest()->take(100)->get();
        $devices = $user->devices()->latest('last_seen_at')->get();
        $vipPackage = $user->isVip() ? MembershipPackage::orderBy('days')->first() : null;
        if (!$user->two_factor_secret) {
            $user->two_factor_secret = ['secret' => $this->generateTotpSecret()];
            $user->save();
        }
        return view('user.my-account', compact('user', 'favorites', 'histories', 'transactions', 'unlocks', 'devices', 'vipPackage'));
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email,' . $user->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'avatar' => ['nullable', 'image', 'max:2048'],
        ]);
        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $name = 'avatar_' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $dir = public_path('uploads/avatars');
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $file->move($dir, $name);
            $data['avatar'] = 'uploads/avatars/' . $name;
        }
        $user->update($data);
        log_activity('update', 'Updated profile for ' . $user->name . ' (' . $user->uid . ').', $user);
        return back()->with('success', 'Profile updated successfully.');
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => ['required'],
            'password' => ['required', 'confirmed', 'min:6'],
        ]);
        if (!Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }
        $user->password = Hash::make($data['password']);
        $user->save();
        return back()->with('success', 'Password updated successfully.');
    }

    private function generateTotpSecret(int $length = 16): string
    {
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = '';
        for ($i = 0; $i < $length; $i++) $secret .= $chars[random_int(0, strlen($chars) - 1)];
        return $secret;
    }

    private function verifyTotp(string $secret, string $code): bool
    {
        $base32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        foreach (str_split(strtoupper($secret)) as $c) {
            $pos = strpos($base32, $c);
            if ($pos === false) continue;
            $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }
        $key = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) $key .= chr(bindec($byte));
        }
        $timeSlice = intdiv(time(), 30);
        foreach ([$timeSlice - 1, $timeSlice, $timeSlice + 1] as $slice) {
            $hash = hash_hmac('sha1', pack('N*', 0) . pack('N*', $slice), $key, true);
            $offset = ord($hash[19]) & 0x0F;
            $value = ((ord($hash[$offset]) & 0x7F) << 24) | ((ord($hash[$offset + 1]) & 0xFF) << 16) | ((ord($hash[$offset + 2]) & 0xFF) << 8) | (ord($hash[$offset + 3]) & 0xFF);
            if (str_pad((string)($value % 1000000), 6, '0', STR_PAD_LEFT) === str_pad($code, 6, '0', STR_PAD_LEFT)) return true;
        }
        return false;
    }

    public function enable2fa(Request $request)
    {
        $user = $request->user();
        if (!$user->two_factor_secret || !$user->two_factor_confirmed_at) {
            $secret = $this->generateTotpSecret();
            $user->two_factor_secret = ['secret' => $secret];
            $user->two_factor_confirmed_at = null;
            $user->save();
        }
        return back()->with('success', 'Scan the QR code and enter the 6-digit code to enable 2FA.');
    }

    public function confirm2fa(Request $request)
    {
        $user = $request->user();
        $data = $request->validate(['code' => ['required', 'string']]);
        $secret = $user->two_factor_secret['secret'] ?? null;
        if (!$secret || !$this->verifyTotp($secret, $data['code'])) {
            return back()->withErrors(['code' => 'Invalid verification code.']);
        }
        $user->two_factor_confirmed_at = now();
        $user->save();
        return back()->with('success', 'Two-factor authentication enabled.');
    }

    public function disable2fa(Request $request)
    {
        $user = $request->user();
        $user->two_factor_secret = null;
        $user->two_factor_confirmed_at = null;
        $user->save();
        return back()->with('success', 'Two-factor authentication disabled.');
    }

    public function wallet(Request $request)
    {
        $user = $request->user();
        $coinPackages = CoinPackage::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
        $membershipPackages = MembershipPackage::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
        $transactions = $user->transactions()->take(20)->get();
        $currentVip = $user->isVip() ? $membershipPackages->first() : null;
        $gatewayConfig = payment_gateways_config();
        $gateways = [];
        foreach (['paystack', 'stripe', 'paypal', 'flutterwave', 'razorpay'] as $key) {
            $cfg = $gatewayConfig[$key] ?? [];
            $platforms = $cfg['platforms'] ?? ['web'];
            if (!empty($cfg['enabled']) && in_array('web', (array) $platforms, true)) $gateways[] = $key;
        }
        return view('user.wallet', compact('user', 'coinPackages', 'membershipPackages', 'transactions', 'currentVip', 'gateways'));
    }

    public function checkout(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'item_type' => ['required', 'in:coins,membership'],
            'item_id' => ['required', 'integer'],
            'gateway' => ['required', 'string', 'in:paystack,stripe,paypal,flutterwave,razorpay'],
        ]);
        if ($data['item_type'] === 'coins') {
            $pkg = CoinPackage::where('is_active', true)->findOrFail($data['item_id']);
            $name = $pkg->name;
            $coins = $pkg->coins + (int) ($pkg->bonus_coins ?? 0);
            $amount = $pkg->price_amount;
            $currency = $pkg->price_currency;
        } else {
            $pkg = MembershipPackage::where('is_active', true)->findOrFail($data['item_id']);
            $name = $pkg->name;
            $coins = 0;
            $amount = $pkg->effectivePrice();
            $currency = $pkg->currency;
        }
        $tx = Transaction::create([
            'id' => (string) Str::ulid(),
            'user_id' => $user->id,
            'type' => $data['item_type'],
            'package_id' => $pkg->id,
            'package_name' => $name,
            'coins' => $coins,
            'amount' => $amount,
            'currency' => $currency,
            'gateway' => $data['gateway'],
            'status' => 'pending',
            'provider_ref' => $data['gateway'] === 'paystack' ? (string) Str::ulid() : strtoupper($data['gateway']) . '-' . strtoupper((string) Str::ulid()),
            'payload' => ['checkout' => $data['gateway'] === 'paystack' ? 'paystack' : 'local-demo'],
        ]);
        return redirect('/wallet/pay/' . $tx->id);
    }

    public function showPay(Request $request, Transaction $transaction)
    {
        if ($transaction->user_id !== $request->user()->id) abort(403);
        if ($transaction->status !== 'pending') return redirect('/wallet');
        if ($transaction->gateway === 'paystack') {
            $supported = PaystackService::merchantCurrencies();
            if ($supported !== [] && ! in_array(strtoupper((string) $transaction->currency), $supported, true)) {
                return redirect('/wallet')->with('error', PaystackService::currencyErrorMessage((string) $transaction->currency));
            }
            $result = PaystackService::initialize($transaction, route('wallet.paystack.callback'), $request->user()->email);
            if (!empty($result['status']) && !empty($result['authorization_url'])) {
                return redirect()->away($result['authorization_url']);
            }
            return redirect('/wallet')->with('error', $result['message'] ?? 'Unable to start Paystack payment.');
        }
        if (app()->environment('production')) {
            return redirect('/wallet')->with('error', ucfirst($transaction->gateway) . ' checkout is not available on this website.');
        }
        return view('user.pay', compact('transaction'));
    }

    public function paystackCallback(Request $request)
    {
        $reference = (string) ($request->query('reference') ?? $request->query('trxref') ?? '');
        if ($reference === '') return redirect('/wallet')->with('error', 'Missing payment reference.');
        $transaction = Transaction::find($reference);
        if (!$transaction) return redirect('/wallet')->with('error', 'Payment reference not found.');
        if (auth()->check() && $transaction->user_id !== auth()->id()) abort(403);
        if ($transaction->status === 'paid') return redirect('/wallet')->with('success', 'Payment already confirmed.');
        $result = PaystackService::verify($reference);
        if (empty($result['status'])) {
            return redirect('/wallet')->with('error', $result['message'] ?? 'Unable to verify payment.');
        }
        $data = $result['data'];
        $status = strtolower((string) ($data['status'] ?? ''));
        if ($status === 'success') {
            $paidCurrency = strtoupper((string) ($data['currency'] ?? ''));
            $expectedCurrency = strtoupper((string) $transaction->currency);
            if ($paidCurrency !== '' && $expectedCurrency !== '' && $paidCurrency !== $expectedCurrency) {
                log_activity('payment', 'Paystack currency mismatch for ' . $transaction->id . ': order ' . $expectedCurrency . ', paid ' . $paidCurrency . '.');
                return redirect('/wallet')->with('error', 'Payment currency does not match this order, so it was not credited. Contact support with reference ' . $transaction->id . '.');
            }
            $paidAmount = (int) ($data['amount'] ?? 0);
            $expected = (int) round((float) $transaction->amount * 100);
            if ($paidAmount > 0 && $paidAmount < $expected) {
                return redirect('/wallet')->with('error', 'Paid amount does not match the order total.');
            }
            $payload = is_array($transaction->payload) ? $transaction->payload : [];
            $payload['paystack_verified'] = [
                'id' => $data['id'] ?? null,
                'reference' => $data['reference'] ?? $reference,
                'status' => $data['status'] ?? null,
                'amount' => $data['amount'] ?? null,
                'currency' => $data['currency'] ?? null,
                'channel' => $data['channel'] ?? null,
                'paid_at' => $data['paid_at'] ?? null,
                'gateway_response' => $data['gateway_response'] ?? null,
            ];
            mark_transaction_paid($transaction, [
                'provider_ref' => $data['reference'] ?? $reference,
                'provider_payment_id' => isset($data['id']) ? (string) $data['id'] : null,
                'payload' => $payload,
            ]);
            return redirect('/wallet')->with('success', 'Payment successful!');
        }
        if (in_array($status, ['failed', 'abandoned', 'reversed'], true)) {
            $transaction->status = 'failed';
            $transaction->save();
        }
        return redirect('/wallet')->with('error', 'Payment was not completed.');
    }

    public function completePay(Request $request, Transaction $transaction)
    {
        if ($transaction->user_id !== $request->user()->id) abort(403);
        if ($transaction->status !== 'pending') return redirect('/wallet');
        if ($transaction->gateway === 'paystack' || app()->environment('production')) {
            return redirect('/wallet')->with('error', 'This payment must be completed through the payment gateway.');
        }
        DB::transaction(function () use ($transaction) {
            $transaction->status = 'paid';
            $transaction->paid_at = now();
            $transaction->save();
            $user = $transaction->user;
            if ($transaction->type === 'coins') {
                $user->increment('coins', $transaction->coins);
            } else {
                $pkg = MembershipPackage::find($transaction->package_id);
                $days = $pkg?->days ?? 30;
                $base = ($user->vip_expires_at && $user->vip_expires_at->isFuture()) ? $user->vip_expires_at : now();
                $user->vip_expires_at = $base->copy()->addDays($days);
                $user->save();
            }
        });
        return redirect('/wallet')->with('success', 'Payment successful!');
    }

    public function cancelPay(Request $request, Transaction $transaction)
    {
        if ($transaction->user_id !== $request->user()->id) abort(403);
        if ($transaction->status === 'pending') {
            $transaction->status = 'canceled';
            $transaction->save();
        }
        return redirect('/wallet')->with('error', 'Payment canceled.');
    }

    public function invoice(Request $request, Transaction $transaction)
    {
        $user = $request->user();
        if ($transaction->user_id !== $user->id && !$user->isAdmin()) abort(403);
        return view('user.invoice', compact('transaction'));
    }

    public function earnRewards(Request $request)
    {
        $user = $request->user();
        $todayCheckin = Checkin::where('user_id', $user->id)->whereDate('checked_on', today())->first();
        $lastCheckin = Checkin::where('user_id', $user->id)->orderByDesc('checked_on')->first();
        $streak = 0;
        if ($lastCheckin) {
            $streak = $lastCheckin->day;
            if (!$todayCheckin && !$lastCheckin->checked_on->isToday()) {
                if (!$lastCheckin->checked_on->isYesterday()) $streak = 0;
            }
        }
        $schedule = [];
        for ($i = 1; $i <= 7; $i++) $schedule[$i] = (int) setting('reward_day_' . $i, $i * 10);
        $nextDay = $todayCheckin ? min(7, $todayCheckin->day + 1) : (($streak >= 7) ? 1 : $streak + 1);
        $todayReward = $schedule[$nextDay] ?? 10;
        $tasks = RewardTask::where('platform', 'web')->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
        return view('user.earn-rewards', compact('user', 'todayCheckin', 'streak', 'schedule', 'nextDay', 'todayReward', 'tasks'));
    }

    public function checkin(Request $request)
    {
        $user = $request->user();
        if (Checkin::where('user_id', $user->id)->whereDate('checked_on', today())->exists()) {
            return back()->with('error', "You have already claimed today's reward.");
        }
        $last = Checkin::where('user_id', $user->id)->orderByDesc('checked_on')->first();
        $day = 1;
        if ($last && $last->checked_on->isYesterday()) $day = $last->day >= 7 ? 1 : $last->day + 1;
        $coins = (int) setting('reward_day_' . $day, $day * 10);
        Checkin::create(['user_id' => $user->id, 'checked_on' => today(), 'day' => $day, 'coins' => $coins]);
        $user->increment('coins', $coins);
        return back()->with('success', "You claimed +{$coins} coins!");
    }

    public function completeTask(Request $request, RewardTask $task)
    {
        $user = $request->user();
        if (!$task->is_active) abort(404);
        $done = \App\Models\RewardTaskCompletion::where('user_id', $user->id)->where('reward_task_id', $task->id)->whereDate('created_at', today())->exists();
        if ($done) return back()->with('error', 'Task already completed today.');
        \App\Models\RewardTaskCompletion::create(['user_id' => $user->id, 'reward_task_id' => $task->id]);
        $user->increment('coins', $task->reward_coins);
        return back()->with('success', "You earned +{$task->reward_coins} coins!");
    }

    public function invite(Request $request)
    {
        $user = $request->user();
        $inviteCode = $user->referral_code ?: $user->uid;
        $referrals = Referral::where('inviter_id', $user->id)->get();
        $friendsJoined = $referrals->count();
        $coinsEarned = $referrals->sum('inviter_coins');
        $inviterCoins = (int) setting('invite_inviter_coins', 50);
        $inviteeCoins = (int) setting('invite_invitee_coins', 30);
        return view('user.invite', compact('user', 'inviteCode', 'friendsJoined', 'coinsEarned', 'inviterCoins', 'inviteeCoins'));
    }

    public function history(Request $request)
    {
        $histories = WatchHistory::where('user_id', $request->user()->id)->with(['series.categories', 'episode'])->orderByDesc('watched_at')->get();
        return view('user.history', compact('histories'));
    }

    public function myList(Request $request)
    {
        $favoriteIds = [];
        $seriesList = collect();
        if ($request->user()) {
            $favoriteIds = $request->user()->favorites()->pluck('series.id')->all();
            $seriesList = $request->user()->favorites()->with('categories')->orderByDesc('favorites.created_at')->get();
        }
        return view('user.my-list', compact('seriesList', 'favoriteIds'));
    }

    public function supportTickets(Request $request)
    {
        $user = $request->user();
        $status = $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));
        $query = SupportTicket::where('user_id', $user->id)->with(['messages' => fn ($q) => $q->latest()]);
        if (in_array($status, ['open', 'closed'], true)) $query->where('status', $status);
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'like', '%' . $search . '%');
                if (preg_match('/^#?(\d+)$/', $search, $m)) $q->orWhere('id', (int) $m[1]);
            });
        }
        $tickets = $query->orderByDesc('updated_at')->get();
        $total = SupportTicket::where('user_id', $user->id)->count();
        $open = SupportTicket::where('user_id', $user->id)->where('status', 'open')->count();
        $closed = SupportTicket::where('user_id', $user->id)->where('status', 'closed')->count();
        return view('user.support-tickets', compact('tickets', 'status', 'search', 'total', 'open', 'closed'));
    }

    public function storeTicket(Request $request)
    {
        $data = $request->validate(['subject' => ['required', 'string', 'max:160'], 'message' => ['required', 'string', 'max:5000']]);
        $ticket = SupportTicket::create(['user_id' => $request->user()->id, 'subject' => $data['subject'], 'status' => 'open']);
        SupportTicketMessage::create(['support_ticket_id' => $ticket->id, 'user_id' => $request->user()->id, 'sender_type' => 'user', 'body' => $data['message']]);
        SupportTicketMessage::create(['support_ticket_id' => $ticket->id, 'user_id' => null, 'sender_type' => 'support', 'body' => "Thanks for contacting us.\nPlease describe your issue in detail and we will get back to you as soon as possible."]);
        return redirect('/support-tickets/' . $ticket->id)->with('success', 'Support ticket created successfully.');
    }

    public function showTicket(Request $request, SupportTicket $ticket)
    {
        if ($ticket->user_id !== $request->user()->id && !$request->user()->isAdmin()) abort(403);
        $ticket->load(['messages.user']);
        return view('user.ticket', compact('ticket'));
    }

    public function replyTicket(Request $request, SupportTicket $ticket)
    {
        if ($ticket->user_id !== $request->user()->id && !$request->user()->isAdmin()) abort(403);
        $data = $request->validate(['message' => ['required', 'string', 'max:5000']]);
        SupportTicketMessage::create([
            'support_ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'sender_type' => $request->user()->isAdmin() && $ticket->user_id !== $request->user()->id ? 'support' : 'user',
            'body' => $data['message'],
        ]);
        $ticket->touch();
        return back()->with('success', 'Reply sent.');
    }

    public function closeTicket(Request $request, SupportTicket $ticket)
    {
        if ($ticket->user_id !== $request->user()->id && !$request->user()->isAdmin()) abort(403);
        $ticket->status = 'closed';
        $ticket->save();
        return back()->with('success', 'Ticket closed.');
    }
}
