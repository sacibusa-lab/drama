class CategoryItem {
  const CategoryItem({required this.id, required this.name, required this.slug, this.icon, this.image});

  final int id;
  final String name;
  final String slug;
  final String? icon;
  final String? image;

  factory CategoryItem.fromJson(Map<String, dynamic> json) => CategoryItem(
        id: (json['id'] as num).toInt(),
        name: json['name'] as String? ?? '',
        slug: json['slug'] as String? ?? '',
        icon: json['icon'] as String?,
        image: json['image'] as String?,
      );
}

class Series {
  const Series({
    required this.id,
    required this.title,
    required this.slug,
    this.synopsis,
    required this.poster,
    this.featuredImage,
    required this.isPremium,
    required this.isFeatured,
    required this.freeEpisodes,
    required this.episodePrice,
    required this.views,
    required this.likes,
    required this.genres,
    required this.episodesCount,
  });

  final int id;
  final String title;
  final String slug;
  final String? synopsis;
  final String poster;
  final String? featuredImage;
  final bool isPremium;
  final bool isFeatured;
  final int freeEpisodes;
  final int episodePrice;
  final int views;
  final int likes;
  final List<String> genres;
  final int episodesCount;

  factory Series.fromJson(Map<String, dynamic> json) => Series(
        id: (json['id'] as num).toInt(),
        title: json['title'] as String? ?? '',
        slug: json['slug'] as String? ?? '',
        synopsis: json['synopsis'] as String?,
        poster: json['poster'] as String? ?? '',
        featuredImage: json['featured_image'] as String?,
        isPremium: json['is_premium'] == true,
        isFeatured: json['is_featured'] == true,
        freeEpisodes: (json['free_episodes'] as num?)?.toInt() ?? 0,
        episodePrice: (json['episode_price'] as num?)?.toInt() ?? 0,
        views: (json['views'] as num?)?.toInt() ?? 0,
        likes: (json['likes'] as num?)?.toInt() ?? 0,
        genres: (json['genres'] as List?)?.map((g) => g.toString()).toList() ?? const [],
        episodesCount: (json['episodes_count'] as num?)?.toInt() ?? 0,
      );
}

class Episode {
  const Episode({
    required this.id,
    required this.seriesId,
    required this.number,
    this.title,
    required this.sourceType,
    this.quality,
    required this.isLocked,
    required this.videoUrl,
    this.embedCode,
  });

  final int id;
  final int seriesId;
  final int number;
  final String? title;
  final String sourceType;
  final String? quality;
  final bool isLocked;
  final String videoUrl;
  final String? embedCode;

  factory Episode.fromJson(Map<String, dynamic> json) => Episode(
        id: (json['id'] as num).toInt(),
        seriesId: (json['series_id'] as num?)?.toInt() ?? 0,
        number: (json['number'] as num?)?.toInt() ?? 1,
        title: json['title'] as String?,
        sourceType: json['source_type'] as String? ?? 'upload',
        quality: json['quality'] as String?,
        isLocked: json['is_locked'] == true,
        videoUrl: json['video_url'] as String? ?? '',
        embedCode: json['embed_code'] as String?,
      );
}

class SeriesDetail {
  const SeriesDetail({
    required this.series,
    required this.episodes,
    required this.isFavorite,
    required this.resumeEpisodeNumber,
    required this.progressMs,
  });

  final Series series;
  final List<Episode> episodes;
  final bool isFavorite;
  final int resumeEpisodeNumber;
  final int progressMs;

  Episode? episodeByNumber(int number) {
    for (final episode in episodes) {
      if (episode.number == number) return episode;
    }
    return episodes.isEmpty ? null : episodes.first;
  }

  factory SeriesDetail.fromJson(Map<String, dynamic> json) => SeriesDetail(
        series: Series.fromJson(json),
        episodes: (json['episodes'] as List? ?? const [])
            .map((e) => Episode.fromJson(Map<String, dynamic>.from(e as Map)))
            .toList(),
        isFavorite: json['is_favorite'] == true,
        resumeEpisodeNumber: (json['resume_episode_number'] as num?)?.toInt() ?? 1,
        progressMs: (json['progress_ms'] as num?)?.toInt() ?? 0,
      );
}
