import 'package:flutter_test/flutter_test.dart';
import 'package:viralstories/core/state.dart';

void main() {
  test('L10n translates, falls back to the key and fills placeholders', () {
    const l10n = L10n({
      'sign_in': 'Sign in',
      'coins_bonus_extra': '+{coins} bonus',
      'empty_value': null,
    });

    expect(l10n.t('sign_in'), 'Sign in');
    expect(l10n.t('coins_bonus_extra', args: {'coins': '25'}), '+25 bonus');
    expect(l10n.t('empty_value'), 'empty_value');
    expect(l10n.t('missing_key'), 'missing_key');
  });

  test('SessionState reports authentication only when both user and token exist', () {
    expect(const SessionState().isAuthenticated, isFalse);
    expect(const SessionState(token: 't').isAuthenticated, isFalse);
    expect(const SessionState(restored: true).isAuthenticated, isFalse);
  });
}
