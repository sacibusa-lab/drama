<?php

namespace App\Support;

use App\Models\Checkin;
use App\Models\Episode;
use App\Models\EpisodeUnlock;
use App\Models\Favorite;
use App\Models\RewardTask;
use App\Models\Series;
use App\Models\SeriesLike;
use App\Models\User;
use App\Models\WatchHistory;
use Illuminate\Support\Carbon;

/**
 * Builds the JSON payloads of the mobile API (same shapes as the original DrameReel app).
 */
class AppPresenter
{
    public static function platform(): string
    {
        return (string) (request()->attributes->get('app_platform') ?: request()->query('platform', 'android'));
    }

    public static function url(?string $path): string
    {
        if (! $path) {
            return '';
        }
        return str_starts_with($path, 'http://') || str_starts_with($path, 'https://') ? $path : asset($path);
    }

    public static function iso($date): ?string
    {
        if (! $date) {
            return null;
        }
        return $date instanceof \DateTimeInterface ? $date->format('c') : Carbon::parse($date)->format('c');
    }

    public static function user(User $user, string $variant = 'me'): array
    {
        if ($variant === 'auth') {
            return [
                'id' => $user->id,
                'user_code' => $user->uid,
                'name' => $user->name,
                'email' => $user->email,
                'username' => $user->username,
                'phone' => $user->phone,
                'coins_balance' => (int) $user->coins,
                'auth_provider' => $user->provider ?: 'email',
                'status' => $user->is_banned ? 'banned' : ($user->status ?: 'active'),
                'email_verified' => (bool) $user->email_verified_at,
                'joined_at' => $user->created_at?->format('Y-m-d H:i:s'),
                'avatar_url' => $user->avatar_url,
            ];
        }

        $lastCheckin = Checkin::where('user_id', $user->id)->orderByDesc('checked_on')->first();

        $data = [
            'id' => $user->id,
            'user_code' => $user->uid,
            'name' => $user->name,
            'email' => $user->email,
            'username' => $user->username,
            'phone' => $user->phone,
            'coins_balance' => (int) $user->coins,
        ];
        if ($variant === 'me') {
            $data['membership_expires_at'] = $user->vip_expires_at?->format('c');
        }
        $data['last_checkin_date'] = $lastCheckin?->checked_on?->toDateString();
        $data['checkin_streak'] = self::checkinStreak($user);
        if ($variant === 'me') {
            $data['auth_provider'] = $user->provider ?: 'email';
        }
        $data['status'] = $user->is_banned ? 'banned' : ($user->status ?: 'active');
        $data['email_verified'] = (bool) $user->email_verified_at;
        $data['joined_at'] = $user->created_at?->format('Y-m-d H:i:s');
        $data['avatar_url'] = $user->avatar_url;
        $data['two_factor_enabled'] = (bool) $user->two_factor_confirmed_at;
        if ($variant === 'me') {
            $data['available_rewards_coins'] = self::availableRewardsCoins($user);
        }

        return $data;
    }

    public static function checkinStreak(User $user): int
    {
        $dates = Checkin::where('user_id', $user->id)
            ->orderByDesc('checked_on')
            ->limit(60)
            ->pluck('checked_on')
            ->map(fn ($date) => Carbon::parse($date)->toDateString())
            ->all();

        if (! $dates) {
            return 0;
        }

        $streak = 1;
        $cursor = Carbon::parse($dates[0]);
        foreach (array_slice($dates, 1) as $date) {
            $previous = Carbon::parse($date);
            if ($cursor->copy()->subDay()->toDateString() !== $previous->toDateString()) {
                break;
            }
            $streak++;
            $cursor = $previous;
        }

        return $streak;
    }

    public static function checkinState(User $user): array
    {
        $today = Checkin::where('user_id', $user->id)->whereDate('checked_on', today())->first();
        $last = Checkin::where('user_id', $user->id)->orderByDesc('checked_on')->first();

        $streak = 0;
        $broken = false;
        if ($last) {
            $lastDate = Carbon::parse($last->checked_on);
            if ($lastDate->isToday() || $lastDate->isYesterday()) {
                $streak = $lastDate->isToday() ? (int) $last->day : (int) $last->day;
            } else {
                $broken = true;
            }
        }

        $nextStreak = $streak >= 7 ? 1 : $streak + 1;
        if ($today) {
            $nextStreak = $today->day >= 7 ? 1 : $today->day + 1;
        }

        return [
            'claimed_today' => (bool) $today,
            'streak' => $today ? (int) $today->day : $streak,
            'next_streak' => $nextStreak,
            'day' => $nextStreak,
            'broken' => $broken,
        ];
    }

    public static function checkinSchedule(): array
    {
        $schedule = [];
        for ($day = 1; $day <= 7; $day++) {
            $schedule[] = (int) setting('reward_day_'.$day, $day * 10);
        }
        return $schedule;
    }

    public static function availableRewardsCoins(User $user): int
    {
        $platform = self::platform();
        $tasks = RewardTask::where('is_active', true)->where('platform', $platform)->sum('reward_coins');
        $state = self::checkinState($user);
        $schedule = self::checkinSchedule();
        $checkin = $state['claimed_today'] ? 0 : (int) ($schedule[$state['day'] - 1] ?? 0);

        return (int) $tasks + $checkin;
    }

