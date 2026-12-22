# ViralStories AI — Mobile REST API (v1)

Base URL: `https://viralstoriesai.com/api/v1` (local: `http://127.0.0.1:8000/api/v1`)

This is the same contract the original **DrameReel 1.0.5** Flutter app speaks (reconstructed from the APK and verified
against the live demo API), so the mobile app is a drop-in client.

## Headers

Every request needs:

| Header | Value |
| --- | --- |
| `X-App-Key` | one of the keys in the `APP_API_KEYS` env (comma separated). Defaults: `ViralStories_android_…`, `ViralStories_ios_…` |
| `X-App-Platform` | `android` or `ios` (also accepted as `?platform=` on `app-config`) |
| `Authorization` | `Bearer <token>` for authenticated routes |

Missing/invalid key → `401 {"success":false,"message":"API Access Key is required."}`
Missing/invalid platform → `400 {"success":false,"message":"Invalid or missing platform. Must be \"android\" or \"ios\"."}`

Responses use `{"status": true, "message"?: "…", "data": …}`. A few endpoints return a bare `{"data": …}`
(marked below). Validation errors are Laravel's `{"message","errors"}` (422). Auth failures: `401 {"message":"Unauthenticated."}`.
`status:false` payloads carry a human message, e.g. `{"status":false,"message":"Insufficient coins."}` (422).

## 1. Bootstrap (public)

- `GET /app-config?platform=android|ios` → `{platform, general{privacy_policy_link, terms_of_service_link, rate_us_link, force_update, update_link, version_code, cast_enabled}, ads{enabled, status, app_ads_enabled, admob{status, app_id, banner_id, interstitial_id, rewarded_id}, applovin{…}, unity{…}, ironsource{…}, mediation{mode, weights}, placements, vast{status, enabled, url, skip_seconds, frequency}}, monetization{app_ads_enabled, app_ad_provider, app_ad_type, web_ad_provider, web_ad_type}}`
- `GET /settings` → `{app_name, primary_color, primary_color_to, is_gradient, support_email, support_phone, maintenance_mode, referral_enabled, auth{allow_email_verification_skip, google_login_enabled, google_client_id, apple_login_enabled, apple_client_id, phone_login_enabled, username_prefix}, monetization{coin_system_enabled, episode_unlock_cost, store_currency, episode_unlock_method, episode_unlock_allow_vip, daily_ad_unlock_limit, web_ad_*, app_ad_*}, meta_title, social{…}, app_links{google_play, app_store}, legal{privacy_policy, terms_of_service, cookie_policy, contact_us}, ads{…}}`
- `GET /languages` → `{default, languages[{name, code, flag(emoji), is_default}]}`
- `GET /translations?lang=en` → `{lang, translations{key: value|null}}` (775 EN keys, 9 languages)

## 2. Catalog

- `GET /home` → `{hero[], categories[{id, name, slug, image_url}], sections[{key, title, category_slug?, genre?, items[]}]}`.
  Sections: `new_releases`, `popular`, `<featured genre>`, `premium`, `genre:<slug>` (first 8 categories).
  Home/genre items are series cards **plus** `genres[]` and `free_episodes`.
- `GET /genres` → `{sections[{key: "genre:<slug>", title, category{id, name, slug, image_url}, items[]}]}`
- `GET /series?category_slug=&featured=1&premium=1&dubbed=1&sort=popular&page=` → paginator of series cards (15/page)
- `GET /series/{slug|id}` → series card
- `POST /series/{id|slug}/like` (auth) → `{is_liked, likes_count}`
- `GET /search?q=` → paginator of search cards (`…, synopsis, genre, search_count, …`)
- `GET /search/trending` → `{items[]}` (most-tracked series)
- `POST /search/track` (auth) → `{series_id}` or `{q}` → `{search_count}`
- `GET /recommendations?limit=10` → `{items[]}` (series cards + `watch{slug, episode_number}`)
- `GET /watch/{slug}?episode=&episodes_page=` → `{series{…, likes_count, is_liked, is_favorited}, episodes[{id, episode_number, is_free, is_unlocked, video_url, sources[{quality, source_type, source_url}]}], episodes_page, episodes_per_page(30), episodes_total, episodes_pages, active_episode, resume{episode_number, position_ms, completed}|null, unlock{method, cost, allow_vip, daily_ad_limit, ad_unlocks_today}}`
  Locked episodes return `video_url: ""` and `sources: []`. Works anonymously (token optional).

