import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:package_info_plus/package_info_plus.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/app_config.dart';
import '../../core/version_gate.dart';
import '../../services/api_service.dart';

class AppVersionInfo {
  const AppVersionInfo({required this.version, required this.buildNumber});

  final String version;
  final int buildNumber;
}

final appVersionProvider = FutureProvider<AppVersionInfo>((ref) async {
  try {
    final info = await PackageInfo.fromPlatform();
    return AppVersionInfo(version: info.version, buildNumber: int.tryParse(info.buildNumber) ?? 0);
  } catch (_) {
    return const AppVersionInfo(version: '0.0.0', buildNumber: 0);
  }
});

/// Blocks the app while maintenance mode is on or a forced update is required.
class ConfigGate extends ConsumerWidget {
  const ConfigGate({super.key, required this.config, required this.child});

  final AppConfig config;
  final Widget child;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    if (config.maintenanceMode) return const MaintenanceScreen();

    if (config.forceUpdate) {
      final version = ref.watch(appVersionProvider).maybeWhen(data: (value) => value, orElse: () => null);
      if (version != null &&
          isVersionOutdated(
            remote: config.versionCode,
            installedVersion: version.version,
            installedBuildNumber: version.buildNumber,
          )) {
        return UpdateRequiredScreen(config: config, installedVersion: version.version);
      }
    }

    return child;
  }
}

class MaintenanceScreen extends ConsumerWidget {
  const MaintenanceScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return Scaffold(
      body: Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(Icons.construction_outlined, size: 64, color: Theme.of(context).colorScheme.primary),
              const SizedBox(height: 16),
              const Text("We'll be right back", style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
              const SizedBox(height: 8),
              const Text(
                'ViralStories is under maintenance. Please try again in a few minutes.',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 13, color: Colors.white60),
              ),
              const SizedBox(height: 20),
              FilledButton(
                onPressed: () => ref.invalidate(appConfigProvider),
                child: const Text('Retry'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class UpdateRequiredScreen extends StatelessWidget {
  const UpdateRequiredScreen({super.key, required this.config, required this.installedVersion});

  final AppConfig config;
  final String installedVersion;

  Future<void> _openUpdate(BuildContext context) async {
    var url = config.updateLink;
    if (url.isEmpty) {
      url = defaultTargetPlatform == TargetPlatform.iOS ? config.appStoreUrl : config.playStoreUrl;
    }
    if (url.isEmpty) return;
    final ok = await launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication);
    if (!ok && context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Could not open the store page.')));
    }
  }

  @override
  Widget build(BuildContext context) {
    final hasLink = config.updateLink.isNotEmpty || config.playStoreUrl.isNotEmpty || config.appStoreUrl.isNotEmpty;
    return Scaffold(
      body: Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(Icons.system_update_outlined, size: 64, color: Theme.of(context).colorScheme.primary),
              const SizedBox(height: 16),
              const Text('Update required', style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
              const SizedBox(height: 8),
              Text(
                'A new version of the app (${config.versionCode}) is available. Please update to keep watching.',
                textAlign: TextAlign.center,
                style: const TextStyle(fontSize: 13, color: Colors.white60),
              ),
              const SizedBox(height: 4),
              Text('Installed version: $installedVersion', style: const TextStyle(fontSize: 11.5, color: Colors.white38)),
              const SizedBox(height: 20),
              FilledButton.icon(
                onPressed: hasLink ? () => _openUpdate(context) : null,
                icon: const Icon(Icons.download_outlined),
                label: const Text('Update now'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
