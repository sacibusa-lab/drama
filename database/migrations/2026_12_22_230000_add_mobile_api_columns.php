<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_devices', function (Blueprint $table) {
            if (! Schema::hasColumn('user_devices', 'device_uid')) {
                $table->string('device_uid')->nullable()->after('user_id');
            }
            foreach (['ip_address', 'login_method', 'brand', 'model', 'device_name', 'os_version', 'system_name', 'app_build'] as $column) {
                if (! Schema::hasColumn('user_devices', $column)) {
                    $table->string($column)->nullable();
                }
            }
            if (! Schema::hasColumn('user_devices', 'is_physical_device')) {
                $table->boolean('is_physical_device')->default(false);
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'notification_settings')) {
                $table->json('notification_settings')->nullable();
            }
            if (! Schema::hasColumn('users', 'pending_2fa_challenge')) {
                $table->string('pending_2fa_challenge', 120)->nullable();
            }
        });

        Schema::table('support_tickets', function (Blueprint $table) {
            if (! Schema::hasColumn('support_tickets', 'last_message_at')) {
                $table->timestamp('last_message_at')->nullable();
            }
            if (! Schema::hasColumn('support_tickets', 'closed_at')) {
                $table->timestamp('closed_at')->nullable();
            }
        });

        if (! Schema::hasTable('ad_tickets')) {
            Schema::create('ad_tickets', function (Blueprint $table) {
                $table->id();
                $table->string('ticket', 80)->unique();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('type', 20);
                $table->unsignedBigInteger('target_id');
                $table->boolean('rewarded')->default(false);
                $table->timestamp('rewarded_at')->nullable();
                $table->timestamps();
                $table->index(['user_id', 'type', 'target_id']);
            });
        }

        if (! Schema::hasTable('search_tracks')) {
            Schema::create('search_tracks', function (Blueprint $table) {
                $table->id();
                $table->string('term')->index();
                $table->unsignedBigInteger('series_id')->nullable();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('search_tracks');
        Schema::dropIfExists('ad_tickets');

        Schema::table('support_tickets', function (Blueprint $table) {
            foreach (['last_message_at', 'closed_at'] as $column) {
                if (Schema::hasColumn('support_tickets', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('users', function (Blueprint $table) {
            foreach (['notification_settings', 'pending_2fa_challenge'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('user_devices', function (Blueprint $table) {
            foreach (['device_uid', 'ip_address', 'login_method', 'brand', 'model', 'device_name', 'os_version', 'system_name', 'app_build', 'is_physical_device'] as $column) {
                if (Schema::hasColumn('user_devices', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
