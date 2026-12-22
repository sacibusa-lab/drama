import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api_client.dart';
import '../../core/models.dart';
import '../../core/state.dart';
import '../../widgets/ui.dart';

class NotificationSettingsScreen extends ConsumerStatefulWidget {
  const NotificationSettingsScreen({super.key});

  @override
  ConsumerState<NotificationSettingsScreen> createState() => _NotificationSettingsScreenState();
}

class _NotificationSettingsScreenState extends ConsumerState<NotificationSettingsScreen> {
  NotificationSettingsModel? _settings;
  String? _error;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final settings = await ref.read(apiServiceProvider).fetchNotificationSettings();
      if (!mounted) return;
      setState(() {
        _settings = settings;
        _loading = false;
      });
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _error = error.message;
        _loading = false;
      });
    }
  }

  Future<void> _update({bool? newEpisode, bool? continueWatching, bool? vipExpiry}) async {
    try {
      final settings = await ref.read(apiServiceProvider).updateNotificationSettings(
            newEpisode: newEpisode,
            continueWatching: continueWatching,
            vipExpiry: vipExpiry,
          );
      if (mounted) setState(() => _settings = settings);
    } on ApiException catch (error) {
      if (mounted) AppSnack.show(context, error.message);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = ref.watch(l10nProvider).t;
    final settings = _settings;
    return Scaffold(
      appBar: AppBar(title: Text(t('settings_notifications'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700))),
      body: _loading
          ? const LoadingView()
          : _error != null
              ? AppErrorView(message: _error!, retryLabel: t('retry'), onRetry: _load)
              : settings == null
                  ? const SizedBox.shrink()
                  : ListView(
                      children: [
                        SwitchListTile(
                          title: Text(t('notif_new_episode')),
                          subtitle: Text(t('notif_new_episode_desc'), style: const TextStyle(fontSize: 12, color: Color(0xFF9A9AAB))),
                          value: settings.newEpisode,
                          onChanged: (value) => _update(newEpisode: value),
                        ),
                        SwitchListTile(
                          title: Text(t('notif_continue_watching')),
                          subtitle: Text(t('notif_continue_watching_desc'), style: const TextStyle(fontSize: 12, color: Color(0xFF9A9AAB))),
                          value: settings.continueWatching,
                          onChanged: (value) => _update(continueWatching: value),
                        ),
                        SwitchListTile(
                          title: Text(t('notif_vip_expiry')),
                          subtitle: Text(t('notif_vip_expiry_desc'), style: const TextStyle(fontSize: 12, color: Color(0xFF9A9AAB))),
                          value: settings.vipExpiry,
                          onChanged: (value) => _update(vipExpiry: value),
                        ),
                      ],
                    ),
    );
  }
}
