# ViralStories AI — Mobile REST API (v1)

Base URL: `https://viralstoriesai.com/api/v1` (local: `http://127.0.0.1:8000/api/v1`)

All endpoints accept and return JSON. Send `Accept: application/json`.

- **Public** endpoints work anonymously; if you send `Authorization: Bearer <token>` they return per-user fields (lock state, favourite flags, continue watching).
- **Protected** endpoints require `Authorization: Bearer <token>` (Laravel Sanctum). Token is returned by every login/register/social endpoint.
- Success: `{ "status": true, ... }`. Errors: `{ "status": false, "message": "…" }` with HTTP `401` (no/expired token), `403` (banned), `404`, `422` (validation) or `500`.

## 1. Bootstrap & catalog (public)

### GET /app/config?platform=android|ios
App bootstrap: branding, support/social links, store links, update policy, feature flags, auth providers, reward rules and the ad unit ids for the platform.

```json
{ "status": true, "data": {
  "app": { "name", "logo", "player_loading_logo", "primary_color", "primary_color_to", "theme_color_mode", "maintenance_mode" },
  "support": { "email", "phone" },
  "social": { "facebook", "twitter", "instagram", "youtube", "tiktok", "snapchat", "telegram", "whatsapp" },
  "store": { "play_store_url", "app_store_url" },
  "legal": { "privacy_policy", "terms_of_service", "rate_us_link" },
  "update": { "platform", "version_code", "force_update", "update_link" },
  "features": { "cast_enabled", "ads_enabled", "ad_provider", "ad_type" },
  "auth": { "google", "google_client_id", "apple", "phone", "email_verification_skip", "username_prefix" },
  "push": { "enabled", "firebase": { "apiKey", "projectId", "storageBucket", "messagingSenderId", "appId" } },
  "rewards": { "welcome_bonus_coins", "episode_unlock_cost", "daily_ad_unlock_limit", "invite_inviter_coins", "invite_invitee_coins" },
  "ads": { "admob_*", "applovin_*", "unity_*", "ironsource_*", "vast_*", "mediation_mode", "mediation_weights" }
} }
```

`update.version_code` / `update.force_update` drive the "update required" gate (compare against the installed app version) and
`app.maintenance_mode` short-circuits the app to a maintenance screen. `auth.google_client_id` is the
OAuth web client id the app must pass as `serverClientId` to Google Sign-In so the returned `id_token` can be
posted to `/auth/google`. `push.enabled` turns true once the four Firebase web settings
(`firebase_web_api_key`, `firebase_project_id`, `firebase_web_app_id`, `firebase_web_messaging_sender_id`) are saved in
Admin → Settings → Push Notifications; `push.firebase.*` matches the Firebase client options so `firebase_core` can be
initialised at runtime without `google-services.json`.

### GET /home
`{ featured[], trending[], latest[], continue_watching[], categories[] }` — *continue_watching* is filled when authenticated (`series`, `episode_id`, `episode_number`, `progress_ms`, `duration_ms`, `watched_at`).

### GET /categories
Active categories ordered by `sort_order`: `id, name, slug, description, icon, image, sort_order`.

### GET /series
Query: `category=<slug>`, `search=<text>`, `featured=1`, `premium=1`, `free=1`, `sort=latest|views|likes|title`, `page`, `per_page` (max 50).
Response: `data[]` (series cards) + `meta { current_page, per_page, total, last_page }`.

Series card: `id, title, slug, synopsis, poster, featured_image, is_premium, is_featured, is_dubbed, content_rating, free_episodes, episode_price, views, likes, genres[], episodes_count, created_at`.

### GET /series/{slug}
Series card + `episodes[]` (`id, series_id, number, title, source_type, quality, is_locked, video_url, embed_code`), `is_favorite`, `resume_episode_number`, `progress_ms`.

