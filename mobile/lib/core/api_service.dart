import 'dart:io';

import 'package:dio/dio.dart';

import 'api_client.dart';
import 'models.dart';

class AuthResult {
  const AuthResult({required this.user, required this.token});
  final AppUser user;
  final String token;
}

class TwoFactorChallenge {
  const TwoFactorChallenge(this.challengeToken);
  final String challengeToken;
}

/// Typed client for every /api/v1 endpoint used by the app.
class ApiService {
  ApiService(this.client);

  final ApiClient client;

  Map<String, dynamic> _data(Map<String, dynamic> response) {
    final data = response['data'];
    return data is Map ? Map<String, dynamic>.from(data) : response;
  }

  // ---------------------------------------------------------------- bootstrap

  Future<AppSettings> fetchSettings() async => AppSettings.fromJson(_data(await client.get('/settings')));

  Future<AppConfigData> fetchAppConfig() async => AppConfigData.fromJson(_data(await client.get('/app-config')));

  Future<({String defaultCode, List<LanguageOption> languages})> fetchLanguages() async {
    final data = _data(await client.get('/languages'));
    final languages = (data['languages'] as List? ?? const [])
        .map((e) => LanguageOption.fromJson(Map<String, dynamic>.from(e as Map)))
        .toList();
    return (defaultCode: (data['default'] ?? 'en').toString(), languages: languages);
  }

  Future<Map<String, String?>> fetchTranslations(String language) async {
    final data = _data(await client.get('/translations', query: {'lang': language}));
    final raw = data['translations'];
    final map = <String, String?>{};
    if (raw is Map) {
      raw.forEach((key, value) => map[key.toString()] = value?.toString());
    }
    return map;
  }

  // ------------------------------------------------------------------ catalog

  Future<HomeFeed> fetchHome() async => HomeFeed.fromJson(_data(await client.get('/home')));

  Future<List<GenreSection>> fetchGenres() async {
    final data = _data(await client.get('/genres'));
    return (data['sections'] as List? ?? const [])
        .map((e) => GenreSection.fromJson(Map<String, dynamic>.from(e as Map)))
        .toList();
  }

  Future<PageResult<SeriesCard>> fetchSeries({
    String? categorySlug,
    bool featured = false,
    bool premium = false,
    bool dubbed = false,
    String? sort,
    int page = 1,
  }) async {
    final query = <String, dynamic>{'page': page};
    if (categorySlug != null && categorySlug.isNotEmpty) query['category_slug'] = categorySlug;
    if (featured) query['featured'] = 1;
    if (premium) query['premium'] = 1;
    if (dubbed) query['dubbed'] = 1;
    if (sort != null) query['sort'] = sort;
    final response = await client.get('/series', query: query);
    return PageResult.fromJson(response['data'], SeriesCard.fromJson);
  }

  Future<SeriesCard> fetchSeriesShow(String key) async =>
      SeriesCard.fromJson(_data(await client.get('/series/$key')));

  Future<({bool isLiked, int likesCount})> toggleLike(String key) async {
    final data = _data(await client.post('/series/$key/like'));
    return (isLiked: data['is_liked'] == true, likesCount: (data['likes_count'] as num?)?.toInt() ?? 0);
  }

  Future<PageResult<SeriesCard>> search(String term, {int page = 1}) async {
    final response = await client.get('/search', query: {'q': term, 'page': page});
    return PageResult.fromJson(response['data'], SeriesCard.fromJson);
  }

  Future<List<SeriesCard>> searchTrending() async {
    final data = _data(await client.get('/search/trending'));
    return (data['items'] as List? ?? const [])
        .map((e) => SeriesCard.fromJson(Map<String, dynamic>.from(e as Map)))
        .toList();
  }

  Future<void> trackSearch({int? seriesId, String? term}) async {
    await client.post('/search/track', data: {
      'series_id': ?seriesId,
      if (term != null && term.isNotEmpty) 'q': term,
    });
  }

