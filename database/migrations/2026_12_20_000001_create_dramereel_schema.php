<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('uid')->nullable()->unique()->after('id');
            $table->string('username')->nullable()->after('name');
            $table->string('phone')->nullable()->after('email');
            $table->string('avatar')->nullable();
            $table->string('role')->default('user')->index();
            $table->unsignedBigInteger('role_id')->nullable();
            $table->integer('coins')->default(10);
            $table->integer('bonus_coins')->default(0);
            $table->timestamp('vip_expires_at')->nullable();
            $table->boolean('is_banned')->default(false);
            $table->string('provider')->default('email');
            $table->string('provider_id')->nullable();
            $table->string('signup_source')->default('Web');
            $table->string('referral_code')->nullable()->unique();
            $table->unsignedBigInteger('referred_by')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->json('two_factor_secret')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->json('permissions')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('icon')->default('clapperboard');
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('series', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->longText('synopsis')->nullable();
            $table->string('poster')->nullable();
            $table->string('featured_image')->nullable();
            $table->string('logo')->nullable();
            $table->boolean('is_premium')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_dubbed')->default(false);
            $table->string('status')->default('active');
            $table->string('content_rating')->default('all');
            $table->integer('free_episodes')->default(0);
            $table->unsignedBigInteger('views')->default(0);
            $table->unsignedBigInteger('likes')->default(0);
            $table->integer('episode_price')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_keywords')->nullable();
            $table->text('meta_description')->nullable();
            $table->json('plot_tags')->nullable();
            $table->json('languages')->nullable();
            $table->json('title_translations')->nullable();
            $table->json('synopsis_translations')->nullable();
            $table->timestamps();
        });

        Schema::create('category_series', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('series_id')->constrained('series')->cascadeOnDelete();
            $table->unique(['category_id', 'series_id']);
        });

        Schema::create('episodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('series_id')->constrained('series')->cascadeOnDelete();
            $table->integer('number');
            $table->string('title')->nullable();
            $table->string('video_path')->nullable();
            $table->text('video_url')->nullable();
            $table->text('embed_code')->nullable();
            $table->string('source_type')->default('upload');
            $table->string('quality')->default('1080p');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['series_id', 'number']);
        });

        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('series_id')->constrained('series')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'series_id']);
        });

        Schema::create('series_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('series_id')->constrained('series')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'series_id']);
        });

        Schema::create('watch_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('series_id')->constrained('series')->cascadeOnDelete();
            $table->foreignId('episode_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('progress_ms')->default(0);
            $table->unsignedBigInteger('duration_ms')->default(0);
            $table->timestamp('watched_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'series_id']);
        });

        Schema::create('episode_unlocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('episode_id')->constrained()->cascadeOnDelete();
            $table->string('method')->default('coins');
            $table->integer('coins_spent')->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'episode_id']);
        });

        Schema::create('coin_packages', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->integer('coins');
            $table->decimal('price_amount', 10, 2)->default(0);
            $table->string('price_currency', 3)->default('USD');
            $table->integer('bonus_coins')->nullable();
            $table->timestamp('bonus_starts_at')->nullable();
            $table->timestamp('bonus_ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('membership_packages', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->integer('days');
            $table->text('description')->nullable();
            $table->decimal('amount', 10, 2)->default(0);
            $table->decimal('promo_amount', 10, 2)->nullable();
            $table->timestamp('promo_starts_at')->nullable();
            $table->timestamp('promo_ends_at')->nullable();
            $table->string('currency', 3)->default('USD');
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type')->default('coins');
            $table->unsignedBigInteger('package_id')->nullable();
            $table->string('package_name')->nullable();
            $table->integer('coins')->default(0);
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->string('gateway')->nullable();
            $table->string('status')->default('pending');
            $table->string('provider_ref')->nullable();
            $table->string('provider_order_id')->nullable();
            $table->string('provider_payment_id')->nullable();
            $table->json('payload')->nullable();
            $table->text('admin_note')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('reward_tasks', function (Blueprint $table) {
            $table->id();
            $table->string('platform')->default('web');
            $table->string('title');
            $table->string('type')->default('ad');
            $table->integer('reward_coins')->default(0);
            $table->text('target_url')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('reward_task_completions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reward_task_id')->constrained('reward_tasks')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'reward_task_id', 'created_at']);
        });

        Schema::create('checkins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('checked_on');
            $table->integer('day');
            $table->integer('coins');
            $table->timestamps();
            $table->unique(['user_id', 'checked_on']);
        });

        Schema::create('static_pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->longText('content')->nullable();
            $table->boolean('show_in_footer')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('subject');
            $table->string('status')->default('open');
            $table->timestamps();
        });

        Schema::create('support_ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sender_type')->default('user');
            $table->longText('body');
            $table->timestamps();
        });

        Schema::create('episode_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('episode_id')->constrained()->cascadeOnDelete();
            $table->foreignId('series_id')->constrained('series')->cascadeOnDelete();
            $table->string('reason');
            $table->text('details')->nullable();
            $table->string('status')->default('pending');
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('push_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body');
            $table->text('image_url')->nullable();
            $table->text('action_url')->nullable();
            $table->string('audience')->default('all');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('dispatched');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('media_folders', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->timestamps();
        });

        Schema::create('media_files', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('media_folder_id')->nullable();
            $table->string('name');
            $table->string('path');
            $table->string('disk')->default('public');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->timestamps();
        });

        Schema::create('languages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->string('flag')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('language_id')->constrained()->cascadeOnDelete();
            $table->string('key', 255);
            $table->longText('value')->nullable();
            $table->timestamps();
            $table->unique(['language_id', 'key']);
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->longText('value')->nullable();
            $table->string('group')->default('general');
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name')->nullable();
            $table->string('event')->index();
            $table->text('description');
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
        });

        Schema::create('user_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('platform')->default('web');
            $table->string('device')->nullable();
            $table->string('name')->nullable();
            $table->string('app_version')->nullable();
            $table->boolean('is_physical')->default(false);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        Schema::create('referrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inviter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('invitee_id')->constrained('users')->cascadeOnDelete();
            $table->string('code');
            $table->integer('inviter_coins')->default(0);
            $table->integer('invitee_coins')->default(0);
            $table->timestamps();
            $table->unique('invitee_id');
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'notifications','referrals','user_devices','activity_logs','settings','translations','languages',
            'media_files','media_folders','push_notifications','episode_reports','support_ticket_messages',
            'support_tickets','static_pages','checkins','reward_task_completions','reward_tasks','transactions',
            'membership_packages','coin_packages','episode_unlocks','watch_histories','series_likes','favorites',
            'episodes','category_series','series','categories','roles'
        ] as $t) Schema::dropIfExists($t);

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'uid','username','phone','avatar','role','role_id','coins','bonus_coins','vip_expires_at',
                'is_banned','provider','provider_id','signup_source','referral_code','referred_by',
                'last_seen_at','two_factor_secret','two_factor_confirmed_at',
            ]);
        });
    }
};
