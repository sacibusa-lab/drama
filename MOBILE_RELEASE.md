# ViralStories mobile — release & store setup

Everything that needs a store/Google/Apple account before the app can be published. The app itself is
feature-complete against the API in [MOBILE_API.md](./MOBILE_API.md); the steps below are per-environment configuration.

Bundle / application id (both platforms): `com.viralstoriesai.viralstories`
App name: `ViralStories` · API base: `https://viralstoriesai.com/api/v1` (override with `--dart-define=API_BASE_URL=…`)

---

## 1. Android release signing

1. Create a keystore (keep it and its passwords in your password manager — Play Store uploads must always use the same key):

   ```bash
   keytool -genkey -v -keystore ~/keys/viralstories-upload.jks \
     -keyalg RSA -keysize 2048 -validity 10000 -alias upload \
     -dname "CN=ViralStories, OU=Mobile, O=ViralStories AI, L=Lagos, C=NG"
   ```

2. Create `mobile/android/key.properties` (git-ignored):

   ```properties
   storePassword=<keystore password>
   keyPassword=<key password>
   keyAlias=upload
   storeFile=/absolute/path/to/viralstories-upload.jks
   ```

3. `android/app/build.gradle.kts` already reads this file: when present the release build is signed with it,
   when absent it falls back to the debug key so `flutter run --release` keeps working. Nothing else to edit.

4. Build:

   ```bash
   cd mobile
   flutter build appbundle --release \
     --dart-define=API_BASE_URL=https://viralstoriesai.com/api/v1
   # output: build/app/outputs/bundle/release/app-release.aab
   ```

CI (`.github/workflows/mobile.yml`) builds a signed-capable release APK and uploads it as an artifact. To sign in CI,
base64 the keystore into the `ANDROID_KEYSTORE_BASE64` repository secret and add `KEYSTORE_PASSWORD`, `KEY_PASSWORD`,
`KEY_ALIAS`; write them to `android/key.properties` in a workflow step before `flutter build`.

Bump `version:` in `mobile/pubspec.yaml` (`1.0.0+1`) for every store submission — `versionCode` comes from it.

## 2. iOS signing

1. `cd mobile/ios && pod install` (or just `flutter build ipa`), open `Runner.xcworkspace` in Xcode.
2. Runner → Signing & Capabilities: pick your team, keep bundle id `com.viralstoriesai.viralstories`,
   add **In-App Purchase**, **Push Notifications**, **Sign in with Apple**, and the **Background Modes → Remote notifications** capability.
3. `Info.plist` already has the display name and `NSAppTransportSecurity` is not needed (all endpoints are HTTPS).
   For Google Sign-In add a URL scheme equal to the *reversed* iOS client id from Google Cloud (see §5).
4. Build: `flutter build ipa --release --dart-define=API_BASE_URL=https://viralstoriesai.com/api/v1`.

## 3. In-app purchases (coin packs + VIP)

Store product ids are the package `code` values from Admin → Coin Packages / Membership Packages
(e.g. `coins_500`, `vip_month`). The app reads `product_id` from `POST /api/v1/checkout` and purchases exactly that id.

- Google Play Console → Monetise → Products → **In-app products** (consumable coin packs, `coins_*`) and
  **Subscriptions** (`vip_*`). Same id, same price as the admin package, activate every product.
- App Store Connect → Features → In-App Purchases (consumable `coins_*`) and Subscriptions (`vip_*`) with matching prices.
- After a purchase the app calls `POST /payments/google-play/verify` / `POST /payments/app-store/verify`.

### Server-side receipt verification (required before publishing)

Both verify endpoints verify the receipt with the store; unverifiable receipts are rejected with `422` and the
transaction stays `pending`. Configure these settings (Admin → Settings → `Settings` table, or `setting_put`):

| setting | value |
| --- | --- |
| `google_play_service_account_json` | full JSON of a Google Cloud service account with the **Play Developer API** enabled and the app granted *View financial data / Manage orders* in Play Console → Users & permissions |
| `android_package_name` | `com.viralstoriesai.viralstories` |
| `app_store_shared_secret` | App Store Connect → App → App Information → *App-Specific Shared Secret* |

When those settings are empty the endpoints fall back to trusting the posted token and write
`… accepted without server verification (verifier not configured)` to the activity log — fine for staging, not for production.

## 4. Firebase Cloud Messaging (push)

1. Firebase console → create project → add Android app (`com.viralstoriesai.viralstories`) and iOS app (same bundle id).
2. Android: download `google-services.json` to `mobile/android/app/` (git-ignored). The app itself initialises
   Firebase at runtime from `/app/config` → `push.firebase` (web API key, project id, app id, sender id) so
   `google-services.json` is only needed for the FCM/Google services Gradle plugin; without it Android still works
   because the runtime options are used. Adding the plugin is optional.
