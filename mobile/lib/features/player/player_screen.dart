import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:video_player/video_player.dart';

import '../../core/auth_controller.dart';
import '../../core/theme.dart';
import '../../models/catalog.dart';
import '../../services/api_service.dart';

class PlayerScreen extends ConsumerStatefulWidget {
  const PlayerScreen({super.key, required this.series, required this.episode, required this.videoUrl});

  final Series series;
  final Episode episode;
  final String videoUrl;

  @override
  ConsumerState<PlayerScreen> createState() => _PlayerScreenState();
}

class _PlayerScreenState extends ConsumerState<PlayerScreen> {
  VideoPlayerController? _controller;
  Timer? _progressTimer;
  String? _error;
  bool _initializing = true;
  late final ApiService _api;
  late final bool _authed;

  @override
  void initState() {
    super.initState();
    _api = ref.read(apiServiceProvider);
    _authed = ref.read(authControllerProvider).isAuthenticated;
    _init();
  }

  Future<void> _init() async {
    final controller = VideoPlayerController.networkUrl(Uri.parse(widget.videoUrl));
    _controller = controller;
    try {
      await controller.initialize();
      if (!mounted) return;
      setState(() => _initializing = false);
      await controller.play();
      if (_authed) {
        unawaited(_api.startEpisode(widget.episode.id).catchError((_) {}));
      }
      _progressTimer = Timer.periodic(const Duration(seconds: 10), (_) => _reportProgress());
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _initializing = false;
        _error = 'This video could not be loaded.';
      });
    }
  }

  void _reportProgress() {
    final controller = _controller;
    if (controller == null || !controller.value.isInitialized || !_authed) return;
    final position = controller.value.position.inMilliseconds;
    final duration = controller.value.duration.inMilliseconds;
    if (position <= 0) return;
    unawaited(_api.reportProgress(widget.episode.id, progressMs: position, durationMs: duration).catchError((_) {}));
  }

  @override
  void dispose() {
    _progressTimer?.cancel();
    if (_authed) {
      // Best effort final progress save when leaving the player.
      final controller = _controller;
      if (controller != null && controller.value.isInitialized) {
        final position = controller.value.position.inMilliseconds;
        final duration = controller.value.duration.inMilliseconds;
        if (position > 0) {
          unawaited(_api.reportProgress(widget.episode.id, progressMs: position, durationMs: duration).catchError((_) {}));
        }
      }
    }
    _controller?.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final controller = _controller;
    return Scaffold(
      backgroundColor: Colors.black,
      appBar: AppBar(
        backgroundColor: Colors.black,
        title: Text(
          '${widget.series.title} · EP ${widget.episode.number}',
          style: const TextStyle(fontSize: 14),
        ),
      ),
      body: Center(
        child: Builder(
          builder: (context) {
            if (_initializing) return const CircularProgressIndicator();
            if (_error != null || controller == null || !controller.value.isInitialized) {
              return Padding(
                padding: const EdgeInsets.all(24),
                child: Text(_error ?? 'Video unavailable.', style: const TextStyle(color: Colors.white70)),
              );
            }
            return Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                AspectRatio(
                  aspectRatio: controller.value.aspectRatio == 0 ? 16 / 9 : controller.value.aspectRatio,
                  child: VideoPlayer(controller),
                ),
                const SizedBox(height: 8),
                VideoProgressIndicator(controller, allowScrubbing: true, colors: VideoProgressColors(playedColor: Theme.of(context).colorScheme.primary)),
                ValueListenableBuilder<VideoPlayerValue>(
                  valueListenable: controller,
                  builder: (context, value, _) {
                    return Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        IconButton(
                          icon: Icon(value.isPlaying ? Icons.pause : Icons.play_arrow),
                          color: Colors.white,
                          onPressed: () => value.isPlaying ? controller.pause() : controller.play(),
                        ),
                        Text(
                          '${formatDuration(value.position)} / ${formatDuration(value.duration)}',
                          style: const TextStyle(color: Colors.white70, fontSize: 12),
                        ),
                      ],
                    );
                  },
                ),
              ],
            );
          },
        ),
      ),
    );
  }
}
