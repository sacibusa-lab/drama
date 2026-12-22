import 'package:flutter/material.dart';

Color colorFromHex(String hex, {Color fallback = const Color(0xFFE11D48)}) {
  var value = hex.trim().replaceFirst('#', '');
  if (value.length == 3) {
    value = value.split('').map((c) => '$c$c').join();
  }
  if (value.length != 6) return fallback;
  final parsed = int.tryParse(value, radix: 16);
  return parsed == null ? fallback : Color(0xFF000000 | parsed);
}

ThemeData buildAppTheme({
  String primaryColor = '#e11d48',
  String primaryColorTo = '#f97316',
  bool gradient = true,
}) {
  final seed = colorFromHex(primaryColor);
  final secondary = colorFromHex(primaryColorTo, fallback: seed);
  final scheme = ColorScheme.fromSeed(seedColor: seed, brightness: Brightness.dark).copyWith(
    primary: seed,
    secondary: gradient ? secondary : seed,
    surface: const Color(0xFF14141C),
    onSurface: Colors.white,
  );
  return ThemeData(
    useMaterial3: true,
    colorScheme: scheme,
    fontFamily: 'LexendDeca',
    fontFamilyFallback: const ['Almarai'],
    scaffoldBackgroundColor: const Color(0xFF0B0B10),
    appBarTheme: const AppBarTheme(
      backgroundColor: Color(0xFF0B0B10),
      surfaceTintColor: Colors.transparent,
      elevation: 0,
      centerTitle: false,
    ),
    cardTheme: CardThemeData(
      color: const Color(0xFF14141C),
      elevation: 0,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
    ),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: const Color(0xFF16161F),
      hintStyle: const TextStyle(color: Color(0xFF8A8A99)),
      border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
      enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
      focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide(color: seed, width: 1.4)),
    ),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(
        backgroundColor: seed,
        foregroundColor: Colors.white,
        minimumSize: const Size.fromHeight(50),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(28)),
        textStyle: const TextStyle(fontWeight: FontWeight.w600, fontSize: 15),
      ),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(
        foregroundColor: Colors.white,
        minimumSize: const Size.fromHeight(50),
        side: const BorderSide(color: Color(0xFF2A2A38)),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(28)),
      ),
    ),
    textButtonTheme: TextButtonThemeData(
      style: TextButton.styleFrom(foregroundColor: seed),
    ),
    snackBarTheme: const SnackBarThemeData(
      backgroundColor: Color(0xFF1D1D29),
      contentTextStyle: TextStyle(color: Colors.white),
      behavior: SnackBarBehavior.floating,
    ),
    dividerTheme: const DividerThemeData(color: Color(0xFF1F1F2B), thickness: 1, space: 1),
    tabBarTheme: TabBarThemeData(
      labelColor: Colors.white,
      unselectedLabelColor: const Color(0xFF8A8A99),
      indicatorColor: seed,
      dividerColor: Colors.transparent,
    ),
    dialogTheme: DialogThemeData(
      backgroundColor: const Color(0xFF14141C),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
    ),
    bottomSheetTheme: const BottomSheetThemeData(
      backgroundColor: Color(0xFF14141C),
      surfaceTintColor: Colors.transparent,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
    ),
  );
}

LinearGradient brandGradient(String from, String to, {bool gradient = true}) {
  final start = colorFromHex(from);
  final end = gradient ? colorFromHex(to, fallback: start) : start;
  return LinearGradient(colors: [start, end], begin: Alignment.centerLeft, end: Alignment.centerRight);
}