3. iOS: upload an APNs authentication key (`.p8`) in Firebase → Project settings → Cloud Messaging.
4. Fill the same four values in Admin → Settings → **Push Notifications**
   (`firebase_web_api_key`, `firebase_project_id`, `firebase_web_app_id`, `firebase_web_messaging_sender_id`).
   `/app/config` then reports `push.enabled = true` and the app registers the device via `POST /api/v1/devices`
   after login (and refreshes the token when FCM rotates it).
5. Notifications sent from Admin → Notifications are stored in-app; push delivery uses the stored `fcm_token`s.

## 5. Google & Apple sign-in

- **Google:** create an OAuth *web* client in Google Cloud (the server already supports `/auth/google` with an
  `id_token`). Save its client id in the `google_client_id` setting — `/app/config` exposes it as
  `auth.google_client_id` and the app passes it as `serverClientId` to `google_sign_in`, which returns the `id_token`
  the app posts to `/auth/google`. Add the Android OAuth client with the release keystore's SHA-1 as well.
  iOS: add the reversed client id URL scheme to `Info.plist` (`CFBundleURLTypes`) and the iOS client id to `GIDClientID` if prompted by the SDK.
- **Apple:** enable *Sign in with Apple* on the App ID and the Xcode capability (§2). The app posts the identity token
  to `/auth/apple`. Google/Apple buttons only appear when the admin toggles *Google login* / *Apple login* are on.

## 6. AdMob (rewarded unlocks)

1. AdMob → Apps → add Android/iOS app (`com.viralstoriesai.viralstories`), create **Rewarded** ad units for each platform.
2. Set the ad unit ids + app ids in Admin → Settings → Ads (`admob_rewarded_id`, `admob_app_id`, …) and switch
   `admob_status` on. The app only offers the "watch a rewarded ad" option when `admob_status` is true and
   `admob_rewarded_id` is filled (it reads `/app/config` → `ads`).
3. In AdMob → ad unit → **Server-side verification (SSV)**: set the callback URL to
   `https://viralstoriesai.com/api/v1/ads/admob/ssv`. The app passes `user_id` + `custom_data={"episode_id":N}` as SSV
   options, and only the verified callback unlocks the episode (`POST /episodes/{id}/unlock` with `method: ad` returns 422 by design).
   The callback honours `rewards.daily_ad_unlock_limit` from the admin settings.
4. Android needs the AdMob **app id** meta-data in `AndroidManifest.xml` before AdMob initialises:

   ```xml
   <meta-data
       android:name="com.google.android.gms.ads.APPLICATION_ID"
       android:value="ca-app-pub-XXXXXXXXXXXXXXXX~YYYYYYYYYY"/>
   ```

   iOS reads `GADApplicationIdentifier` from `Info.plist` (same `admob_app_id` value). Until you add your own ids the
   plugins use Google's test ids — rewarded ads still show test creatives in debug builds.
5. Add `ADMOB_SSV_VERIFY=true` (default) on the server so the signature check is enforced; `false` is for local testing only.

## 7. Brand assets

Icons and splash screens are generated from `mobile/tool/generate_brand_assets.py` (Pillow) — change the colour constants at
the top to match Admin → Brand colours and run:

```bash
python3 -m pip install pillow   # once
cd mobile && python3 tool/generate_brand_assets.py
```

The script writes every Android mipmap density, every iOS `AppIcon` size and the iOS `LaunchImage` set. Android uses the
dark `#0B0B10` splash background (`res/values/colors.xml` → `splash_background`) with the centred icon; iOS uses the same
colour in `LaunchScreen.storyboard`.

## 8. Store listing checklist

- [ ] Signed release build (AAB for Play, IPA for App Store) with `API_BASE_URL=https://viralstoriesai.com/api/v1`
- [ ] Privacy policy + terms URLs from Admin → Settings → Legal (both stores require them)
- [ ] Account deletion path (Play requires an in-app or web URL): `/profile` → edit profile, plus the support email
- [ ] Content rating (drama violence/sexual references), age gate if required
- [ ] Screenshots (phone + 7" tablet), feature graphic 1024×500, app icon 512×512 (use `ic_launcher` 512 output)
- [ ] Data safety form: email/phone/name collected, purchase history, device ids (FCM), no ads data sharing beyond AdMob
- [ ] `version` bumped in `pubspec.yaml`, release notes written
- [ ] Server `.env` production + `DEPLOYMENT.md` runbook done, HTTPS live, `php artisan config:cache` run
- [ ] Settings verified on live: push values, google_client_id, admob ids, store receipt settings, SSV callback URL

## 9. Local run

```bash
cd mobile
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1   # Android emulator → herd/local server
flutter run --dart-define=API_BASE_URL=http://127.0.0.1:8000/api/v1  # iOS simulator
flutter analyze && flutter test
```
