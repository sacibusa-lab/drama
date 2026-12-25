<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
# drama

---

## ViralStories AI — web app (PWA)

The Laravel site is installable as a Progressive Web App:

- `GET /manifest.webmanifest` (served by `PublicController@manifest`) returns the manifest from the current
  settings — app name, `primary_color` as `theme_color`, `#0B0B10` background, icons and shortcuts.
- `public/sw.js` — service worker: caches build assets, icons, fonts and images; HTML navigations stay
  network-first and fall back to `public/offline.html` when offline; API, payments, video streams and
  admin routes are never cached.
- `public/pwa/*` — app icons (192/512 + maskable, Apple touch icon, favicon) rendered by
  `python3 tools/generate_pwa_icons.py`; colours live at the top of that script so they can match the
  Brand colors setting.
- `resources/views/layouts/public.blade.php` links the manifest, theme-color/Apple meta tags and registers
  the service worker with `updateViaCache: 'none'`; `public/.htaccess` sends `no-cache` for `/sw.js` and
  `/offline.html` so a stale edge/browser cache can never pin an old service worker. When deploying behind
  Cloudflare, purge the cached `/sw.js` (or everything) after a release.

Install from Chrome/Edge ("Install app" in the address bar / menu) or "Add to Home Screen" on iOS/Android.
PWA installability requires HTTPS in production (localhost works for testing).

### Install prompt & web push notifications

Admin → **Settings → Web App (PWA)** controls the on-site prompts and push delivery:

- **Install prompt** — toggle plus custom title, button label, message and iOS "Add to Home Screen" hint.
  Shown in a bottom banner once the browser fires `beforeinstallprompt` (iOS Safari shows the hint
  instead, since it has no install prompt API); dismissals are remembered in `localStorage`.
- **Web push** — toggle, prompt copy, VAPID contact (`mailto:` or `https://` subject) and the VAPID key
  pair. Saving generates the keys on first run (`minishlink/web-push`); **Regenerate VAPID keys** rotates
  them (existing subscribers must opt in again). The public key is exposed to the page as
  `window.__pwa.vapidPublicKey`. Web push needs `composer install --no-dev` on the server — when the
  library is missing the site still works, the tab shows a warning and sending is refused. Run
  `php artisan pwa:check` on the server to confirm the library, VAPID keys and subscriber count.
- Visitors who grant notification permission are subscribed through
  `POST /push/subscribe` (stored hashed in `web_push_subscriptions`, linked to the user when signed in);
  `POST /push/unsubscribe` removes a device.
- Admin → **Settings → Push Notifications → Web Push (installed site)** sends a title/message/URL to every
  stored subscription and records a `PushNotification` row; expired endpoints are pruned automatically.
  Delivery goes through the `push` handler in `public/sw.js`, and clicking a notification focuses (or
  opens) the app at the target URL.
- Both banners wait for the cookie-consent banner to be answered so they never overlap.




## Payments — Paystack currency

Paystack only charges in the currency enabled on the merchant account (usually the account's
country currency — NGN for Nigeria). Charging a package priced in any other currency fails with
`Currency not supported by merchant`.

- Admin → **Payment Gateways → Paystack → Currency** shows which currencies the store and its
  packages use, and **Check Paystack currency** asks Paystack (`GET /balance`) which currencies the
  account can charge in. When they differ, **Switch to NGN** (or whichever currency Paystack reports)
  moves the store currency plus every coin/VIP package in one click — amounts are left unchanged.
- `PaystackService::initialize()` reports a readable message when Paystack rejects the currency, and
  checkout stops before calling Paystack when the merchant currency is already known to differ.
- The Paystack callback and webhook refuse to mark an order paid when Paystack reports a different
  currency than the order.
- Migration `2026_12_25_130000_convert_legacy_usd_data_to_ngn` converts leftover USD settings and
  packages from earlier clones to NGN.
## Security notes

- **Rate limits** — web `/login`, `/login/2fa`, `/register`, `/forgot-password` and `/reset-password` are
  throttled (5–6 attempts/min per email+IP); the mobile API is limited to 120 req/min per user/IP with a
  tighter 20/min limit on the public auth endpoints. Limiter definitions live in
  `AppServiceProvider::configureRateLimiting()`.
- **Google sign-in (web)** — `GET /auth/google` starts the OAuth 2.0 authorization-code flow and
  `/auth/google/callback` exchanges the code for an id_token, verifies it with
  `OpenIdTokenVerifier` (audience = `google_client_id`) and signs the visitor in (new visitors get a
  user with `provider=google`, verified email and the welcome bonus coins). Configure it in
  Admin → Settings → Authentication: Google Client ID + Client Secret from Google Cloud Console →
  Credentials → OAuth client ID (Web application) with authorised redirect URI
  `https://<your-domain>/auth/google/callback`. `APP_URL` must be the https origin so the redirect
  URI matches. When it is not configured the login button explains what to add instead of failing.
- **Two-factor authentication** — TOTP is enforced on both the app API (`/auth/2fa/verify`) and the web
  login (`/login/2fa`); the shared implementation is `App\Support\Totp`.