  Future<List<SeriesCard>> fetchRecommendations({int limit = 10}) async {
    final data = _data(await client.get('/recommendations', query: {'limit': limit}));
    return (data['items'] as List? ?? const [])
        .map((e) => SeriesCard.fromJson(Map<String, dynamic>.from(e as Map)))
        .toList();
  }

  Future<WatchData> fetchWatch(String slug, {int? episode, int? page}) async {
    final query = <String, dynamic>{};
    if (episode != null) query['episode'] = episode;
    if (page != null) query['episodes_page'] = page;
    return WatchData.fromJson(_data(await client.get('/watch/$slug', query: query)));
  }

  // ------------------------------------------------------------------ library

  Future<PageResult<SeriesCard>> fetchMyList({int page = 1}) async {
    final response = await client.get('/my-list', query: {'page': page});
    return PageResult.fromJson(response['data'], SeriesCard.fromJson);
  }

  Future<List<int>> fetchMyListIds() async {
    final data = _data(await client.get('/my-list/ids'));
    return (data['ids'] as List? ?? const []).map((e) => (e as num).toInt()).toList();
  }

  Future<bool> toggleMyList(String key) async {
    final data = _data(await client.post('/my-list/$key/toggle'));
    return data['is_favorited'] == true;
  }

  Future<List<ContinueWatchingItem>> fetchContinueWatching() async {
    final response = await client.get('/continue-watching');
    final raw = response['data'];
    return (raw is List ? raw : const [])
        .map((e) => ContinueWatchingItem.fromJson(Map<String, dynamic>.from(e as Map)))
        .toList();
  }

  Future<void> removeContinueWatching(String key) async {
    await client.delete('/continue-watching/$key');
  }

  Future<void> saveProgress({
    required int seriesId,
    required int episodeNumber,
    required int positionMs,
    int? durationMs,
  }) async {
    await client.put('/watch/progress', data: {
      'series_id': seriesId,
      'episode_number': episodeNumber,
      'position_ms': positionMs,
      'duration_ms': durationMs ?? 0,
    });
  }

  // ----------------------------------------------------------------- episodes

  Future<Map<String, dynamic>> unlockEpisode(int id, {String method = 'coins', String? ticket}) async {
    final response = await client.post('/episodes/$id/unlock', data: {
      'method': method,
      'ticket': ?ticket,
    });
    return response;
  }

  Future<void> reportEpisode(int id, {required String reason, String? details}) async {
    await client.post('/episodes/$id/report', data: {
      'reason': reason,
      if (details != null && details.isNotEmpty) 'details': details,
    });
  }

  // ------------------------------------------------------------------- wallet

  Future<List<CoinPackage>> fetchCoinPackages() async {
    final response = await client.get('/coin-packages');
    return (response['data'] as List? ?? const [])
        .map((e) => CoinPackage.fromJson(Map<String, dynamic>.from(e as Map)))
        .toList();
  }

  Future<List<MembershipPackage>> fetchMembershipPackages() async {
    final response = await client.get('/membership-packages');
    return (response['data'] as List? ?? const [])
        .map((e) => MembershipPackage.fromJson(Map<String, dynamic>.from(e as Map)))
        .toList();
  }

  Future<Map<String, bool>> fetchPaymentProviders() async {
    final response = await client.get('/payments/providers');
    final data = response['data'];
    final enabled = data is Map ? data['enabled'] : null;
    final map = <String, bool>{};
    if (enabled is Map) {
      enabled.forEach((key, value) => map[key.toString()] = value == true);
    }
    return map;
  }

  Future<Map<String, dynamic>> checkout({required String packageCode, required String provider}) async =>
      _data(await client.post('/payments/checkout', data: {'package_code': packageCode, 'provider': provider}));

  Future<Map<String, dynamic>> fetchOrder(String orderId) async {
    final response = await client.get('/payments/orders/$orderId');
    final data = response['data'];
    return data is Map ? Map<String, dynamic>.from(data) : response;
  }

