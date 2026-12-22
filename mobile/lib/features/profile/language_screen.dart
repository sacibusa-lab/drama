import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/state.dart';
import '../../widgets/ui.dart';

class LanguageScreen extends ConsumerWidget {
  const LanguageScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = ref.watch(l10nProvider).t;
    final current = ref.watch(localeProvider);
    final languages = ref.watch(languagesProvider);
    final primary = Theme.of(context).colorScheme.primary;

    return Scaffold(
      appBar: AppBar(title: Text(t('language'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700))),
      body: languages.when(
        loading: () => const LoadingView(),
        error: (error, _) => AppErrorView(message: '$error', retryLabel: t('retry'), onRetry: () => ref.invalidate(languagesProvider)),
        data: (result) => ListView.builder(
          itemCount: result.languages.length,
          itemBuilder: (context, index) {
            final language = result.languages[index];
            final selected = language.code == current;
            return ListTile(
              leading: Text(language.flag, style: const TextStyle(fontSize: 22)),
              title: Text(language.name),
              trailing: selected ? Icon(Icons.check_circle_rounded, color: primary) : null,
              onTap: () async {
                await ref.read(localeProvider.notifier).setLocale(language.code);
                await ref.read(translationsProvider.future);
              },
            );
          },
        ),
      ),
    );
  }
}
