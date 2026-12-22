import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';

import '../models/catalog.dart';

class SeriesPosterCard extends StatelessWidget {
  const SeriesPosterCard({super.key, required this.series, this.width = 130, required this.onTap});

  final Series series;
  final double? width;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final card = InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            ClipRRect(
              borderRadius: BorderRadius.circular(12),
              child: AspectRatio(
                aspectRatio: 2 / 3,
                child: Stack(
                  fit: StackFit.expand,
                  children: [
                    CachedNetworkImage(
                      imageUrl: series.poster,
                      fit: BoxFit.cover,
                      placeholder: (context, url) => const ColoredBox(color: Color(0xFF14141C)),
                      errorWidget: (context, url, error) => const ColoredBox(
                        color: Color(0xFF14141C),
                        child: Icon(Icons.movie_outlined, color: Colors.white24),
                      ),
                    ),
                    if (series.isPremium)
                      Positioned(
                        top: 6,
                        left: 6,
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                          decoration: BoxDecoration(
                            color: theme.colorScheme.primary,
                            borderRadius: BorderRadius.circular(6),
                          ),
                          child: const Text('PREMIUM', style: TextStyle(fontSize: 9, fontWeight: FontWeight.w800, color: Colors.white)),
                        ),
                      ),
                    if (series.episodesCount > 0)
                      Positioned(
                        bottom: 6,
                        right: 6,
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                          decoration: BoxDecoration(
                            color: Colors.black.withValues(alpha: 0.65),
                            borderRadius: BorderRadius.circular(6),
                          ),
                          child: Text('${series.episodesCount} EP', style: const TextStyle(fontSize: 9, fontWeight: FontWeight.w700, color: Colors.white)),
                        ),
                      ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 6),
            Text(
              series.title,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600),
            ),
          ],
        ),
      );
    return width == null ? card : SizedBox(width: width, child: card);
  }
}