  Future<PageResult<PaymentOrder>> fetchPaymentOrders({int page = 1}) async {
    final response = await client.get('/wallet/payment-orders', query: {'page': page});
    final data = response['data'];
    final map = data is Map ? Map<String, dynamic>.from(data) : <String, dynamic>{};
    final items = (map['items'] as List? ?? const [])
        .map((e) => PaymentOrder.fromJson(Map<String, dynamic>.from(e as Map)))
        .toList();
    final pagination = map['pagination'] as Map? ?? const {};
    return PageResult<PaymentOrder>(
      items: items,
      page: (pagination['current_page'] as num?)?.toInt() ?? 1,
      lastPage: (pagination['last_page'] as num?)?.toInt() ?? 1,
      total: (pagination['total'] as num?)?.toInt() ?? items.length,
      perPage: (pagination['per_page'] as num?)?.toInt() ?? 20,
    );
  }

  Future<PageResult<UnlockedEpisode>> fetchUnlockedEpisodes({int page = 1}) async {
    final data = _data(await client.get('/wallet/unlocked-episodes', query: {'page': page}));
    final items = (data['items'] as List? ?? const [])
        .map((e) => UnlockedEpisode.fromJson(Map<String, dynamic>.from(e as Map)))
        .toList();
    final pagination = data['pagination'] as Map? ?? const {};
    return PageResult<UnlockedEpisode>(
      items: items,
      page: (pagination['current_page'] as num?)?.toInt() ?? 1,
      lastPage: (pagination['last_page'] as num?)?.toInt() ?? 1,
      total: (pagination['total'] as num?)?.toInt() ?? items.length,
      perPage: (pagination['per_page'] as num?)?.toInt() ?? 20,
    );
  }

  Future<AppUser?> verifyGooglePlay({required String packageCode, required String productId, required String purchaseToken}) async {
    final data = _data(await client.post('/payments/google-play/verify', data: {
      'package_code': packageCode,
      'product_id': productId,
      'purchase_token': purchaseToken,
    }));
    final user = data['user'];
    return user is Map ? AppUser.fromJson(Map<String, dynamic>.from(user)) : null;
  }

  Future<AppUser?> verifyAppStore({required String packageCode, required String productId, required String receiptData}) async {
    final data = _data(await client.post('/payments/app-store/verify', data: {
      'package_code': packageCode,
      'product_id': productId,
      'receipt_data': receiptData,
    }));
    final user = data['user'];
    return user is Map ? AppUser.fromJson(Map<String, dynamic>.from(user)) : null;
  }

  // ------------------------------------------------------------------ rewards

  Future<RewardConfig> fetchRewardConfig() async => RewardConfig.fromJson(_data(await client.get('/rewards/config')));

  Future<Map<String, dynamic>> checkin() async => _data(await client.post('/rewards/checkin'));

  Future<Map<String, dynamic>> claimTask(int taskId) async => _data(await client.post('/rewards/tasks/$taskId/claim'));

  Future<ReferralInfo> fetchReferral() async {
    final response = await client.get('/referral');
    final data = response['data'];
    return ReferralInfo.fromJson(data is Map ? Map<String, dynamic>.from(data) : response);
  }

  Future<Map<String, dynamic>> redeemReferral(String code) async =>
      _data(await client.post('/referral/redeem', data: {'code': code}));

  Future<({String ticket, String userId, bool required})> adTicket({required String type, required int id}) async {
    final data = _data(await client.post('/ads/ticket', data: {'type': type, 'id': id}));
    return (
      ticket: (data['ticket'] ?? '').toString(),
      userId: (data['user_id'] ?? '').toString(),
      required: data['required'] == true,
    );
  }

  // -------------------------------------------------------------------- inbox

  Future<PageResult<InboxItem>> fetchInbox({int page = 1}) async {
    final response = await client.get('/inbox', query: {'page': page});
    return PageResult.fromJson(response['data'], InboxItem.fromJson);
  }

  Future<int> fetchUnreadCount() async {
    final data = _data(await client.get('/inbox/unread-count'));
    return (data['count'] as num?)?.toInt() ?? 0;
  }

