class AppConfig {
  const AppConfig({
    required this.appName,
    required this.logo,
    required this.primaryColor,
    required this.primaryColorTo,
    required this.social,
    required this.supportEmail,
    required this.supportPhone,
    required this.playStoreUrl,
    required this.appStoreUrl,
    required this.privacyPolicyUrl,
    required this.termsUrl,
    required this.versionCode,
    required this.forceUpdate,
    required this.updateLink,
    required this.adsEnabled,
    required this.googleEnabled,
    required this.appleEnabled,
    required this.phoneEnabled,
    required this.googleClientId,
    required this.welcomeBonusCoins,
    required this.unlockCost,
    required this.dailyAdUnlockLimit,
    required this.inviteInviterCoins,
    required this.inviteInviteeCoins,
    required this.maintenanceMode,
    required this.pushEnabled,
    required this.pushFirebase,
    required this.raw,
  });

  final String appName;
  final String logo;
  final String primaryColor;
  final String primaryColorTo;
  final Map<String, String> social;
  final String supportEmail;
  final String supportPhone;
  final String playStoreUrl;
  final String appStoreUrl;
  final String privacyPolicyUrl;
  final String termsUrl;
  final String versionCode;
  final bool forceUpdate;
  final String updateLink;
  final bool adsEnabled;
  final bool googleEnabled;
  final bool appleEnabled;
  final bool phoneEnabled;
  final String googleClientId;
  final int welcomeBonusCoins;
  final int unlockCost;
  final int dailyAdUnlockLimit;
  final int inviteInviterCoins;
  final int inviteInviteeCoins;
  final bool maintenanceMode;
  final bool pushEnabled;
  final Map<String, String> pushFirebase;
  final Map<String, dynamic> raw;

  Map<String, dynamic> get ads => Map<String, dynamic>.from((raw['ads'] as Map?) ?? const {});

  factory AppConfig.fromJson(Map<String, dynamic> json) {
    Map<String, dynamic> section(String key) => Map<String, dynamic>.from((json[key] as Map?) ?? const {});
    final app = section('app');
    final support = section('support');
    final social = section('social');
    final store = section('store');
    final legal = section('legal');
    final update = section('update');
    final features = section('features');
    final auth = section('auth');
    final rewards = section('rewards');
    final push = section('push');
    final firebase = Map<String, dynamic>.from((push['firebase'] as Map?) ?? const {});

    return AppConfig(
      appName: app['name'] as String? ?? 'ViralStories AI',
      logo: app['logo'] as String? ?? '',
      primaryColor: app['primary_color'] as String? ?? '#e11d48',
      primaryColorTo: app['primary_color_to'] as String? ?? '#f97316',
      social: social.map((key, value) => MapEntry(key, value?.toString() ?? '')),
      supportEmail: support['email'] as String? ?? '',
      supportPhone: support['phone'] as String? ?? '',
      playStoreUrl: store['play_store_url'] as String? ?? '',
      appStoreUrl: store['app_store_url'] as String? ?? '',
      privacyPolicyUrl: legal['privacy_policy'] as String? ?? '',
      termsUrl: legal['terms_of_service'] as String? ?? '',
      versionCode: update['version_code']?.toString() ?? '1',
      forceUpdate: update['force_update'] == true,
      updateLink: update['update_link'] as String? ?? '',
      adsEnabled: features['ads_enabled'] == true,
      googleEnabled: auth['google'] == true,
      appleEnabled: auth['apple'] == true,
      phoneEnabled: auth['phone'] == true,
      googleClientId: auth['google_client_id'] as String? ?? '',
      welcomeBonusCoins: (rewards['welcome_bonus_coins'] as num?)?.toInt() ?? 10,
      unlockCost: (rewards['episode_unlock_cost'] as num?)?.toInt() ?? 20,
      dailyAdUnlockLimit: (rewards['daily_ad_unlock_limit'] as num?)?.toInt() ?? 3,
      inviteInviterCoins: (rewards['invite_inviter_coins'] as num?)?.toInt() ?? 50,
      inviteInviteeCoins: (rewards['invite_invitee_coins'] as num?)?.toInt() ?? 30,
      maintenanceMode: app['maintenance_mode'] == true,
      pushEnabled: push['enabled'] == true,
      pushFirebase: firebase.map((key, value) => MapEntry(key, value?.toString() ?? '')),
      raw: json,
    );
  }
}
