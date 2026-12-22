# ViralStories AI — Flutter app

Android + iOS client for the ViralStories AI short-drama platform. It speaks the same `/api/v1` contract as the
original DrameReel app (see [`../MOBILE_API.md`](../MOBILE_API.md)) and ships the original app's imagery, fonts and
translated copy (`/translations`, 9 languages).

## Features

- **Bootstrap** — splash screen loading `/settings`, `/app-config`, `/languages`, `/translations`, maintenance screen,
  force-update gate (compares `general.version_code` with the installed build number) and session restore.
- **Auth** — email/username/phone + password sign-in, registration (welcome bonus + referral code), Google sign-in,
  phone sign-in (Firebase), 6-digit email OTP verification, TOTP two-factor challenge, forgot/reset password.
- **Home** — hero carousel, category chips, continue watching, `new_releases` / `popular` / featured genre / `premium` /
  genre rows, coin chip, unread inbox badge, floating rewards button, reels entry.
- **Catalog** — genres tab with per-genre sections and paged genre lists, search with trending + recent searches,
  vertical reels feed (recommendations), series grid cards.
- **Watch** — video player, episode switcher (30 per page), lock overlay with coin unlock / rewarded-ad unlock
  (AdMob SSV ticket flow) / VIP upsell, like, watchlist toggle, share, report episode, auto next episode, watch
  progress sync every 10 s, "you may also like".
- **Library** — My List (paged), unlocked episodes, purchase history, continue watching (removable).
- **Profile (Mine)** — header with coins + VIP banner, account edit (name/email/phone, avatar upload, account deletion),
  watchlist / wallet / rewards / invite / inbox / unlocked / purchases / support / notifications / language / settings.
- **Wallet** — coin packs, VIP tiers with promo pricing, payment provider sheet (Stripe, PayPal, Flutterwave, Razorpay,
  Paystack, Google Play, App Store), `payments/checkout` → store billing (`in_app_purchase`) → `payments/*/verify`,
  or web checkout in a WebView followed by order polling.
- **Rewards** — 7-day check-in schedule, daily tasks (ad tasks via rewarded ads, link tasks via browser), available
  coin summary; Invite friends with share sheet + redeem code.
- **Inbox / Support** — inbox list (unread state, mark read, mark all, delete, deep links), support tickets with a
  threaded conversation and replies.
- **Account security** — devices list with sign-out per device / all other devices, TOTP 2FA setup, password change,
  notification toggles.
- **Push** — Firebase Messaging registration (`POST /device/push-token`) after sign-in.
- **Branding** — original 68 images + 4 fonts (LexendDeca, Almarai, Galada, Montserrat); theme colours from
  `/settings` (`primary_color`, `primary_color_to`).

## Run

```bash
cd mobile
flutter pub get

# Android emulator / device against the local backend (10.0.2.2 reaches the host):
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1

# iOS simulator:
flutter run --dart-define=API_BASE_URL=http://127.0.0.1:8000/api/v1

# Production (defaults): API_BASE_URL=https://viralstoriesai.com/api/v1
flutter run
```

The `X-App-Key` header defaults to the keys generated for this app
(`--dart-define=APP_KEY_ANDROID=…`, `--dart-define=APP_KEY_IOS=…`); they must match `APP_API_KEYS` on the server.

## Tests & analysis

```bash
flutter analyze
flutter test
```

## Building

```bash
flutter build apk --release --dart-define=API_BASE_URL=https://viralstoriesai.com/api/v1
flutter build ipa --release --dart-define=API_BASE_URL=https://viralstoriesai.com/api/v1
```

Release signing, store products, receipt verification, Firebase, AdMob SSV, Google/Apple sign-in and the store
checklist are documented in [`../MOBILE_RELEASE.md`](../MOBILE_RELEASE.md). The GitHub Actions workflow
[`.github/workflows/mobile.yml`](../.github/workflows/mobile.yml) runs analyze + tests and uploads a release APK.

## Project layout

```
lib/
  main.dart                       entry point
  app.dart                        MaterialApp.router + GoRouter table + theme
  core/
    api_client.dart               Dio client: X-App-Key / X-App-Platform / bearer, ApiException
    api_service.dart              typed wrapper for every /api/v1 endpoint
    models.dart                   API models (user, series, home, watch, wallet, rewards, inbox, …)
    state.dart                    Riverpod providers: session, settings, app-config, languages, translations, l10n
    theme.dart                    brand theme from /settings colours
    ads.dart                      rewarded ads (AdMob) with SSV options
    billing.dart                  in-app purchase wrapper (Google Play / StoreKit)
    push.dart                     Firebase Messaging registration
    social_auth.dart              Google sign-in
    format.dart                   number / money / duration / date helpers
  features/
    splash/ shell/ home/ genres/ search/ reels/ watch/ my_list/ profile/ wallet/ rewards/ referral/ inbox/ support/ auth/ legal/
  widgets/ui.dart                 shared cards, empty/error/loading states, pill tabs
tool/generate_brand_assets.py     launcher icon + splash generator (Pillow)
```
