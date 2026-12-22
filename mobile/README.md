# ViralStories AI — Flutter app

Android + iOS client for the ViralStories AI short-drama platform. It talks to the Laravel REST API
documented in [`../MOBILE_API.md`](../MOBILE_API.md).

## Features in this build

- Bootstrap from `GET /api/v1/app/config` (branding, colours, feature flags, social/legal links).
- Email sign-in and registration (with optional referral code), session persisted in
  `SharedPreferences`, automatic restore + profile refresh, sign-out.
- Home feed: categories, continue watching (with progress bars), featured / trending / latest rows.
- Catalog: category lists and search (`GET /series`) with paging, series detail with episode grid,
  lock badges, coin / rewarded-ad unlock flow and favourite toggle.
- Player: signed stream URL playback, start event, progress report every 10 s and on exit.
- My List and watch history tabs, profile (coins, VIP badge, referral code, email verification,
  wallet / rewards / notifications shortcuts, legal + support links).
- Wallet: coin balance, VIP badge, coin packages, membership plans, recent transactions, and the
  full in-app purchase flow — `POST /checkout` → Google Play Billing / StoreKit purchase
  (`in_app_purchase`) → `POST /payments/google-play|app-store/verify` → coins/VIP credited.
  For web gateways (Paystack etc.) the returned `payment_url` is opened in the browser.
- Earn Rewards: 7-day check-in streak with daily claim, reward tasks and the invite/referral code
  with copy-to-clipboard.
- Notifications: list with unread markers, open/mark read, mark all read (bell icon in the home
  app bar and a Profile shortcut), plus FCM push registration (`POST /devices`) once Firebase is
  configured in Admin → Settings → Push Notifications.
- Accounts: forgot/reset password, edit profile (name, email, phone, avatar) and Google / Apple
  sign-in when those providers are enabled in the admin settings.
- Gates: maintenance screen (`app.maintenance_mode`) and force-update screen driven by
  `update.version_code` / `update.force_update` from `/app/config`.
- Branded launcher icons and dark splash screens for both platforms (regenerate with
  `python3 tool/generate_brand_assets.py`, see below).

## Requirements

- Flutter 3.50+ (Dart 3.14+) — https://docs.flutter.dev/get-started/install
- Android Studio (Android SDK) for Android builds; Xcode + CocoaPods for iOS builds.

## Run

```bash
cd mobile
flutter pub get

# Android emulator / device against the local backend (10.0.2.2 reaches the host):
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1

# iOS simulator against the local backend:
flutter run --dart-define=API_BASE_URL=http://127.0.0.1:8000/api/v1

# Production build (default base URL is https://viralstoriesai.com/api/v1):
flutter run
```

`API_BASE_URL` defaults to `https://viralstoriesai.com/api/v1`.

## Tests & analysis

```bash
flutter analyze
flutter test
```

## Building an installable app

Local builds need the platform toolchains:

```bash
# Android (Android Studio + Android SDK installed)
flutter build apk --release --dart-define=API_BASE_URL=https://viralstoriesai.com/api/v1
# -> build/app/outputs/flutter-apk/app-release.apk  (signed with the debug key until
#    android/key.properties exists — see ../MOBILE_RELEASE.md §1)

# iOS (macOS with Xcode + CocoaPods; requires an Apple Developer team for a device build)
flutter build ipa --release --dart-define=API_BASE_URL=https://viralstoriesai.com/api/v1
```

If you don't have the Android toolchain handy, the GitHub Actions workflow
[`.github/workflows/mobile.yml`](../.github/workflows/mobile.yml) runs `flutter analyze` +
`flutter test` and uploads a `viralstories-android-apk` artifact on every push that touches
`mobile/` (it can also be triggered manually from the Actions tab). Before shipping to the Play
Store, follow [`../MOBILE_RELEASE.md`](../MOBILE_RELEASE.md): release keystore, store products
matching the coin/VIP package codes (`coins_*`, `vip_*`), receipt-verification settings, Firebase,
AdMob (rewarded SSV callback) and Google/Apple sign-in setup.

## Brand assets

`tool/generate_brand_assets.py` (Pillow) renders the launcher icon and splash artwork for every
Android density and iOS slot from the brand gradient:

```bash
python3 -m pip install pillow
python3 tool/generate_brand_assets.py
```

## Project layout

```
lib/
  main.dart                     entry point
  app.dart                      MaterialApp, theme, auth gate, bottom navigation shell
  core/
    api_client.dart             Dio client, bearer token interceptor, ApiException
    auth_controller.dart        Riverpod auth state + SharedPreferences persistence
    app_config.dart             /app/config model
    theme.dart                  brand colour theme + number/duration helpers
    ads.dart                    rewarded ads (AdMob) with SSV options + poll timings
    billing.dart                in-app purchase (Google Play / StoreKit) wrapper
    push.dart                   Firebase Cloud Messaging registration
    social_auth.dart            Google / Apple sign-in
    version_gate.dart           maintenance + force-update helpers
  models/                       AppUser, Series, Episode, SeriesDetail, HomeFeed, ...
  services/api_service.dart     typed wrapper around every v1 endpoint
  features/
    auth/                       login (email/phone/social), register, forgot/reset, edit profile
    home/                       home feed
    catalog/                    series list (paging/search) + series detail with unlock flow
    player/                     video player + progress reporting
    library/                    my list + watch history
    profile/                    account summary, shortcuts, legal links, sign out
    wallet/                     coin packs, VIP plans, purchases, transactions
    rewards/                    check-in streak, tasks, invite/referral
    notifications/              notification list
    gates/                      maintenance + force-update screens
  widgets/                      poster card, section row
tool/generate_brand_assets.py   icon + splash generator (Pillow)
```

## Android / iOS notes

- `android/app/src/main/res/xml/network_security_config.xml` allows cleartext HTTP only for
  `10.0.2.2`, `localhost` and `127.0.0.1`, so production traffic stays HTTPS-only.
- Android app id / iOS bundle id: `com.viralstoriesai.viralstories`.
- Push notifications (FCM), Google/Apple sign-in, rewarded-ad unlocks (AdMob SSV) and store
  purchases are wired end-to-end; they activate as soon as the matching values are saved in the
  admin Settings (see [`../MOBILE_RELEASE.md`](../MOBILE_RELEASE.md) §3–§6).
- Icon/splash colours live in `tool/generate_brand_assets.py`; Android splash background is
  `res/values/colors.xml` → `splash_background`, iOS uses the same colour in `LaunchScreen.storyboard`.
