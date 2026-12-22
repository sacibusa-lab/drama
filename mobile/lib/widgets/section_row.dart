import 'package:flutter/material.dart';

import '../models/catalog.dart';
import 'series_poster_card.dart';

class SeriesSectionRow extends StatelessWidget {
  const SeriesSectionRow({super.key, required this.title, required this.series, required this.onOpen});

  final String title;
  final List<Series> series;
  final void Function(Series series) onOpen;

  @override
  Widget build(BuildContext context) {
    if (series.isEmpty) return const SizedBox.shrink();
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 20, 16, 10),
          child: Text(title, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
        ),
        SizedBox(
          height: 218,
          child: ListView.separated(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            scrollDirection: Axis.horizontal,
            itemCount: series.length,
            separatorBuilder: (context, index) => const SizedBox(width: 10),
            itemBuilder: (context, index) => SeriesPosterCard(
              series: series[index],
              onTap: () => onOpen(series[index]),
            ),
          ),
        ),
      ],
    );
  }
}
