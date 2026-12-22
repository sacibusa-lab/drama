class AppUser {
  const AppUser({
    required this.id,
    required this.uid,
    required this.name,
    required this.username,
    required this.email,
    this.phone,
    this.avatar,
    required this.coins,
    required this.bonusCoins,
    required this.vip,
    this.vipExpiresAt,
    required this.referralCode,
    required this.emailVerified,
  });

  final int id;
  final String uid;
  final String name;
  final String username;
  final String email;
  final String? phone;
  final String? avatar;
  final int coins;
  final int bonusCoins;
  final bool vip;
  final DateTime? vipExpiresAt;
  final String referralCode;
  final bool emailVerified;

  factory AppUser.fromJson(Map<String, dynamic> json) {
    return AppUser(
      id: (json['id'] as num).toInt(),
      uid: json['uid'] as String? ?? '',
      name: json['name'] as String? ?? '',
      username: json['username'] as String? ?? '',
      email: json['email'] as String? ?? '',
      phone: json['phone'] as String?,
      avatar: json['avatar'] as String?,
      coins: (json['coins'] as num?)?.toInt() ?? 0,
      bonusCoins: (json['bonus_coins'] as num?)?.toInt() ?? 0,
      vip: json['vip'] == true,
      vipExpiresAt: json['vip_expires_at'] == null ? null : DateTime.tryParse(json['vip_expires_at'] as String),
      referralCode: json['referral_code'] as String? ?? '',
      emailVerified: json['email_verified'] == true,
    );
  }

  Map<String, dynamic> toJson() => {
        'id': id,
        'uid': uid,
        'name': name,
        'username': username,
        'email': email,
        'phone': phone,
        'avatar': avatar,
        'coins': coins,
        'bonus_coins': bonusCoins,
        'vip': vip,
        'vip_expires_at': vipExpiresAt?.toIso8601String(),
        'referral_code': referralCode,
        'email_verified': emailVerified,
      };
}
