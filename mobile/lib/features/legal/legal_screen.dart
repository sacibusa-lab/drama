import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:webview_flutter/webview_flutter.dart';

import '../../core/state.dart';

class LegalScreen extends ConsumerStatefulWidget {
  const LegalScreen({super.key, required this.type});

  final String type;

  @override
  ConsumerState<LegalScreen> createState() => _LegalScreenState();
}

class _LegalScreenState extends ConsumerState<LegalScreen> {
  WebViewController? _controller;
  String? _url;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final settings = ref.read(settingsProvider).value;
    if (settings == null || _url != null) return;
    _url = switch (widget.type) {
      'terms' => settings.termsOfService,
      'cookies' => settings.cookiePolicy,
      _ => settings.privacyPolicy,
    };
    if (_url != null && _url!.startsWith('http')) {
      _controller = WebViewController()
        ..setJavaScriptMode(JavaScriptMode.unrestricted)
        ..loadRequest(Uri.parse(_url!));
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = ref.watch(l10nProvider).t;
    final title = switch (widget.type) {
      'terms' => t('terms_of_service'),
      'cookies' => t('cookie_policy'),
      _ => t('privacy_policy'),
    };
    final url = _url ?? '';
    return Scaffold(
      appBar: AppBar(
        title: Text(title, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
        actions: [
          if (url.isNotEmpty)
            IconButton(
              icon: const Icon(Icons.open_in_new_rounded),
              onPressed: () => launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication),
            ),
        ],
      ),
      body: _controller != null ? WebViewWidget(controller: _controller!) : Center(child: Text(t('page_not_available'))),
    );
  }
}
