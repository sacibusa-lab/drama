import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:package_info_plus/package_info_plus.dart';

import '../../core/api_client.dart';
import '../../core/models.dart';
import '../../core/state.dart';

class SplashScreen extends ConsumerStatefulWidget {
  const SplashScreen({super.key});

  @override
  ConsumerState<SplashScreen> createState() => _SplashScreenState();
}

class _SplashScreenState extends ConsumerState<SplashScreen> {
  String? _error;
  bool _maintenance = false;
  AppConfigData? _update;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _boot());
  }

  Future<void> _boot() async {
    setState(() {
      _error = null;
      _maintenance = false;
      _update = null;
    });
    try {
      final settings = await ref.read(settingsProvider.future);
      final config = await ref.read(appConfigProvider.future);
      final languages = await ref.read(languagesProvider.future);
      await ref.read(localeProvider.notifier).restore(languages.defaultCode);
      await ref.read(translationsProvider.future);
      await ref.read(sessionProvider.notifier).restore();
      if (!mounted) return;

      if (settings.maintenanceMode) {
        setState(() => _maintenance = true);
        return;
      }

      final info = await PackageInfo.fromPlatform();
      final current = int.tryParse(info.buildNumber) ?? 1;
      final latest = int.tryParse(config.versionCode) ?? 1;
      if (config.forceUpdate && latest > current) {
        setState(() => _update = config);
        return;
      }
      if (!mounted) return;
      context.go('/home');
    } on ApiException catch (error) {
      if (mounted) setState(() => _error = error.message);
    } catch (_) {
      if (mounted) setState(() => _error = 'Unable to load the app');
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = ref.watch(l10nProvider).t;
    final appName = ref.watch(settingsProvider).value?.appName ?? 'ViralStories AI';

    Widget body;
    if (_maintenance) {
      body = _Message(
        icon: Icons.construction_rounded,
        title: t('maintenance_title'),
        subtitle: t('maintenance_desc'),
        actionLabel: t('retry'),
        onAction: _boot,
      );
    } else if (_update != null) {
      body = _Message(
        icon: Icons.system_update_rounded,
        title: t('update_available_title'),
        subtitle: t('update_force_body'),
        actionLabel: t('update_now'),
        onAction: _boot,
      );
    } else if (_error != null) {
      body = _Message(
        icon: Icons.cloud_off_rounded,
        title: t('startup_failed'),
        subtitle: t('startup_failed_desc'),
        actionLabel: t('retry'),
        onAction: _boot,
      );
    } else {
      body = Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          ClipRRect(
            borderRadius: BorderRadius.circular(28),
            child: Image.asset('assets/images/icon.png', width: 108, height: 108, fit: BoxFit.cover),
          ),
          const SizedBox(height: 22),
          Text(appName, style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w700, letterSpacing: 0.2)),
          const SizedBox(height: 8),
          Text(t('splash_tagline'), style: const TextStyle(color: Color(0xFF9A9AAB), fontSize: 13.5)),
          const SizedBox(height: 34),
          const SizedBox(width: 26, height: 26, child: CircularProgressIndicator(strokeWidth: 2.4)),
        ],
      );
    }

    return Scaffold(
      body: Container(
        decoration: const BoxDecoration(
          gradient: RadialGradient(center: Alignment(-0.3, -0.4), radius: 1.2, colors: [Color(0xFF231020), Color(0xFF0B0B10)]),
        ),
        alignment: Alignment.center,
        padding: const EdgeInsets.all(28),
        child: body,
      ),
    );
  }
}

class _Message extends StatelessWidget {
  const _Message({required this.icon, required this.title, required this.subtitle, required this.actionLabel, required this.onAction});

  final IconData icon;
  final String title;
  final String subtitle;
  final String actionLabel;
  final VoidCallback onAction;

  @override
  Widget build(BuildContext context) {
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 54, color: const Color(0xFF5A5A6E)),
        const SizedBox(height: 18),
        Text(title, textAlign: TextAlign.center, style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w700)),
        const SizedBox(height: 10),
        Text(subtitle, textAlign: TextAlign.center, style: const TextStyle(color: Color(0xFF9A9AAB), height: 1.45)),
        const SizedBox(height: 26),
        SizedBox(
          width: 180,
          child: FilledButton(onPressed: onAction, child: Text(actionLabel)),
        ),
      ],
    );
  }
}
