import 'dart:convert';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'api_client.dart';
import 'api_service.dart';
import 'models.dart';

final apiClientProvider = Provider<ApiClient>((ref) => ApiClient());
final apiServiceProvider = Provider<ApiService>((ref) => ApiService(ref.watch(apiClientProvider)));

class SessionState {
  const SessionState({this.user, this.token, this.restored = false, this.loading = false, this.error});

  final AppUser? user;
  final String? token;
  final bool restored;
  final bool loading;
  final String? error;

  bool get isAuthenticated => user != null && token != null;

  SessionState copyWith({AppUser? user, String? token, bool? restored, bool? loading, String? error, bool clearError = false}) => SessionState(
        user: user ?? this.user,
        token: token ?? this.token,
        restored: restored ?? this.restored,
        loading: loading ?? this.loading,
        error: clearError ? null : (error ?? this.error),
      );
}

class SessionController extends Notifier<SessionState> {
  static const _tokenKey = 'auth_token';
  static const _userKey = 'auth_user';

  ApiClient get _client => ref.read(apiClientProvider);
  ApiService get _api => ref.read(apiServiceProvider);

  @override
  SessionState build() {
    _client.onUnauthorized = () {
      state = const SessionState(restored: true);
    };
    return const SessionState();
  }

  Future<void> restore() async {
    final prefs = await SharedPreferences.getInstance();
    final token = prefs.getString(_tokenKey);
    if (token == null || token.isEmpty) {
      state = state.copyWith(restored: true);
      return;
    }
    _client.token = token;
    AppUser? cached;
    final raw = prefs.getString(_userKey);
    if (raw != null) {
      try {
        cached = AppUser.fromJson(Map<String, dynamic>.from(jsonDecode(raw) as Map));
      } catch (_) {}
    }
    state = SessionState(user: cached, token: token, restored: true);
    try {
      final fresh = await _api.me();
      state = state.copyWith(user: fresh, restored: true, clearError: true);
      await _persist(token, fresh);
    } on ApiException catch (error) {
      if (error.isUnauthorized) await logout();
      state = state.copyWith(restored: true);
    }
  }

  /// Returns an [AuthResult], a [TwoFactorChallenge] or null when the request failed (see [state.error]).
  Future<Object?> login(String email, String password) async {
    state = state.copyWith(loading: true, clearError: true);
    try {
      final result = await _api.login(email: email.trim(), password: password);
      if (result is AuthResult) {
        await _applyAuth(result);
      } else {
        state = state.copyWith(loading: false);
      }
      return result;
    } on ApiException catch (error) {
      state = state.copyWith(loading: false, error: error.message);
      return null;
    }
  }

  Future<bool> register({required String name, required String email, required String password, String? phone, String? referralCode}) async {
    state = state.copyWith(loading: true, clearError: true);
    try {
      final result = await _api.register(name: name, email: email, password: password, phone: phone, referralCode: referralCode);
      await _applyAuth(result);
      return true;
    } on ApiException catch (error) {
      state = state.copyWith(loading: false, error: error.message);
      return false;
    }
  }

  Future<bool> googleLogin(String idToken) async {
    state = state.copyWith(loading: true, clearError: true);
    try {
      await _applyAuth(await _api.googleLogin(idToken));
      return true;
    } on ApiException catch (error) {
      state = state.copyWith(loading: false, error: error.message);
      return false;
    }
  }

  Future<bool> phoneLogin(String firebaseIdToken) async {
    state = state.copyWith(loading: true, clearError: true);
    try {
      await _applyAuth(await _api.phoneLogin(firebaseIdToken));
      return true;
    } on ApiException catch (error) {
      state = state.copyWith(loading: false, error: error.message);
      return false;
    }
  }

  Future<bool> verifyTwoFactor(String challengeToken, String code) async {
    state = state.copyWith(loading: true, clearError: true);
    try {
      await _applyAuth(await _api.twoFactorVerify(challengeToken: challengeToken, code: code));
      return true;
    } on ApiException catch (error) {
      state = state.copyWith(loading: false, error: error.message);
      return false;
    }
  }

  Future<void> refreshUser() async {
    if (state.token == null) return;
    try {
      final user = await _api.me();
      state = state.copyWith(user: user, clearError: true);
      await _persist(state.token!, user);
    } on ApiException catch (_) {}
  }

  Future<void> setUser(AppUser user) async {
    state = state.copyWith(user: user);
    if (state.token != null) await _persist(state.token!, user);
  }

  Future<void> logout() async {
    try {
      if (state.token != null) await _api.logout();
    } catch (_) {}
    _client.token = null;
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_tokenKey);
    await prefs.remove(_userKey);
    state = const SessionState(restored: true);
  }

  Future<void> _applyAuth(AuthResult result) async {
    _client.token = result.token;
    state = SessionState(user: result.user, token: result.token, restored: true);
    await _persist(result.token, result.user);
  }

  Future<void> _persist(String token, AppUser user) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_tokenKey, token);
    await prefs.setString(_userKey, jsonEncode(user.toJson()));
  }
}

final sessionProvider = NotifierProvider<SessionController, SessionState>(SessionController.new);

// ------------------------------------------------------------------ bootstrap

class LocaleController extends Notifier<String> {
  static const _key = 'app_language';

  @override
  String build() => 'en';

  Future<void> restore(String fallback) async {
    final prefs = await SharedPreferences.getInstance();
    state = prefs.getString(_key) ?? fallback;
  }

  Future<void> setLocale(String code) async {
    state = code;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_key, code);
  }
}

final localeProvider = NotifierProvider<LocaleController, String>(LocaleController.new);

final settingsProvider = FutureProvider<AppSettings>((ref) => ref.watch(apiServiceProvider).fetchSettings());

final appConfigProvider = FutureProvider<AppConfigData>((ref) => ref.watch(apiServiceProvider).fetchAppConfig());

final languagesProvider = FutureProvider<({String defaultCode, List<LanguageOption> languages})>(
  (ref) => ref.watch(apiServiceProvider).fetchLanguages(),
);

final translationsProvider = FutureProvider<Map<String, String?>>((ref) async {
  final code = ref.watch(localeProvider);
  final api = ref.watch(apiServiceProvider);
  try {
    return await api.fetchTranslations(code);
  } on ApiException {
    if (code != 'en') return api.fetchTranslations('en');
    rethrow;
  }
});

class L10n {
  const L10n(this.map);

  final Map<String, String?> map;

  String t(String key, {Map<String, String>? args}) {
    var value = map[key] ?? key;
    if (value.isEmpty) value = key;
    if (args != null) {
      args.forEach((name, replacement) => value = value.replaceAll('{$name}', replacement));
    }
    return value;
  }
}

final l10nProvider = Provider<L10n>((ref) {
  final translations = ref.watch(translationsProvider).value ?? const <String, String?>{};
  return L10n(translations);
});
