import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:google_sign_in/google_sign_in.dart';
import 'package:sign_in_with_apple/sign_in_with_apple.dart';

class SocialCredential {
  const SocialCredential({this.email, this.name, this.idToken});

  final String? email;
  final String? name;
  final String? idToken;

  bool get isEmpty => (email == null || email!.isEmpty) && (idToken == null || idToken!.isEmpty);
}

abstract class SocialAuthService {
  Future<SocialCredential?> signInWithGoogle({String? serverClientId});

  Future<SocialCredential?> signInWithApple();
}

class NativeSocialAuthService implements SocialAuthService {
  bool _googleInitialized = false;

  Future<void> _ensureGoogleInitialized(String? serverClientId) async {
    if (_googleInitialized) return;
    await GoogleSignIn.instance.initialize(serverClientId: serverClientId);
    _googleInitialized = true;
  }

  @override
  Future<SocialCredential?> signInWithGoogle({String? serverClientId}) async {
    await _ensureGoogleInitialized(serverClientId);
    final account = await GoogleSignIn.instance.authenticate();
    return SocialCredential(email: account.email, name: account.displayName, idToken: account.authentication.idToken);
  }

  @override
  Future<SocialCredential?> signInWithApple() async {
    final credential = await SignInWithApple.getAppleIDCredential(
      scopes: [AppleIDAuthorizationScopes.email, AppleIDAuthorizationScopes.fullName],
    );
    final name = [credential.givenName, credential.familyName].where((part) => part != null && part.isNotEmpty).join(' ');
    return SocialCredential(
      email: credential.email,
      name: name.isEmpty ? null : name,
      idToken: credential.identityToken,
    );
  }
}

final socialAuthServiceProvider = Provider<SocialAuthService>((ref) => NativeSocialAuthService());
