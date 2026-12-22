import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'core/auth_controller.dart';
import 'core/push.dart';
import 'core/theme.dart';
import 'features/auth/login_screen.dart';
import 'features/gates/config_gate.dart';
import 'features/home/home_screen.dart';
import 'features/library/library_screen.dart';
import 'features/profile/profile_screen.dart';
import 'services/api_service.dart';

class ViralStoriesApp extends ConsumerWidget {
  const ViralStoriesApp({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final config = ref.watch(appConfigProvider);
    final theme = config.maybeWhen(
      data: (value) => buildAppTheme(primaryColor: value.primaryColor, primaryColorTo: value.primaryColorTo),
      orElse: () => buildAppTheme(),
    );
    return MaterialApp(
      title: 'ViralStories',
      debugShowCheckedModeBanner: false,
      theme: theme,
      home: config.when(
        loading: () => const _Splash(),
        error: (error, _) => _ConfigError(message: error.toString()),
        data: (value) => ConfigGate(config: value, child: const _AuthGate()),
      ),
    );
  }
}

class _Splash extends StatelessWidget {
  const _Splash();

  @override
  Widget build(BuildContext context) {
    return const Scaffold(
      body: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(Icons.play_circle_fill_rounded, size: 72),
            SizedBox(height: 16),
            CircularProgressIndicator(),
          ],
        ),
      ),
    );
  }
}

class _ConfigError extends ConsumerWidget {
  const _ConfigError({required this.message});

  final String message;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return Scaffold(
      body: Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.cloud_off, size: 48),
              const SizedBox(height: 12),
              const Text('Could not load the app configuration.', style: TextStyle(fontWeight: FontWeight.w700)),
              const SizedBox(height: 6),
              Text(message, textAlign: TextAlign.center, style: const TextStyle(fontSize: 12, color: Colors.white60)),
              const SizedBox(height: 16),
              FilledButton(onPressed: () => ref.invalidate(appConfigProvider), child: const Text('Retry')),
            ],
          ),
        ),
      ),
    );
  }
}

class _AuthGate extends ConsumerStatefulWidget {
  const _AuthGate();

  @override
  ConsumerState<_AuthGate> createState() => _AuthGateState();
}

class _AuthGateState extends ConsumerState<_AuthGate> {
  bool _pushStarted = false;

  @override
  void initState() {
    super.initState();
    Future.microtask(() => ref.read(authControllerProvider.notifier).restore());
  }

  Future<void> _registerPush() async {
    if (_pushStarted) return;
    _pushStarted = true;
    try {
      final config = await ref.read(appConfigProvider.future);
      final version = ref.read(appVersionProvider).maybeWhen(data: (value) => value, orElse: () => null);
      await ref.read(pushRegistrarProvider).register(config, appVersion: version?.version);
    } catch (_) {
      _pushStarted = false;
    }
  }

  @override
  Widget build(BuildContext context) {
    final auth = ref.watch(authControllerProvider);
    if (!auth.restored) return const _Splash();
    if (!auth.isAuthenticated) return const LoginScreen();
    if (!_pushStarted) Future.microtask(_registerPush);
    return const MainShell();
  }
}

class MainShell extends StatefulWidget {
  const MainShell({super.key});

  @override
  State<MainShell> createState() => _MainShellState();
}

class _MainShellState extends State<MainShell> {
  int _index = 0;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: IndexedStack(
        index: _index,
        children: const [HomeScreen(), LibraryScreen(), ProfileScreen()],
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: (index) => setState(() => _index = index),
        destinations: const [
          NavigationDestination(icon: Icon(Icons.home_outlined), selectedIcon: Icon(Icons.home), label: 'Home'),
          NavigationDestination(icon: Icon(Icons.bookmark_border), selectedIcon: Icon(Icons.bookmark), label: 'My List'),
          NavigationDestination(icon: Icon(Icons.person_outline), selectedIcon: Icon(Icons.person), label: 'Profile'),
        ],
      ),
    );
  }
}
