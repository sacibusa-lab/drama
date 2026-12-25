<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Deployments cloned before the Naira switch still keep USD on existing packages and
 * settings, which Paystack rejects with "Currency not supported by merchant".
 * Move those rows to NGN (amounts are left untouched).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')
            ->whereIn('key', ['currency', 'store_currency'])
            ->where('value', 'USD')
            ->update(['value' => 'NGN', 'updated_at' => now()]);
        DB::table('coin_packages')->where('price_currency', 'USD')->update(['price_currency' => 'NGN']);
        DB::table('membership_packages')->where('currency', 'USD')->update(['currency' => 'NGN']);
    }

    public function down(): void
    {
        // Currency labels are admin-managed data; nothing to restore.
    }
};
