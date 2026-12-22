import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api_client.dart';
import '../../core/format.dart';
import '../../core/models.dart';
import '../../core/state.dart';
import '../../widgets/ui.dart';

class DevicesScreen extends ConsumerStatefulWidget {
  const DevicesScreen({super.key});

  @override
  ConsumerState<DevicesScreen> createState() => _DevicesScreenState();
}

class _DevicesScreenState extends ConsumerState<DevicesScreen> {
  List<UserDevice> _devices = const [];
  bool _loading = true;
  String? _error;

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
      final devices = await ref.read(apiServiceProvider).fetchDevices();
      if (!mounted) return;
      setState(() {
        _devices = devices;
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

  Future<void> _remove(UserDevice device) async {
    try {
      await ref.read(apiServiceProvider).deleteDevice(device.id);
      await _load();
    } on ApiException catch (error) {
      if (mounted) AppSnack.show(context, error.message);
    }
  }

  Future<void> _logoutAll(String Function(String, {Map<String, String>? args}) t) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(t('sign_out_all_other_devices')),
        content: Text(t('sign_out_all_confirm')),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: Text(t('app_cancel'))),
          FilledButton(onPressed: () => Navigator.pop(context, true), child: Text(t('sign_out'))),
        ],
      ),
    );
    if (confirmed != true) return;
    try {
      await ref.read(apiServiceProvider).logoutAllDevices();
      await _load();
      if (mounted) AppSnack.show(context, t('all_other_devices_signed_out'));
    } on ApiException catch (error) {
      if (mounted) AppSnack.show(context, error.message);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = ref.watch(l10nProvider).t;
    return Scaffold(
      appBar: AppBar(title: Text(t('devices'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700))),
      body: _loading
          ? const LoadingView()
          : _error != null
              ? AppErrorView(message: _error!, retryLabel: t('retry'), onRetry: _load)
              : RefreshIndicator(
                  onRefresh: _load,
                  child: ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      Text(t('where_youre_signed_in'), style: const TextStyle(color: Color(0xFF9A9AAB), fontSize: 12.5)),
                      const SizedBox(height: 12),
                      for (final device in _devices)
                        Container(
                          margin: const EdgeInsets.only(bottom: 10),
                          padding: const EdgeInsets.all(14),
                          decoration: BoxDecoration(color: const Color(0xFF15151F), borderRadius: BorderRadius.circular(14)),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  Icon(
                                    device.platform == 'web' ? Icons.language_rounded : device.platform == 'ios' ? Icons.phone_iphone_rounded : Icons.phone_android_rounded,
                                    size: 20,
                                    color: const Color(0xFFB6B6C6),
                                  ),
                                  const SizedBox(width: 8),
                                  Expanded(
                                    child: Text(
                                      device.deviceName.isNotEmpty ? device.deviceName : '${device.systemName} ${device.model}'.trim(),
                                      style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 14),
                                    ),
                                  ),
                                  IconButton(
                                    icon: const Icon(Icons.close_rounded, size: 18, color: Color(0xFF9A9AAB)),
                                    onPressed: () => _remove(device),
                                    tooltip: t('sign_out_device'),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 6),
                              if (device.ipAddress.isNotEmpty)
                                Text('${t('ip_address')}: ${device.ipAddress}', style: const TextStyle(fontSize: 12, color: Color(0xFF9A9AAB))),
                              Text(
                                '${device.loginMethod} · ${device.appVersion}${device.appBuild.isNotEmpty ? ' (${device.appBuild})' : ''}',
                                style: const TextStyle(fontSize: 12, color: Color(0xFF9A9AAB)),
                              ),
                              Text(
                                '${t('last_active')}: ${formatRelative(device.lastSeenAt)}',
                                style: const TextStyle(fontSize: 12, color: Color(0xFF9A9AAB)),
                              ),
                            ],
                          ),
                        ),
                      if (_devices.isEmpty) EmptyState(title: t('devices_empty')),
                      const SizedBox(height: 10),
                      OutlinedButton.icon(
                        onPressed: () => _logoutAll(t),
                        icon: const Icon(Icons.logout_rounded),
                        label: Text(t('sign_out_all_other_devices')),
                      ),
                    ],
                  ),
                ),
    );
  }
}
