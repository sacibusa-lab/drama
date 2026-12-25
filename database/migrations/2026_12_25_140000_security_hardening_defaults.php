<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Security defaults for existing installs:
 * - reward ads must be confirmed by the AdMob SSV callback before an unlock is granted
 * - store webhooks (Google Play / App Store) require a secret token in the URL
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        if (trim((string) DB::table('settings')->where('key', 'store_webhook_token')->value('value')) === '') {
            DB::table('settings')->updateOrInsert(
                ['key' => 'store_webhook_token'],
                ['value' => Str::random(40), 'group' => 'payments', 'updated_at' => $now, 'created_at' => $now]
            );
        }

        $ssv = DB::table('settings')->where('key', 'ad_ssv_required')->value('value');
        if ($ssv !== '1') {
            DB::table('settings')->updateOrInsert(
                ['key' => 'ad_ssv_required'],
                ['value' => '1', 'group' => 'monetization', 'updated_at' => $now, 'created_at' => $now]
            );
        }
    }

    public function down(): void
    {
        // Security defaults are not reverted.
    }
};