Series card: `id, slug, title, is_premium, content_rating, is_featured, is_dubbed, initial_views, poster_url, featured_image_url, logo_url`.

## 3. Playback actions (auth)

- `PUT /watch/progress` → `{series_id, episode_number, position_ms, duration_ms?}` → `{status:true}`
- `POST /episodes/{id}/unlock` → `{method: coins|ad, ticket?}`
  - `coins`: deducts `unlock.cost`; 422 `Insufficient coins.`
  - `ad`: capped by `rewards.daily_ad_limit` (422 `Daily ad limit reached.`); when `ad_ssv_required` is on, a rewarded
    `ads/ticket` is required (422 `Ad reward not verified.`)
  - success: `{status:true, message:"Episode unlocked successfully.", data:{episode_id, unlock_method}}`; already unlocked → `{status:true, message:"Already unlocked."}`
- `POST /episodes/{id}/report` → `{reason, details?}` → 201 `{status, message, data{…, status:'pending'}}`; duplicate pending → 422
- `POST /ads/ticket` → `{type: episode|task, id}` → `{ticket, user_id, required}` (used as AdMob SSV `custom_data`)
- `GET|POST /ads/admob/ssv` (no app key, called by Google) → verifies the ECDSA signature, redeems the ticket and grants the unlock/task

## 4. Library (auth)

- `GET /my-list` → paginator of series cards
- `GET /my-list/ids` → `{ids[]}`
- `POST /my-list/{id|slug}/toggle` → `{is_favorited}`
- `GET /continue-watching` → `[{series{id, slug, title, poster_url, featured_image_url, is_premium, episodes_total}, episode_number, position_ms, duration_ms, progress, completed, updated_at}]`
- `DELETE /continue-watching` (clear all) · `DELETE /continue-watching/{seriesId}`

## 5. Wallet & payments (auth)

- `GET /coin-packages` → `{"data":[{code, name, coins, price_amount, price_currency, bonus_active, bonus_coins, bonus_ends_at, bonus_seconds_remaining}]}`
- `GET /membership-packages` → `{"data":[{code, name, duration_days, description, price_amount, price_currency, promo_price_amount, promo_starts_at, promo_ends_at, promo_active, current_price_amount, original_price_amount, discount_percent, promo_seconds_remaining}]}`
- `GET /payments/providers` → `{"data":{"enabled":{stripe, paypal, flutterwave, razorpay, paystack, google_play, app_store}, "platform"}}`
- `POST /payments/checkout` → `{package_code, provider}` → `{payment_order_id, provider, status, item_type, package_code, package_name, coins, amount, currency}` +
  `product_id` (store providers) or `redirect_url` (web gateways). Email verification required (403).
- `GET /payments/orders/{id}` → `{"data":{payment_order_id, provider, status, coins, paid_at}}`
- `GET /wallet/payment-orders` → `{"data":{"items":[PaymentOrder…], "pagination":{current_page, per_page, last_page, total}}}`
- `GET /wallet/unlocked-episodes` → `{status:true, data:{items[{id, series_id, series_title, series_slug, poster_url, episode_number, coins_spent, unlock_method, created_at}], pagination}}`
- `POST /payments/google-play/verify` → `{package_code, product_id, purchase_token}` → credits coins/VIP (Play Developer API check)
- `POST /payments/app-store/verify` → `{package_code, product_id, receipt_data}` → credits coins/VIP (Apple verifyReceipt)

Store verification settings: `google_play_service_account_json`, `android_package_name`, `app_store_shared_secret`.
Unverifiable receipts → 422 and the order stays pending; if the verifier is not configured the purchase is accepted and logged.

## 6. Rewards (auth)

- `GET /rewards/config` → `{platform, enabled, checkin_schedule[7], tasks[{id, platform, title, type(ad|link), target_url, reward_coins, sort_order, is_active}], available_coins, checkin{claimed_today, streak, next_streak, day, broken}, server_date}`
- `POST /rewards/checkin` → `{day, coins, streak, coins_balance}` (403 `Email verification required.` for unverified users; 422 if already claimed)
- `POST /rewards/tasks/{id}/claim` → `{task_id, coins, coins_balance}`
- `GET /referral` → `{"data":{enabled, code, inviter_coins, invitee_coins, invited_count, earned_coins, redeemed, can_redeem, redeem_until, share_url}}`
- `POST /referral/redeem` → `{code}` → `{coins, coins_balance}`