    public static function seriesCard(Series $series, bool $genres = false, bool $freeEpisodes = false): array
    {
        $card = [
            'id' => $series->id,
            'slug' => $series->slug,
            'title' => $series->title,
            'is_premium' => (bool) $series->is_premium,
            'content_rating' => $series->content_rating ?: 'all',
            'is_featured' => (bool) $series->is_featured,
            'is_dubbed' => (bool) $series->is_dubbed,
            'initial_views' => (int) $series->views,
            'poster_url' => self::url($series->poster),
            'featured_image_url' => self::url($series->featured_image) ?: self::url($series->poster),
            'logo_url' => self::url($series->logo),
        ];
        if ($genres) {
            $card['genres'] = $series->relationLoaded('categories')
                ? $series->categories->pluck('name')->values()->all()
                : $series->categories()->pluck('name')->all();
        }
        if ($freeEpisodes) {
            $card['free_episodes'] = (int) $series->free_episodes;
        }

        return $card;
    }

    public static function searchCard(Series $series, int $searchCount = 0): array
    {
        return [
            'id' => $series->id,
            'slug' => $series->slug,
            'title' => $series->title,
            'synopsis' => (string) $series->synopsis,
            'genre' => (string) optional($series->categories->first())->name,
            'is_premium' => (bool) $series->is_premium,
            'content_rating' => $series->content_rating ?: 'all',
            'is_featured' => (bool) $series->is_featured,
            'is_dubbed' => (bool) $series->is_dubbed,
            'initial_views' => (int) $series->views,
            'search_count' => $searchCount,
            'poster_url' => self::url($series->poster),
            'featured_image_url' => self::url($series->featured_image) ?: self::url($series->poster),
            'logo_url' => self::url($series->logo),
        ];
    }

    public static function recommendationCard(Series $series, int $episodeNumber = 1): array
    {
        return [
            'id' => $series->id,
            'slug' => $series->slug,
            'title' => $series->title,
            'synopsis' => (string) $series->synopsis,
            'genres' => $series->categories->pluck('name')->values()->all(),
            'is_premium' => (bool) $series->is_premium,
            'content_rating' => $series->content_rating ?: 'all',
            'is_featured' => (bool) $series->is_featured,
            'is_dubbed' => (bool) $series->is_dubbed,
            'initial_views' => (int) $series->views,
            'poster_url' => self::url($series->poster),
            'featured_image_url' => self::url($series->featured_image) ?: self::url($series->poster),
            'logo_url' => self::url($series->logo),
            'watch' => ['slug' => $series->slug, 'episode_number' => $episodeNumber],
        ];
    }

    public static function watchSeries(Series $series, ?User $user): array
    {
        $liked = $user ? SeriesLike::where('user_id', $user->id)->where('series_id', $series->id)->exists() : false;
        $favorited = $user ? Favorite::where('user_id', $user->id)->where('series_id', $series->id)->exists() : false;

        return [
            'id' => $series->id,
            'slug' => $series->slug,
            'title' => $series->title,
            'synopsis' => (string) $series->synopsis,
            'genres' => $series->categories->pluck('name')->values()->all(),
            'is_premium' => (bool) $series->is_premium,
            'content_rating' => $series->content_rating ?: 'all',
            'is_featured' => (bool) $series->is_featured,
            'is_dubbed' => (bool) $series->is_dubbed,
            'free_episodes' => (int) $series->free_episodes,
            'initial_views' => (int) $series->views,
            'views_count' => (int) $series->views,
            'poster_url' => self::url($series->poster),
            'featured_image_url' => self::url($series->featured_image) ?: self::url($series->poster),
            'logo_url' => self::url($series->logo),
            'likes_count' => (int) $series->likes,
            'is_liked' => $liked,
            'is_favorited' => $favorited,
        ];
    }

    public static function episode(Series $series, Episode $episode, ?User $user, array $unlockIds, bool $vip, bool $signed = true): array
    {
        $isFree = ! $series->is_premium || $episode->number <= (int) $series->free_episodes;
        $isUnlocked = $isFree || $vip || in_array($episode->id, $unlockIds, true);
        $url = '';
        $sources = [];

        if ($isUnlocked && $signed) {
            if ($episode->source_type === 'embed' && $episode->embed_code) {
                $url = (string) $episode->video_url;
                $sources[] = ['quality' => $episode->quality ?: 'auto', 'source_type' => 'embed', 'source_url' => (string) $episode->embed_code];
            } else {
                $url = episode_stream_url($episode, $user);
                $sources[] = ['quality' => $episode->quality ?: '1080p', 'source_type' => 'upload', 'source_url' => $url];
            }
        }

        return [
            'id' => $episode->id,
            'episode_number' => (int) $episode->number,
            'is_free' => (bool) $isFree,
            'is_unlocked' => (bool) $isUnlocked,
            'video_url' => $url,
            'sources' => $sources,
        ];
    }

    public static function unlockedEpisodeIds(?User $user): array
    {
        return $user ? EpisodeUnlock::where('user_id', $user->id)->pluck('episode_id')->all() : [];
    }

    public static function resumeFor(?User $user, Series $series): ?WatchHistory
    {
        if (! $user) {
            return null;
        }
        return WatchHistory::where('user_id', $user->id)->where('series_id', $series->id)->orderByDesc('watched_at')->first();
    }
}
