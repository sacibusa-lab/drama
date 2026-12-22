import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/models.dart';
import '../../core/state.dart';
import '../../widgets/ui.dart';

final reelsProvider = FutureProvider<List<SeriesCard>>((ref) => ref.watch(apiServiceProvider).fetchRecommendations(limit: 15));

class ReelsScreen extends ConsumerStatefulWidget {
  const ReelsScreen({super.key});

  @override
  ConsumerState<ReelsScreen> createState() => _ReelsScreenState();
}

class _ReelsScreenState extends ConsumerState<ReelsScreen> {
  final _controller = PageController();
  int _index = 0;

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final t = ref.watch(l10nProvider).t;
    final reels = ref.watch(reelsProvider);
    return Scaffold(
      backgroundColor: Colors.black,
      body: reels.when(
        loading: () => const LoadingView(),
        error: (error, _) => AppErrorView(message: '$error', retryLabel: t('retry'), onRetry: () => ref.invalidate(reelsProvider)),
        data: (items) {
          if (items.isEmpty) return EmptyState(title: t('no_series_found'));
          return Stack(
            fit: StackFit.expand,
            children: [
              PageView.builder(
                controller: _controller,
                scrollDirection: Axis.vertical,
                itemCount: items.length,
                onPageChanged: (page) => setState(() => _index = page),
                itemBuilder: (context, index) => _ReelPage(series: items[index], onWatch: () => context.push('/watch/${items[index].slug}')),
              ),
              Positioned(
                top: 44,
                left: 6,
                child: IconButton(
                  icon: const Icon(Icons.arrow_back_ios_new_rounded, size: 20, color: Colors.white),
                  onPressed: () => context.canPop() ? context.pop() : context.go('/home'),
                ),
              ),
              Positioned(
                top: 50,
                left: 0,
                right: 0,
                child: Center(
                  child: Text('${_index + 1}/${items.length}', style: const TextStyle(color: Colors.white70, fontSize: 12)),
                ),
              ),
            ],
          );
        },
      ),
    );
  }
}

class _ReelPage extends StatelessWidget {
  const _ReelPage({required this.series, required this.onWatch});

  final SeriesCard series;
  final VoidCallback onWatch;

  @override
  Widget build(BuildContext context) {
    return Stack(
      fit: StackFit.expand,
      children: [
        AppImage(url: series.image.isNotEmpty ? series.image : series.cover),
        Container(
          decoration: BoxDecoration(
            gradient: LinearGradient(
              begin: Alignment.topCenter,
              end: Alignment.bottomCenter,
              colors: [Colors.transparent, Colors.black.withValues(alpha: 0.86)],
              stops: const [0.45, 1],
            ),
          ),
        ),
        Positioned(
          left: 18,
          right: 18,
          bottom: 34,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(series.title, style: const TextStyle(fontSize: 21, fontWeight: FontWeight.w700)),
              const SizedBox(height: 8),
              if (series.synopsis.isNotEmpty)
                Text(series.synopsis, maxLines: 3, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 13, height: 1.45, color: Color(0xFFC9C9D6))),
              const SizedBox(height: 14),
              Wrap(
                spacing: 6,
                children: [
                  for (final genre in (series.genres.isEmpty ? [series.genre] : series.genres).where((g) => g.isNotEmpty).take(3))
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                      decoration: BoxDecoration(color: Colors.white12, borderRadius: BorderRadius.circular(12)),
                      child: Text(genre, style: const TextStyle(fontSize: 11)),
                    ),
                ],
              ),
              const SizedBox(height: 16),
              FilledButton.icon(
                onPressed: onWatch,
                icon: const Icon(Icons.play_arrow_rounded),
                label: const Text('Watch Now'),
              ),
            ],
          ),
        ),
      ],
    );
  }
}
