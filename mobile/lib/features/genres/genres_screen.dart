import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/models.dart';
import '../../core/state.dart';
import '../../widgets/ui.dart';

final genresProvider = FutureProvider<List<GenreSection>>((ref) => ref.watch(apiServiceProvider).fetchGenres());

class GenresScreen extends ConsumerWidget {
  const GenresScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = ref.watch(l10nProvider).t;
    final genres = ref.watch(genresProvider);
    return Scaffold(
      appBar: AppBar(
        title: Text(t('genres'), style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w700)),
        actions: [IconButton(icon: const Icon(Icons.search_rounded), onPressed: () => context.push('/search'))],
      ),
      body: genres.when(
        loading: () => const LoadingView(),
        error: (error, _) => AppErrorView(message: '$error', retryLabel: t('retry'), onRetry: () => ref.invalidate(genresProvider)),
        data: (sections) => RefreshIndicator(
          onRefresh: () async {
            ref.invalidate(genresProvider);
            await ref.read(genresProvider.future);
          },
          child: ListView.builder(
            padding: const EdgeInsets.only(bottom: 40),
            itemCount: sections.length,
            itemBuilder: (context, index) {
              final section = sections[index];
              return Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  SectionHeader(
                    title: section.title,
                    moreLabel: t('view_all'),
                    onMore: () => context.push('/genre/${section.category.slug}?title=${Uri.encodeComponent(section.title)}'),
                  ),
                  SizedBox(
                    height: 208,
                    child: ListView.separated(
                      scrollDirection: Axis.horizontal,
                      padding: const EdgeInsets.symmetric(horizontal: 16),
                      itemCount: section.items.length,
                      separatorBuilder: (_, _) => const SizedBox(width: 12),
                      itemBuilder: (context, i) {
                        final series = section.items[i];
                        return SeriesPosterCard(series: series, onTap: () => context.push('/watch/${series.slug}'));
                      },
                    ),
                  ),
                ],
              );
            },
          ),
        ),
      ),
    );
  }
}

class GenreSeriesList {
  const GenreSeriesList(this.items);
  final List<SeriesCard> items;
}