Unlock rules (same as the website): non-premium series are always open; premium series open episodes `<= free_episodes`; VIP members open everything; otherwise an episode must be unlocked (coins / rewarded ad) — locked episodes return `video_url: ""`.

### GET /episodes/{episode}
Episode + `series` card, `unlock_price`, `coins` (logged-in balance), `vip`. Signed `video_url` only when the episode is open.

### GET /coin-packages · GET /membership-packages
Active packages for the top-up/VIP screens (`bonus_active`, `effective_amount` computed).

## 2. Authentication

| Method | Endpoint | Body |
| --- | --- | --- |
| POST | /auth/register | `name, email, password, referral_code?, phone?, device_name?` |
| POST | /auth/login | `email` (or username/uid) **or** `phone`, `password`, `device_name?` |
| POST | /auth/google | `email` or `id_token`, `name?` |
| POST | /auth/apple | `email` or `identityToken`, `name?` |
| POST | /auth/phone | `phone`, `name?` |
| POST | /auth/forgot-password | `email` → sends 6-digit code |
| POST | /auth/reset-password | `email, code, password` |

All return `{ status, token, token_type: "Bearer", user }` (except forgot/reset). Register applies the welcome bonus and, when `referral_code` matches, credits both inviter and invitee.

### Protected auth
- `GET /auth/me` → `{ status, user }`
- `POST /auth/logout` → revokes current token
- `PUT /profile` → `name?, email?, phone?, avatar?`

User object: `id, uid, name, username, email, phone, avatar, coins, bonus_coins, vip, vip_expires_at, referral_code, email_verified, created_at`.

## 3. Playback & episode actions (protected)