  Future<void> markInboxRead(String id) async => client.post('/inbox/$id/read');

  Future<void> markAllInboxRead() async => client.post('/inbox/read-all');

  Future<void> deleteInbox(String id) async => client.delete('/inbox/$id');

  // ------------------------------------------------------------------ devices

  Future<List<UserDevice>> fetchDevices() async {
    final data = _data(await client.get('/devices'));
    return (data['items'] as List? ?? const [])
        .map((e) => UserDevice.fromJson(Map<String, dynamic>.from(e as Map)))
        .toList();
  }

  Future<void> deleteDevice(int id) async => client.delete('/devices/$id');

  Future<void> registerDevice({
    required String deviceUid,
    required String platform,
    String? brand,
    String? model,
    String? deviceName,
    String? osVersion,
    String? systemName,
    String? appVersion,
    String? appBuild,
    bool isPhysical = true,
    String? loginMethod,
  }) async {
    await client.post('/device/register', data: {
      'device_uid': deviceUid,
      'platform': platform,
      'brand': brand,
      'model': model,
      'device_name': deviceName,
      'os_version': osVersion,
      'system_name': systemName,
      'app_version': appVersion,
      'app_build': appBuild,
      'is_physical_device': isPhysical,
      'login_method': loginMethod,
    });
  }

  Future<void> registerPushToken({required String fcmToken, required String platform, String? deviceUid}) async {
    await client.post('/device/push-token', data: {
      'fcm_token': fcmToken,
      'platform': platform,
      'device_uid': ?deviceUid,
    });
  }

  Future<void> logoutAllDevices() async => client.post('/devices/logout-all');

  // ------------------------------------------------------------------ profile

  Future<AppUser> updateProfile({required String name, required String email, String? phone}) async {
    final data = _data(await client.put('/profile', data: {'name': name, 'email': email, 'phone': phone}));
    return AppUser.fromJson(Map<String, dynamic>.from(data['user'] as Map));
  }

  Future<AppUser> uploadAvatar(String filePath) async {
    final form = FormData.fromMap({
      'avatar': await MultipartFile.fromFile(filePath, filename: filePath.split('/').last),
    });
    final response = await client.dio.post('/profile/avatar', data: form);
    final body = response.data is Map ? Map<String, dynamic>.from(response.data as Map) : <String, dynamic>{};
    if (response.statusCode != null && response.statusCode! >= 400) {
      throw ApiException((body['message'] ?? 'Could not upload the avatar.').toString(), statusCode: response.statusCode);
    }
    final data = _data(body);
    return AppUser.fromJson(Map<String, dynamic>.from(data['user'] as Map));
  }

  Future<AppUser> deleteAvatar() async {
    final data = _data(await client.delete('/profile/avatar'));
    return AppUser.fromJson(Map<String, dynamic>.from(data['user'] as Map));
  }

  Future<NotificationSettingsModel> fetchNotificationSettings() async =>
      NotificationSettingsModel.fromJson(_data(await client.get('/notification-settings')));

  Future<NotificationSettingsModel> updateNotificationSettings({bool? newEpisode, bool? continueWatching, bool? vipExpiry}) async {
    final data = _data(await client.put('/notification-settings', data: {
      'new_episode': ?newEpisode,
      'continue_watching': ?continueWatching,
      'vip_expiry': ?vipExpiry,
    }));
    return NotificationSettingsModel.fromJson(data);
  }

  // --------------------------------------------------------------------- auth

  Future<Object> login({required String email, required String password}) async {
    final response = await client.post('/auth/login', data: {'email': email, 'password': password});
    final data = _data(response);
    if (data['two_factor_required'] == true) {
      return TwoFactorChallenge((data['challenge_token'] ?? '').toString());
    }
    return AuthResult(
      user: AppUser.fromJson(Map<String, dynamic>.from(data['user'] as Map)),
      token: (data['token'] ?? '').toString(),
    );
  }

