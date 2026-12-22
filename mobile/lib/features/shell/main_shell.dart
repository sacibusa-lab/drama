import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/state.dart';
import '../genres/genres_screen.dart';
import '../home/home_screen.dart';
import '../my_list/my_list_screen.dart';
import '../profile/profile_screen.dart';

class MainShell extends ConsumerWidget {
  const MainShell({super.key});

  static const _paths = ['/home', '/genres', '/my-list', '/profile'];

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final location = GoRouterState.of(context).uri.path;
    final index = location.startsWith('/genres')
        ? 1
        : location.startsWith('/my-list')
            ? 2
            : location.startsWith('/profile')
                ? 3
                : 0;

    return Scaffold(
      body: switch (index) {
        1 => const GenresScreen(),
        2 => const MyListScreen(),
        3 => const ProfileScreen(),
        _ => const HomeScreen(),
      },
      bottomNavigationBar: _BottomBar(index: index, onTap: (i) => context.go(_paths[i])),
    );
  }
}

class _BottomBar extends ConsumerWidget {
  const _BottomBar({required this.index, required this.onTap});

  final int index;
  final ValueChanged<int> onTap;

  static const _items = [
    ('ms_app_tabbar_icon_recommend', 'ms_app_tabbar_icon_sel_recommend', 'nav_home'),
    ('ms_app_tabbar_icon_category', 'ms_app_tabbar_icon_sel_category', 'genres'),
    ('ms_app_tabbar_icon_my_list', 'ms_app_tabbar_icon_sel_my_list', 'nav_my_list'),
    ('ms_app_tabbar_icon_mine', 'ms_app_tabbar_icon_sel_mine', 'nav_profile'),
  ];

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = ref.watch(l10nProvider).t;
    final primary = Theme.of(context).colorScheme.primary;
    return Container(
      decoration: const BoxDecoration(
        color: Color(0xFF0E0E16),
        border: Border(top: BorderSide(color: Color(0xFF1C1C28))),
      ),
      child: SafeArea(
        top: false,
        child: SizedBox(
          height: 58,
          child: Row(
            children: [
              for (var i = 0; i < _items.length; i++)
                Expanded(
                  child: InkResponse(
                    onTap: () => onTap(i),
                    radius: 28,
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Image.asset(
                          'assets/images/${i == index ? _items[i].$2 : _items[i].$1}.png',
                          width: 24,
                          height: 24,
                          color: i == index ? primary : const Color(0xFF8A8A99),
                          errorBuilder: (_, _, _) => Icon(
                            [Icons.home_rounded, Icons.grid_view_rounded, Icons.bookmark_rounded, Icons.person_rounded][i],
                            size: 24,
                            color: i == index ? primary : const Color(0xFF8A8A99),
                          ),
                        ),
                        const SizedBox(height: 3),
                        Text(
                          t(_items[i].$3),
                          style: TextStyle(
                            fontSize: 10.5,
                            fontWeight: i == index ? FontWeight.w700 : FontWeight.w500,
                            color: i == index ? primary : const Color(0xFF8A8A99),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }
}