- **Social sign-in** — Google ID tokens and Firebase phone tokens are verified against the provider JWKS
  (RS256 signature, `exp`, `iss`, `aud`) by `App\Services\OpenIdTokenVerifier` before any account is
  created or logged in. Set `google_client_id` / `firebase_project_id` so the audience check is enforced.
- **Admin permissions** — `AdminMiddleware` maps every admin section to a permission
  (`view_users`, `manage_settings`, `manage_payments`, `manage_series`, `manage_media`,
  `view_support_tickets`, …). `super_admin` and `admin` have full access; `moderator`, `editor`,
  `support` and custom roles only get what their role grants.
- **Payment webhooks** — Paystack (HMAC), Stripe (`Stripe-Signature`), Razorpay (`X-Razorpay-Signature`),
  Flutterwave (`verif-hash`) and PayPal (verify-webhook-signature API) are signature checked, and
  `/api/webhooks/store/*` requires `?token=` matching `store_webhook_token`. Store receipt verification
  fails closed when Google/Apple credentials are missing.
- **Episode media** — `public/storage/media/.htaccess` denies direct downloads of video/audio files; they
  are only served by the signed `/video-stream` URL. On nginx add the equivalent:

  ```nginx
  location ~* ^/storage/media/.*\.(mp4|m4v|mov|mkv|webm|avi|ts|m3u8|mp3|m4a)$ { deny all; }
  ```

  Purge the CDN cache for `/storage/media/` after enabling this.
- **Tokens & cookies** — Sanctum tokens expire after 30 days (`SANCTUM_TOKEN_EXPIRATION`, minutes) and
  expired tokens are pruned nightly (`sanctum:prune-expired`); the session cookie defaults to `secure`
  whenever `APP_URL` is https. Passwords must be at least 8 characters.
- **Security headers** — `App\Http\Middleware\SecurityHeaders` adds `X-Content-Type-Options`,
  `X-Frame-Options`, `Referrer-Policy` and `Permissions-Policy` to web and API responses.
- **Ad rewards** — `ad_ssv_required` now defaults to `1`: an episode/task ad reward is only granted after
  AdMob's SSV callback confirms the view. Add `https://<your-domain>/api/v1/ads/admob/ssv` as the SSV URL
  in the AdMob console (Admin → Monetization Settings can relax this if SSV is not configured yet).
- **Deployment** — keep `APP_DEBUG=false`, `APP_ENV=production` and `SESSION_SECURE_COOKIE=true` in the
  server `.env`.
## Monetization (ads, VIP, sponsorships)

- **VIP is ad-free** — with `vip_ad_free` on (default), active VIP members skip every ad slot, AdSense,
  custom/network scripts, the popunder and the VAST player ads (`ads_visible_for_user()` in
  `app/Support/helpers.php`). Non-VIP viewers see a one-line "Go VIP — remove ads" house banner
  (`layouts/partials/vip-upsell.blade.php`, text/button configurable, `ad_free_upsell_enabled`).
- **Ad networks + popunder** — Admin → Settings → Ads Management has head-script fields for Adsterra,
  Monetag and Ezoic (`adnet_*_status` / `adnet_*_code`) plus a popunder script that is injected at most
  once per browser session (`sessionStorage` flag `vs_popunder_seen`).
- **VAST player** — the watch page plays any VAST 2/3/4 tag: wrapper chains (`VASTAdTagURI`) are followed
  up to 3 hops, `[TIMESTAMP]`/`[CACHEBUSTING]`/`[IP]`/`[UA]`/`[DOMAIN]`/`[PAGEURL]`/`[REFERRER]`/`[COUNTRY]`
  macros are filled in, `skipoffset` is respected, and impression / quartile / complete / skip / click
  tracking pixels are fired. Tags that don't send CORS headers are fetched through `GET /ads/vast-proxy`
  (same-origin; only the configured VAST host and its subdomains are proxied). Admin → Ads Management →
  VAST has a **Test VAST tag** button that reports HTTP status, wrapper detection and MediaFile count.
- **Rewarded web ad unlock** — locked episodes can be unlocked by watching a VAST ad:
  `POST /watch/{episode}/ad-ticket` issues a one-time `ad_tickets` row and the existing
  `POST /unlock-episode/{episode}` with `method=ad&ticket=…` only accepts it after
  `web_ad_min_seconds` (default 15) have passed and never twice. Requires the VAST card
  (`web_vast_status` + `web_vast_url`) and `web_ad_unlock_enabled`; the daily cap is
  `daily_ad_unlock_limit`.
- **Direct sponsorships** — `/advertise` shows the rate card from `sponsor_packages()` with a booking form
  that creates an `AdBooking` + a `sponsorship` transaction and sends the advertiser to Paystack
  (`mark_transaction_paid` marks the booking paid and sets the run dates without granting coins/VIP).
  Admin → Payments → **Sponsorships** lists bookings, lets you mark them pending/paid/canceled and edit
  the rate card (`sponsor_packages`, `sponsor_page_intro`).
