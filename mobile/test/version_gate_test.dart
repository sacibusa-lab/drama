import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:viralstories/core/app_config.dart';
import 'package:viralstories/core/version_gate.dart';
import 'package:viralstories/features/gates/config_gate.dart';

AppConfig _config({bool maintenance = false, bool forceUpdate = false, String versionCode = '1'}) {
  return AppConfig.fromJson({
    'app': {'name': 'ViralStories AI', 'maintenance_mode': maintenance},
    'update': {'platform': 'android', 'version_code': versionCode, 'force_update': forceUpdate, 'update_link': 'https://play.google.com/store/apps/details?id=com.viralstoriesai.viralstories'},
    'store': {'play_store_url': 'https://play.google.com', 'app_store_url': 'https://apple.com'},
  });
}

void main() {
  group('isVersionOutdated', () {
    test('compares android version codes as integers', () {
      expect(isVersionOutdated(remote: '7', installedVersion: '1.0.0', installedBuildNumber: 6), isTrue);
      expect(isVersionOutdated(remote: '7', installedVersion: '1.0.0', installedBuildNumber: 7), isFalse);
      expect(isVersionOutdated(remote: '7', installedVersion: '1.0.0', installedBuildNumber: 9), isFalse);
    });

    test('compares semantic versions for iOS', () {
      expect(isVersionOutdated(remote: '1.2.0', installedVersion: '1.1.9', installedBuildNumber: 1), isTrue);
      expect(isVersionOutdated(remote: '1.2.0', installedVersion: '1.2.0', installedBuildNumber: 1), isFalse);
      expect(isVersionOutdated(remote: '2.0', installedVersion: '1.9.9', installedBuildNumber: 1), isTrue);
    });

    test('ignores an empty remote version', () {
      expect(isVersionOutdated(remote: '', installedVersion: '1.0.0', installedBuildNumber: 0), isFalse);
    });
  });

  group('ConfigGate', () {
    Future<void> pumpGate(WidgetTester tester, AppConfig config, {int installedBuild = 1, String installedVersion = '1.0.0'}) async {
      await tester.pumpWidget(ProviderScope(
        overrides: [
          appVersionProvider.overrideWith((ref) async => AppVersionInfo(version: installedVersion, buildNumber: installedBuild)),
        ],
        child: MaterialApp(home: ConfigGate(config: config, child: const Text('APP CONTENT'))),
      ));
      await tester.pumpAndSettle();
    }

    testWidgets('shows the app when everything is fine', (tester) async {
      await pumpGate(tester, _config());
      expect(find.text('APP CONTENT'), findsOneWidget);
    });

    testWidgets('blocks the app in maintenance mode', (tester) async {
      await pumpGate(tester, _config(maintenance: true));
      expect(find.text("We'll be right back"), findsOneWidget);
      expect(find.text('APP CONTENT'), findsNothing);
    });

    testWidgets('forces an update when the installed build is older', (tester) async {
      await pumpGate(tester, _config(forceUpdate: true, versionCode: '7'), installedBuild: 5);
      expect(find.text('Update required'), findsOneWidget);
      expect(find.text('Update now'), findsOneWidget);
      expect(find.text('APP CONTENT'), findsNothing);
    });

    testWidgets('lets users in when force_update is on but the app is current', (tester) async {
      await pumpGate(tester, _config(forceUpdate: true, versionCode: '7'), installedBuild: 7);
      expect(find.text('APP CONTENT'), findsOneWidget);
    });
  });
}
