<?php

namespace App\Http\Controllers;

use App\Models\AdBooking;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdvertiseController extends Controller
{
    public function index()
    {
        return view('public.advertise', [
            'packages' => sponsor_packages(),
            'intro' => setting('sponsor_page_intro', 'Reach a young, binge-watching drama audience. Pick a placement, pay online and your ad goes live within 24 hours.'),
        ]);
    }

    public function book(Request $request)
    {
        $packages = collect(sponsor_packages())->keyBy('key');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'company' => ['nullable', 'string', 'max:120'],
            'package' => ['required', 'string', 'in:'.$packages->keys()->implode(',')],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $package = $packages[$data['package']];
        $user = $request->user();
        $gateway = $this->webGateway();
        if ($gateway === null) {
            return back()->withInput()->with('error', 'Online payment is not available right now. Please contact '.setting('support_email', 'support@mail.com').'.');
        }
        if ((float) $package['price'] <= 0) {
            return back()->withInput()->with('error', 'This package has no price configured yet.');
        }
        $currency = (string) (setting('store_currency', setting('currency', 'NGN')) ?: 'NGN');
        $booking = AdBooking::create([
            'user_id' => $user->id,
            'name' => $data['name'],
            'email' => $data['email'],
            'company' => $data['company'] ?? null,
            'package_key' => $package['key'],
            'package_name' => $package['name'],
            'placement' => $package['placement'],
            'amount' => $package['price'],
            'currency' => $currency,
            'days' => max(1, (int) $package['days']),
            'note' => $data['note'] ?? null,
            'status' => 'pending',
        ]);
        $transaction = Transaction::create([
            'id' => (string) Str::ulid(),
            'user_id' => $user->id,
            'type' => 'sponsorship',
            'package_id' => null,
            'package_name' => $package['name'],
            'coins' => 0,
            'amount' => $package['price'],
            'currency' => $currency,
            'gateway' => $gateway,
            'status' => 'pending',
            'provider_ref' => strtoupper($gateway).'-'.strtoupper((string) Str::ulid()),
            'payload' => ['ad_booking_id' => $booking->id, 'placement' => $package['placement'], 'days' => max(1, (int) $package['days'])],
        ]);
        $booking->update(['transaction_id' => $transaction->id]);
        log_activity('create', 'Advertising booking #'.$booking->id.' ('.$package['name'].') created.', $user);

        return redirect('/wallet/pay/'.$transaction->id);
    }

    private function webGateway(): ?string
    {
        $config = payment_gateways_config();
        foreach (['paystack', 'stripe', 'flutterwave', 'razorpay', 'paypal'] as $key) {
            $cfg = $config[$key] ?? [];
            if (! empty($cfg['enabled']) && in_array('web', (array) ($cfg['platforms'] ?? []), true)) {
                return $key;
            }
        }

        return null;
    }
}
