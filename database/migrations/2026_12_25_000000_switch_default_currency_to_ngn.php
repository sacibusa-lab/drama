<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }
        DB::statement("ALTER TABLE coin_packages MODIFY price_currency VARCHAR(3) NOT NULL DEFAULT 'NGN'");
        DB::statement("ALTER TABLE membership_packages MODIFY currency VARCHAR(3) NOT NULL DEFAULT 'NGN'");
        DB::statement("ALTER TABLE transactions MODIFY currency VARCHAR(3) NOT NULL DEFAULT 'NGN'");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }
        DB::statement("ALTER TABLE coin_packages MODIFY price_currency VARCHAR(3) NOT NULL DEFAULT 'USD'");
        DB::statement("ALTER TABLE membership_packages MODIFY currency VARCHAR(3) NOT NULL DEFAULT 'USD'");
        DB::statement("ALTER TABLE transactions MODIFY currency VARCHAR(3) NOT NULL DEFAULT 'USD'");
    }
};