## 7. Account

Public auth: `POST /auth/login {email|username|phone, password}`, `/auth/register {name, email, password, password_confirmation, phone?, referral_code?}`,
`/auth/google {id_token}`, `/auth/phone {firebase_id_token}`, `/auth/forgot-password {email}`, `/auth/reset-password {email, code, password}`,
`/auth/2fa/verify {challenge_token, code}`.
Login/register/social return `{status, message, data:{user, token}}` (2FA accounts return `data:{two_factor_required:true, challenge_token}` instead of a token).

Authenticated:

| Endpoint | Notes |
| --- | --- |
| `GET /auth/me` | full user object |
| `POST /auth/refresh` | new token, old one revoked |
| `POST /auth/logout` | revokes the current token |
| `DELETE /auth/account` | deletes the account |
| `POST /auth/password/update` | `current_password, new_password` |
| `POST /auth/email-otp/resend` · `POST /auth/email-otp/verify {code}` | email verification (6-digit code) |
| `POST /auth/2fa/setup` → `{secret, otpauth_url}` · `/auth/2fa/confirm {code}` · `/auth/2fa/disable {code}` | TOTP |
| `PUT /profile` | `name, email, phone?` → `{user}` |
| `POST /profile/avatar` (multipart `avatar`) · `DELETE /profile/avatar` | `{user}` |
| `GET /notification-settings` · `PUT /notification-settings {new_episode?, continue_watching?, vip_expiry?}` | `{new_episode, continue_watching, vip_expiry}` |
| `GET /devices` | `{items[{id, device_uid, platform, ip_address, login_method, brand, model, device_name, os_version, system_name, app_version, app_build, is_physical_device, last_seen_at, created_at}]}` |
| `DELETE /devices/{id}` · `POST\|DELETE /devices/logout-all` | sign devices out |
| `POST /device/register` | `device_uid, platform, brand?, model?, device_name?, os_version?, system_name?, app_version?, app_build?, is_physical_device?, login_method?` → `{id, ok}` |
| `POST /device/push-token` | `fcm_token, platform, device_uid?` → `{ok}` |
| `GET /inbox` | paginator of `{id, title, body, image_url, action_url, read_at, created_at}` |
| `GET /inbox/unread-count` → `{count}` · `POST /inbox/read-all` · `POST /inbox/{id}/read` · `DELETE /inbox/{id}` | |
| `GET\|POST /support/tickets` | list (paginator) · create `{subject, message}` → `{id}` |
| `GET /support/tickets/{id}` | `{id, subject, status, last_message_at, closed_at, created_at, messages[{id, sender(user|support), body, created_at}]}` |
| `POST /support/tickets/{id}/reply` | `{message}` → `{ok}` |

User object (`/auth/me`): `id, user_code, name, email, username, phone, coins_balance, membership_expires_at, last_checkin_date, checkin_streak, auth_provider, status, email_verified, joined_at, avatar_url, two_factor_enabled, available_rewards_coins`.
Login/register use a smaller variant (`id, user_code, name, email, username, phone, coins_balance, auth_provider, status, email_verified, joined_at, avatar_url`).

## 8. Webhooks (server-to-server)

`POST /webhooks/{paystack, stripe, paypal, flutterwave, razorpay, google_play}` and `/webhooks/store/{app-store, google-play}`.

---

## Flutter app (`mobile/`)

The app in [`mobile/`](./mobile/README.md) is the 1:1 client for this contract: splash/bootstrap, auth (email, Google,
phone, OTP, 2FA, forgot/reset), home (hero + categories + sections + continue watching), genres, search, reels,
watch screen (player, switcher, coin/ad/VIP unlock, like/favorite/share/report, progress), my list, profile, wallet
(coins + VIP + in-app purchases + payment webview + history), rewards, invite, inbox, support tickets, devices,
notification settings, language picker and legal pages — with the original app's 68 images, 4 fonts and the
`/translations` copy.
