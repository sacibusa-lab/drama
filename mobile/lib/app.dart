import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import 'core/state.dart';
import 'core/theme.dart';
import 'features/auth/email_verification_screen.dart';
import 'features/auth/login_screen.dart';
import 'features/auth/phone_login_screen.dart';
import 'features/auth/register_screen.dart';
import 'features/auth/two_factor_verify_screen.dart';
import 'features/genres/genre_series_screen.dart';
import 'features/inbox/inbox_screen.dart';
import 'features/legal/legal_screen.dart';
import 'features/profile/account_screen.dart';
import 'features/profile/devices_screen.dart';
import 'features/profile/language_screen.dart';
import 'features/profile/notification_settings_screen.dart';
import 'features/profile/settings_screen.dart';
import 'features/profile/two_factor_screen.dart';
import 'features/profile/update_password_screen.dart';
import 'features/reels/reels_screen.dart';
import 'features/referral/invite_screen.dart';
import 'features/rewards/rewards_screen.dart';
import 'features/search/search_screen.dart';
import 'features/shell/main_shell.dart';
import 'features/splash/splash_screen.dart';
import 'features/support/support_ticket_screen.dart';
import 'features/support/support_tickets_screen.dart';
import 'features/wallet/payment_webview_screen.dart';
import 'features/wallet/purchase_history_screen.dart';
import 'features/wallet/wallet_screen.dart';
import 'features/watch/watch_screen.dart';

final routerProvider = Provider<GoRouter>((ref) {
  return GoRouter(
    initialLocation: '/',
    routes: [
      GoRoute(path: '/', builder: (context, state) => const SplashScreen()),
      GoRoute(path: '/home', builder: (context, state) => const MainShell()),
      GoRoute(path: '/genres', builder: (context, state) => const MainShell()),
      GoRoute(path: '/my-list', builder: (context, state) => const MainShell()),
      GoRoute(path: '/profile', builder: (context, state) => const MainShell()),
      GoRoute(path: '/login', builder: (context, state) => const LoginScreen()),
      GoRoute(path: '/register', builder: (context, state) => const RegisterScreen()),
      GoRoute(path: '/phone-login', builder: (context, state) => const PhoneLoginScreen()),
      GoRoute(path: '/verify-email', builder: (context, state) => const EmailVerificationScreen()),
      GoRoute(path: '/two-factor', builder: (context, state) => TwoFactorVerifyScreen(challengeToken: state.uri.queryParameters['token'] ?? '')),
      GoRoute(path: '/genre/:slug', builder: (context, state) => GenreSeriesScreen(slug: state.pathParameters['slug'] ?? '', title: state.uri.queryParameters['title'])),
      GoRoute(path: '/search', builder: (context, state) => const SearchScreen()),
      GoRoute(path: '/reels', builder: (context, state) => const ReelsScreen()),
      GoRoute(path: '/watch/:slug', builder: (context, state) => WatchScreen(slug: state.pathParameters['slug'] ?? '', episode: int.tryParse(state.uri.queryParameters['episode'] ?? ''))),
      GoRoute(path: '/wallet', builder: (context, state) => WalletScreen(initialTab: state.uri.queryParameters['tab'] == 'vip' ? 1 : 0)),
      GoRoute(path: '/wallet/history', builder: (context, state) => const PurchaseHistoryScreen(showUnlocked: false)),
      GoRoute(path: '/wallet/unlocked', builder: (context, state) => const PurchaseHistoryScreen(showUnlocked: true)),
      GoRoute(path: '/rewards', builder: (context, state) => const RewardsScreen()),
      GoRoute(path: '/invite', builder: (context, state) => const InviteScreen()),
      GoRoute(path: '/inbox', builder: (context, state) => const InboxScreen()),
      GoRoute(path: '/profile/account', builder: (context, state) => const AccountScreen()),
      GoRoute(path: '/profile/devices', builder: (context, state) => const DevicesScreen()),
      GoRoute(path: '/profile/two-factor', builder: (context, state) => const TwoFactorSetupScreen()),
      GoRoute(path: '/profile/password', builder: (context, state) => const UpdatePasswordScreen()),
      GoRoute(path: '/profile/notifications', builder: (context, state) => const NotificationSettingsScreen()),
      GoRoute(path: '/settings', builder: (context, state) => const SettingsScreen()),
      GoRoute(path: '/settings/language', builder: (context, state) => const LanguageScreen()),
      GoRoute(path: '/legal/:type', builder: (context, state) => LegalScreen(type: state.pathParameters['type'] ?? 'privacy')),
      GoRoute(path: '/support', builder: (context, state) => const SupportTicketsScreen()),
      GoRoute(path: '/support/:id', builder: (context, state) => SupportTicketScreen(ticketId: int.tryParse(state.pathParameters['id'] ?? '') ?? 0)),
      GoRoute(path: '/payment-webview', builder: (context, state) => PaymentWebviewScreen(url: state.uri.queryParameters['url'] ?? '')),
    ],
  );
});

class ViralStoriesApp extends ConsumerWidget {
  const ViralStoriesApp({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final router = ref.watch(routerProvider);
    final settings = ref.watch(settingsProvider).value;
    final theme = buildAppTheme(
      primaryColor: settings?.primaryColor ?? '#e11d48',
      primaryColorTo: settings?.primaryColorTo ?? '#f97316',
      gradient: settings?.isGradient ?? true,
    );
    return MaterialApp.router(
      title: settings?.appName ?? 'ViralStories AI',
      debugShowCheckedModeBanner: false,
      theme: theme,
      routerConfig: router,
    );
  }
}
