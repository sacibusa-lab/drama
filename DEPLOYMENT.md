# Deploying ViralStories AI (viralstoriesai.com)

Target: Ubuntu/Debian VPS managed with **HestiaCP** (Nginx + PHP-FPM + MySQL), domain **viralstoriesai.com**.

## 1. Server prerequisites

- VPS with HestiaCP installed (Ubuntu 22.04/24.04 or Debian 12), at least 2 GB RAM.
- PHP **8.2–8.4** (8.3 recommended) with extensions: `bcmath curl dom fileinfo gd intl mbstring mysql openssl pdo_mysql xml zip exif`.
- MySQL 8 (or MariaDB 10.6+).

## 2. DNS

Point these records at the VPS IP before adding the domain in HestiaCP:

| Type | Name | Value |
| --- | --- | --- |
| A | `viralstoriesai.com` | `<VPS IP>` |
| A | `www.viralstoriesai.com` | `<VPS IP>` |

## 3. HestiaCP: web domain

1. **Web → Add Web Domain**: `viralstoriesai.com`, tick *Enable SSL* (Let's Encrypt) and *Advanced options → Custom document root* → `public`.
   - The docroot must be the Laravel `public/` folder; if you cannot set it on creation, edit the domain afterwards and set *Custom document root* to `public`.
   - Result: code lives in `/home/<USER>/web/viralstoriesai.com/public_html`, site is served from `.../public_html/public`.
2. **Edit → PHP version**: pick PHP 8.3.
3. **PHP-FPM / php.ini** (HestiaCP → Server → PHP or Web → domain → Edit → *Additional PHP configuration*), raise upload limits used by the media manager:

   ```ini
   upload_max_filesize = 512M
   post_max_size = 512M
   memory_limit = 512M
   max_execution_time = 300
   max_input_vars = 5000
   upload_tmp_dir = /home/<USER>/web/viralstoriesai.com/public_html/storage/app/upload-tmp
   ```

   Create the temp folder: `mkdir -p /home/<USER>/web/viralstoriesai.com/public_html/storage/app/upload-tmp`.

4. **Nginx body size**: add `client_max_body_size 512m;` to the domain's nginx config (HestiaCP → Web → domain → Edit → *Nginx* / proxy template), otherwise uploads > 1 MB return 413.
   `public/.user.ini` ships with the 512 MB limits for Apache/FPM setups where `.user.ini` is honoured.

## 4. Code

```bash
cd /home/<USER>/web/viralstoriesai.com/public_html
git clone https://github.com/sacibusa-lab/drama.git .
# or, on later deploys:
# git pull
```

Then:

```bash
composer install --no-dev --optimize-autoloader --no-interaction
cp .env.example .env
php artisan key:generate --force
```

Edit `.env` (production values):

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://viralstoriesai.com
DB_DATABASE=<db name>
DB_USERNAME=<db user>
DB_PASSWORD=<db password>
SESSION_SECURE_COOKIE=true
MAIL_USERNAME=...   # optional, SMTP is also editable in Admin → Settings → SMTP
MAIL_PASSWORD=...
```

## 5. Database

Create the database and user in HestiaCP (**DB → Add Database**) and make sure the user has all privileges, then:

```bash
php artisan migrate --force
# optional: demo content (series, users, settings) – skip for a clean launch
# php artisan db:seed --force
```

> **Security:** the seeder creates `admin@smartappspro.online` (password `Admin@123456`) and demo users. If you seed demo data, immediately log in and change that password in **Profile → Security**, and ban/delete the demo users you do not need.

## 6. File permissions & storage

```bash
chown -R <USER>:<USER> /home/<USER>/web/viralstoriesai.com/public_html
chmod -R 775 storage bootstrap/cache
php artisan storage:link
```

- User uploads (series posters, episode videos, media manager files) are stored under `public/storage/...` via `media_storage_path()`. If you are migrating the existing demo content, copy `public/storage/{media,series,settings}` from the dev machine as well.
- `public/build` (CSS/JS + `manifest.json`) is committed: the layouts use `@vite(...)`, so either ship the committed build or run `npm ci && npm run build` to regenerate it — the manifest keeps everything in sync.

## 7. Cron & queue

Add this cron job in HestiaCP (**Cron**), every minute:

```cron
* * * * * cd /home/<USER>/web/viralstoriesai.com/public_html && php artisan schedule:run >> /dev/null 2>&1
```

`QUEUE_CONNECTION=database` is configured; if you add jobs later, either run a daemon (supervisor: `php artisan queue:work --sleep=3 --tries=3`) or a second cron:

```cron
* * * * * cd /home/<USER>/web/viralstoriesai.com/public_html && php artisan queue:work --stop-when-empty >> /dev/null 2>&1
```

## 8. Cache & optimise

```bash
php artisan optimize        # config + route + view caches
php artisan filament:optimize 2>/dev/null || true
```

After editing `.env` or `config/*`, run `php artisan optimize:clear && php artisan optimize`.

## 9. HTTPS & final setup

1. HestiaCP → Web → domain → **SSL**: enable Let's Encrypt (auto-renew), force HTTPS.
2. Log into `https://viralstoriesai.com/login` with the admin account and set, in the admin panel:
   - **Settings → General**: application name, logo/favicon/player logo, support contacts, timezone, welcome coins.
   - **Settings → SMTP**: real mailbox, then *Send Test Email*.
   - **Settings → Firebase** + **Authentication**: FCM service account / Google / Apple / Phone login keys.
   - **Settings → Ads** and **Payments → Gateways**: real AdMob/AdSense ids, Paystack/Stripe keys and webhook URLs.
   - **Settings → Mobile App**: Android/iOS version code, force-update, store links, privacy/terms URLs (used by the mobile app's config endpoint).
   - **Settings → Push Notifications**, **Backup**, **Storage**: as needed.
3. Verify `https://viralstoriesai.com/` (public site), `/login` (admin), an episode upload larger than 2 MB, and `/api/v1/app/config`.
4. Enable backups (HestiaCP → Backups, or `mysqldump` cron) for the database and `public/storage`.

## 10. Updating the site

```bash
cd /home/<USER>/web/viralstoriesai.com/public_html
git pull
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan optimize
```

## Mobile app backend

The Flutter app talks to `https://viralstoriesai.com/api/v1/...` (JSON, token auth). See `MOBILE_API.md` for the endpoint list and `mobile/` for the Flutter project.