- `POST /episodes/{episode}/start` — analytics start event (`episode_starts`).
- `POST /episodes/{episode}/progress` — body `progress_ms, duration_ms?` → upserts watch history / continue watching.
- `POST /episodes/{episode}/unlock` — body `method: coins|ad`.
  - `coins` deducts `episode_price` (or `episode_unlock_cost`) coins and returns the unlocked episode (`video_url` filled) + new `coins`.
  - `ad` does **not** unlock by itself: the client shows a rewarded ad and the unlock is granted by the AdMob SSV callback
    `GET|POST /ads/admob/ssv?…&signature=…` (ECDSA-SHA256 verified against Google's public keys, honours `daily_ad_unlock_limit`).
    Calling `unlock` with `method: ad` returns `422` (`"Rewarded unlocks are granted by the ad network. Watch the rewarded ad to unlock this episode."`);
    the client instead shows the rewarded ad with `user_id` + `custom_data={"episode_id":N}` as server-side verification
    options and then polls `GET /episodes/{episode}` until `is_locked` flips to false. The callback expects
    `key_id`, `signature` (ECDSA-SHA256 over the query string before `&signature=`), `user_id` and
    `custom_data={"episode_id":N}`, and honours `rewards.daily_ad_unlock_limit` (0 = unlimited).
    Locally, disable signature checks with `ADMOB_SSV_VERIFY=false` and simulate:
    `GET /api/v1/ads/admob/ssv?user_id=<id>&custom_data={"episode_id":<id>}&signature=x`.
- `POST /episodes/{episode}/report` — body `reason, details?`.

## 4. Library (protected)

- `GET /my-list` — favourites (series cards).
- `POST /series/{series}/favorite` → `{ status, message, is_favorite }`.
- `POST /series/{series}/like` → `{ status, liked, likes }`.
- `GET /history` — `[{ series, episode_id, episode_number, progress_ms, duration_ms, watched_at }]`.
- `DELETE /history/{series}` — remove one series from history.

## 5. Wallet & rewards (protected)

- `GET /wallet` → `{ data: { user, transactions[] } }` (last 20 transactions: `id, type, package_name, coins, amount, currency, gateway, status, paid_at, created_at`).
- `POST /checkout` — body `item_type: coins|membership, item_id, gateway: google_play|app_store|paystack|stripe|paypal|flutterwave|razorpay`.
  Creates a pending transaction and returns:
  `{ transaction_id, gateway, item_type, package_name, coins, amount, currency, status }` plus
  - store gateways (`google_play`, `app_store`): `product_id` (package `code`, use it as the store product id) and `verify_url`;
  - web gateways: `payment_url` (open in a WebView/browser; the webhook marks the order paid).
  After a store purchase completes, call `POST /payments/google-play/verify` (`purchase_token`, `transaction_id`) or
  `POST /payments/app-store/verify` (`receipt`/`signedPayload`, `transaction_id`) — the transaction is marked paid and coins/VIP are credited.
  Both endpoints verify the receipt with the store before crediting:
  `google_play` uses the Play Developer API (service-account JSON in setting `google_play_service_account_json`,
  package name in `android_package_name`, `purchaseState` must be `0`), `app_store` posts to Apple's `verifyReceipt`
  (shared secret in `app_store_shared_secret`, sandbox fallback via status `21007`). An unverifiable receipt returns `422`
  and the transaction stays `pending`. When those settings are empty the endpoints fall back to trusting the posted
  token (the fallback is written to the activity log) so local/staging builds keep working — configure them before
  opening the store listings.
- `GET /rewards` → `{ coins, checked_in_today, streak, next_day, next_reward, schedule[], tasks[], referral_code, invite_inviter_coins, invite_invitee_coins, friends_joined }` (send `platform=android|ios`).
- `POST /rewards/checkin` → daily streak reward (`status, message, data { day, coins, balance }`).
- `POST /rewards/tasks/{task}/complete` → daily task reward.

In-app purchases use the `POST /checkout` → store billing → `POST /payments/*/verify` flow described above.

## 6. Notifications & devices (protected)

- `GET /notifications` → `{ data: [{ id, title, body, image_url, action_url, is_read, created_at }], unread_count }`.
- `POST /notifications/{id}/read` · `POST /notifications/read-all`.
- `POST /devices` — body `fcm_token, platform: android|ios|web, device?, name?, app_version?` → stores the FCM token on the user and in `user_devices` for push delivery.

## 7. Webhooks (server-to-server, no auth header)

`POST /webhooks/{paystack,stripe,paypal,flutterwave,razorpay,google_play}` and `POST /webhooks/store/{app-store,google-play}` — mark transactions paid via `mark_transaction_paid()`.

---

## Flutter app

The app lives in `mobile/` (Flutter 3.50, Android + iOS from one codebase) and consumes the endpoints above:

- `core/` — Dio client with `Authorization: Bearer` interceptor and 401 handling, `AppConfig` bootstrap from `/app/config`,
  theme from `app.primary_color`/`primary_color_to`, `ConfigGate` (maintenance screen + force-update via `package_info_plus`),
  `RewardedAdService` (`google_mobile_ads`, SSV-backed unlock polling), `PushService`/`PushRegistrar` (`firebase_messaging`),
  `SocialAuthService` (`google_sign_in`, `sign_in_with_apple`), `BillingService` (`in_app_purchase`).
- `features/auth` — login (email/phone + Google/Apple), register, forgot/reset password, edit profile.
- `features/home` — featured/trending/latest rows + continue watching.
- `features/catalog` — categories, search, series detail with episode grid (coin unlock, rewarded-ad unlock).
- `features/player` — `video_player` with signed stream URLs, progress reporting every ~10 s.
- `features/wallet` — coin packs, VIP plans, transactions, store purchase flow then `/payments/*/verify`.
- `features/rewards` — daily check-in, tasks, invite/referral code sharing.
- `features/library` — my list, history.
- `features/profile` — profile edit, notifications, wallet/rewards shortcuts, legal links, logout.

Build/run: `cd mobile && flutter pub get && flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1`
(see `mobile/README.md`, and `MOBILE_RELEASE.md` for signing, Firebase, AdMob and store setup).