  Future<AuthResult> register({required String name, required String email, required String password, String? phone, String? referralCode}) async {
    final response = await client.post('/auth/register', data: {
      'name': name,
      'email': email,
      'password': password,
      'password_confirmation': password,
      if (phone != null && phone.isNotEmpty) 'phone': phone,
      if (referralCode != null && referralCode.isNotEmpty) 'referral_code': referralCode,
    });
    final data = _data(response);
    return AuthResult(
      user: AppUser.fromJson(Map<String, dynamic>.from(data['user'] as Map)),
      token: (data['token'] ?? '').toString(),
    );
  }

  Future<AuthResult> googleLogin(String idToken) async {
    final data = _data(await client.post('/auth/google', data: {'id_token': idToken}));
    return AuthResult(
      user: AppUser.fromJson(Map<String, dynamic>.from(data['user'] as Map)),
      token: (data['token'] ?? '').toString(),
    );
  }

  Future<AuthResult> phoneLogin(String firebaseIdToken) async {
    final data = _data(await client.post('/auth/phone', data: {'firebase_id_token': firebaseIdToken}));
    return AuthResult(
      user: AppUser.fromJson(Map<String, dynamic>.from(data['user'] as Map)),
      token: (data['token'] ?? '').toString(),
    );
  }

  Future<AuthResult> twoFactorVerify({required String challengeToken, required String code}) async {
    final data = _data(await client.post('/auth/2fa/verify', data: {'challenge_token': challengeToken, 'code': code}));
    return AuthResult(
      user: AppUser.fromJson(Map<String, dynamic>.from(data['user'] as Map)),
      token: (data['token'] ?? '').toString(),
    );
  }

  Future<String> refreshToken() async {
    final data = _data(await client.post('/auth/refresh'));
    return (data['token'] ?? '').toString();
  }

  Future<AppUser> me() async {
    final data = _data(await client.get('/auth/me'));
    return AppUser.fromJson(Map<String, dynamic>.from(data['user'] as Map));
  }

  Future<void> logout() async => client.post('/auth/logout');

  Future<void> deleteAccount() async => client.delete('/auth/account');

  Future<void> updatePassword({required String currentPassword, required String newPassword}) async {
    await client.post('/auth/password/update', data: {'current_password': currentPassword, 'new_password': newPassword});
  }

  Future<void> forgotPassword(String email) async => client.post('/auth/forgot-password', data: {'email': email});

  Future<void> resetPassword({required String email, required String code, required String password}) async {
    await client.post('/auth/reset-password', data: {'email': email, 'code': code, 'password': password});
  }

  Future<void> verifyEmailOtp(String code) async => client.post('/auth/email-otp/verify', data: {'code': code});

  Future<void> resendEmailOtp() async => client.post('/auth/email-otp/resend');

  Future<({String secret, String otpauthUrl})> twoFactorSetup() async {
    final data = _data(await client.post('/auth/2fa/setup'));
    return (secret: (data['secret'] ?? '').toString(), otpauthUrl: (data['otpauth_url'] ?? '').toString());
  }

  Future<void> twoFactorConfirm(String code) async => client.post('/auth/2fa/confirm', data: {'code': code});

  Future<void> twoFactorDisable(String code) async => client.post('/auth/2fa/disable', data: {'code': code});

  // ------------------------------------------------------------------ support

  Future<PageResult<SupportTicket>> fetchTickets({int page = 1}) async {
    final response = await client.get('/support/tickets', query: {'page': page});
    return PageResult.fromJson(response['data'], SupportTicket.fromJson);
  }

  Future<int> createTicket({required String subject, required String message}) async {
    final data = _data(await client.post('/support/tickets', data: {'subject': subject, 'message': message}));
    return (data['id'] as num?)?.toInt() ?? 0;
  }

  Future<SupportTicketDetail> fetchTicket(int id) async =>
      SupportTicketDetail.fromJson(_data(await client.get('/support/tickets/$id')));

  Future<void> replyTicket(int id, String message) async {
    await client.post('/support/tickets/$id/reply', data: {'message': message});
  }
}

String describeFile(File file) => file.path;
