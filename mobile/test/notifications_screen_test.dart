import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:viralstories/core/api_client.dart';
import 'package:viralstories/features/notifications/notifications_screen.dart';
import 'package:viralstories/models/rewards.dart';
import 'package:viralstories/services/api_service.dart';

class _FakeApiService extends ApiService {
  _FakeApiService() : super(ApiClient(baseUrl: 'http://localhost/api/v1'));

  final List<String> readIds = [];
  int markAllCalls = 0;

  List<AppNotificationItem> items = const [
    AppNotificationItem(id: 'n1', title: 'Welcome', body: 'Enjoy the shows', isRead: false),
    AppNotificationItem(id: 'n2', title: 'New episode', body: 'Episode 5 is out', isRead: true),
  ];
  int unread = 1;

  @override
  Future<({List<AppNotificationItem> items, int unreadCount})> fetchNotifications() async =>
      (items: items, unreadCount: unread);

  @override
  Future<void> markNotificationRead(String id) async {
    readIds.add(id);
    unread = 0;
  }

  @override
  Future<void> markAllNotificationsRead() async {
    markAllCalls++;
    unread = 0;
  }
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUp(() => SharedPreferences.setMockInitialValues({}));

  testWidgets('notifications screen marks a notification and shows the body', (tester) async {
    final api = _FakeApiService();
    await tester.pumpWidget(ProviderScope(
      overrides: [apiServiceProvider.overrideWithValue(api)],
      child: const MaterialApp(home: NotificationsScreen()),
    ));
    await tester.pumpAndSettle();

    expect(find.text('Welcome'), findsOneWidget);
    expect(find.text('New episode'), findsOneWidget);
    expect(find.text('Mark all read'), findsOneWidget);

    await tester.tap(find.text('Welcome'));
    await tester.pumpAndSettle();

    expect(api.readIds, ['n1']);
    expect(find.text('Mark all read'), findsNothing);
    expect(find.text('Enjoy the shows'), findsWidgets);
  });

  testWidgets('notifications screen marks all notifications as read', (tester) async {
    final api = _FakeApiService();
    await tester.pumpWidget(ProviderScope(
      overrides: [apiServiceProvider.overrideWithValue(api)],
      child: const MaterialApp(home: NotificationsScreen()),
    ));
    await tester.pumpAndSettle();

    await tester.tap(find.text('Mark all read'));
    await tester.pumpAndSettle();

    expect(api.markAllCalls, 1);
    expect(find.text('Mark all read'), findsNothing);
  });
}
