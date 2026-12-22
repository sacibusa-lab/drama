import 'dart:convert';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../models/user.dart';
import '../services/api_service.dart';
import 'api_client.dart';

class AuthState {
  const AuthState({this.user, this.token, this.loading = false, this.error, this.restored = false});

  final AppUser? user;
  final String? token;
  final bool loading;
  final String? error;
  final bool restored;

  bool get isAuthenticated => user != null && token != null;

  AuthState copyWith({AppUser? user, String? token, bool? loading, String? error, bool? restored, bool clearError = false}) {
    return AuthState(
      user: user ?? this.user,
      token: token ?? this.token,
      loading: loading ?? this.loading,
      error: clearError ? null : (error ?? this.error),
      restored: restored ?? this.restored,
    );
  }
}

class AuthController extends Notifier<AuthState> {
  static const _tokenKey = 'auth_token';
  static const _userKey = 'auth_user';

  late ApiClient _client;
  late ApiService _api;

  @override
  AuthState build() {
    _client = ref.watch(apiClientProvider);
    _api = ref.watch(apiServiceProvider);
    return const AuthState();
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
    final rawUser = prefs.getString(_userKey);
    if (rawUser != null) {
      try {
        cached = AppUser.fromJson(Map<String, dynamic>.from(jsonDecode(rawUser) as Map));
      } catch (_) {}
    }
    state = AuthState(user: cached, token: token, restored: true);
    try {
      final fresh = await _api.me();
      state = state.copyWith(user: fresh, restored: true, clearError: true);
      await _persist(token, fresh);
    } on ApiException catch (error) {
      if (error.isUnauthorized) await logout();
    }
  }

  Future<bool> login(String email, String password) async {
    state = state.copyWith(loading: true, clearError: true);
    try {
      final result = await _api.login(email: email.trim(), password: password, deviceName: 'viralstories-app');
      _client.token = result.token;
      state = AuthState(user: result.user, token: result.token, restored: true);
      await _persist(result.token, result.user);
      return true;
    } on ApiException catch (error) {
      state = state.copyWith(loading: false, error: error.message);
      return false;
    }
  }

  Future<bool> register({required String name, required String email, required String password, String? referralCode}) async {
    state = state.copyWith(loading: true, clearError: true);
    try {
      final result = await _api.register(
        name: name.trim(),
        email: email.trim(),
        password: password,
        referralCode: referralCode?.trim(),
        deviceName: 'viralstories-app',
      );
      _client.token = result.token;
      state = AuthState(user: result.user, token: result.token, restored: true);
      await _persist(result.token, result.user);
      return true;
    } on ApiException catch (error) {
      state = state.copyWith(loading: false, error: error.message);
      return false;
    }
  }

  Future<bool> loginWithSocial({required String provider, String? email, String? idToken, String? name}) async {
    state = state.copyWith(loading: true, clearError: true);
    try {
      final result = await _api.socialLogin(provider: provider, email: email, idToken: idToken, name: name);
      _client.token = result.token;
      state = AuthState(user: result.user, token: result.token, restored: true);
      await _persist(result.token, result.user);
      return true;
    } on ApiException catch (error) {
      state = state.copyWith(loading: false, error: error.message);
      return false;
    }
  }

  Future<bool> updateProfile({String? name, String? email, String? phone}) async {
    state = state.copyWith(loading: true, clearError: true);
    try {
      final updated = await _api.updateProfile(name: name, email: email, phone: phone);
      state = state.copyWith(user: updated, loading: false);
      if (state.token != null) await _persist(state.token!, updated);
      return true;
    } on ApiException catch (error) {
      state = state.copyWith(loading: false, error: error.message);
      return false;
    }
  }

  Future<void> refreshUser() async {
    if (!state.isAuthenticated) return;
    try {
      final fresh = await _api.me();
      state = state.copyWith(user: fresh);
      if (state.token != null) await _persist(state.token!, fresh);
    } catch (_) {}
  }

  Future<void> logout() async {
    try {
      if (state.token != null) await _api.logout();
    } catch (_) {}
    _client.token = null;
    state = const AuthState(restored: true);
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_tokenKey);
    await prefs.remove(_userKey);
  }

  Future<void> _persist(String token, AppUser user) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_tokenKey, token);
    await prefs.setString(_userKey, jsonEncode(user.toJson()));
  }
}

final authControllerProvider = NotifierProvider<AuthController, AuthState>(AuthController.new);
