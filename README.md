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
