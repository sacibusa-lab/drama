<?php

namespace App\Support;

use App\Models\Episode;
use App\Models\Series;
use App\Models\User;

class ApiPresenter
{
    public static function user(User $user): array
    {
        return [
            'id' => $user->id,
            'uid' => $user->uid,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'phone' => $user->phone,
            'avatar' => $user->avatar_url,
            'coins' => (int) $user->coins,
            'bonus_coins' => (int) $user->bonus_coins,
            'vip' => $user->isVip(),
            'vip_expires_at' => $user->vip_expires_at?->toIso8601String(),
            'referral_code' => $user->referral_code ?: $user->uid,
            'email_verified' => (bool) $user->email_verified_at,
            'created_at' => $user->created_at?->toIso8601String(),
        ];
    }

    public static function seriesCard(Series $series): array
    {
        return [
            'id' => $series->id,
            'title' => $series->title,
            'slug' => $series->slug,
            'synopsis' => $series->synopsis,
            'poster' => $series->poster_url,
            'featured_image' => $series->featured_image_url,
            'is_premium' => (bool) $series->is_premium,
            'is_featured' => (bool) $series->is_featured,
            'is_dubbed' => (bool) $series->is_dubbed,
            'content_rating' => $series->content_rating,
            'free_episodes' => (int) $series->free_episodes,
            'episode_price' => (int) $series->episode_price,
            'views' => (int) $series->views,
            'likes' => (int) $series->likes,
            'genres' => $series->relationLoaded('categories') ? $series->categories->pluck('name')->values()->all() : [],
            'episodes_count' => $series->relationLoaded('episodes')
                ? $series->episodes->count()
                : (isset($series->episodes_count) ? (int) $series->episodes_count : 0),
            'created_at' => $series->created_at?->toIso8601String(),
        ];
    }

    public static function episode(Episode $episode, bool $locked, ?User $user = null): array
    {
        $isEmbed = $episode->source_type === 'embed';
        $videoUrl = '';
        if (! $locked) {
            $videoUrl = $isEmbed ? (string) $episode->video_url : episode_stream_url($episode, $user);
        }
        return [
            'id' => $episode->id,
            'series_id' => $episode->series_id,
            'number' => (int) $episode->number,
            'title' => $episode->title,
            'source_type' => $episode->source_type,
            'quality' => $episode->quality,
            'is_locked' => $locked,
            'video_url' => $videoUrl,
            'embed_code' => $isEmbed ? $episode->embed_code : null,
        ];
    }

    public static function seriesDetail(Series $series, ?User $user = null): array
    {
        $episodes = $series->relationLoaded('episodes') ? $series->episodes : $series->episodes()->get();
        $unlockIds = $user ? \App\Models\EpisodeUnlock::where('user_id', $user->id)->pluck('episode_id')->all() : [];
        $favorite = $user ? \App\Models\Favorite::where('user_id', $user->id)->where('series_id', $series->id)->exists() : false;
        $history = $user ? \App\Models\WatchHistory::where('user_id', $user->id)->where('series_id', $series->id)->first() : null;

        $data = self::seriesCard($series);
        $data['episodes'] = $episodes->map(function (Episode $episode) use ($series, $user, $unlockIds) {
            $locked = episode_is_locked($series, $episode, $user, $unlockIds);
            return self::episode($episode, $locked, $user);
        })->values()->all();
        $data['is_favorite'] = $favorite;
        $data['resume_episode_number'] = $history ? (int) ($episodes->firstWhere('id', $history->episode_id)?->number ?? 1) : 1;
        $data['progress_ms'] = $history ? (int) $history->progress_ms : 0;
        return $data;
    }
}
