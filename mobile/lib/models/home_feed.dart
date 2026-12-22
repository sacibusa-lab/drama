import 'catalog.dart';

class ContinueWatchingItem {
  const ContinueWatchingItem({
    required this.series,
    required this.episodeId,
    required this.episodeNumber,
    required this.progressMs,
    required this.durationMs,
    this.watchedAt,
  });

  final Series series;
  final int episodeId;
  final int episodeNumber;
  final int progressMs;
  final int durationMs;
  final DateTime? watchedAt;

  double get progress => durationMs <= 0 ? 0 : (progressMs / durationMs).clamp(0, 1).toDouble();

  factory ContinueWatchingItem.fromJson(Map<String, dynamic> json) => ContinueWatchingItem(
        series: Series.fromJson(Map<String, dynamic>.from(json['series'] as Map)),
        episodeId: (json['episode_id'] as num?)?.toInt() ?? 0,
        episodeNumber: (json['episode_number'] as num?)?.toInt() ?? 1,
        progressMs: (json['progress_ms'] as num?)?.toInt() ?? 0,
        durationMs: (json['duration_ms'] as num?)?.toInt() ?? 0,
        watchedAt: json['watched_at'] == null ? null : DateTime.tryParse(json['watched_at'] as String),
      );
}

class HomeFeed {
  const HomeFeed({
    required this.featured,
    required this.trending,
    required this.latest,
    required this.continueWatching,
    required this.categories,
  });

  final List<Series> featured;
  final List<Series> trending;
  final List<Series> latest;
  final List<ContinueWatchingItem> continueWatching;
  final List<CategoryItem> categories;

  factory HomeFeed.fromJson(Map<String, dynamic> json) => HomeFeed(
        featured: _seriesList(json['featured']),
        trending: _seriesList(json['trending']),
        latest: _seriesList(json['latest']),
        continueWatching: (json['continue_watching'] as List? ?? const [])
            .map((e) => ContinueWatchingItem.fromJson(Map<String, dynamic>.from(e as Map)))
            .toList(),
        categories: (json['categories'] as List? ?? const [])
            .map((e) => CategoryItem.fromJson(Map<String, dynamic>.from(e as Map)))
            .toList(),
      );

  static List<Series> _seriesList(dynamic value) => (value as List? ?? const [])
      .map((e) => Series.fromJson(Map<String, dynamic>.from(e as Map)))
      .toList();
}
