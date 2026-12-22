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
  "auth": { "google", "apple", "phone", "email_verification_skip", "username_prefix" },
  "rewards": { "welcome_bonus_coins", "episode_unlock_cost", "daily_ad_unlock_limit", "invite_inviter_coins", "invite_invitee_coins" },
  "ads": { "admob_*", "applovin_*", "unity_*", "ironsource_*", "vast_*", "mediation_mode", "mediation_weights" }
} }
```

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
- `POST /episodes/{episode}/unlock` — body `method: coins|ad` → deducts `episode_price` (or `episode_unlock_cost`) coins, or uses a rewarded-ad unlock (limited by `daily_ad_unlock_limit` per day, typically granted by the AdMob SSV callback `GET|POST /ads/admob/ssv`). Returns the unlocked episode (`video_url` filled) + new `coins`.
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

## Flutter app (next step)

The app lives in `mobile/` (Flutter 3, Android + iOS from one codebase) and consumes the endpoints above:

1. `core/` — Dio client with `Authorization: Bearer` interceptor, `AppConfig` bootstrap from `/app/config`, theme from `app.primary_color`.
2. `features/auth` — login/register/social/forgot password.
3. `features/home` — featured/trending/latest rows + continue watching.
4. `features/catalog` — categories, search, series detail with episode grid (locked/unlocked).
5. `features/player` — video player (signed `/video-stream` URLs), progress reporting every ~10 s, rewarded-ad unlock.
6. `features/wallet` — coins, VIP packages, transactions.
7. `features/rewards` — daily check-in, tasks, invite/referral.
8. `features/library` — my list, history.
9. `features/profile` — profile edit, notifications, devices/FCM, settings, legal pages.
