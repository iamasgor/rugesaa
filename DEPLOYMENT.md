# Deploying RUGESAA to production

This guide takes a fresh Linux server (Ubuntu or Debian) to a running RUGESAA site, then covers every later update. It assumes you can use SSH and `sudo`, and that a domain name already points at the server.

The site is a standard Laravel 13 app with a Filament admin panel at `/admin`. Besides the web server, production needs three things:

- a **queue worker**, because emails and SMS are sent in the background;
- a **cron entry for the scheduler**, which expires memberships and checks pending payments;
- **writable `storage/` and `bootstrap/cache/`** folders.

## 1. Server requirements

| Need | Version / notes |
|---|---|
| PHP | 8.5 (CI tests on 8.5), with PHP-FPM |
| PHP extensions | `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `iconv`, `intl`, `mbstring`, `openssl`, `pdo_sqlite` (or `pdo_mysql`), `tokenizer`, `xml`, `xmlreader`, `zip` |
| Composer | 2.x |
| Node.js | 22, with npm (only to build the CSS and JS during deploy) |
| Web server | Nginx (sample below) or Apache, serving the `public/` folder |
| Process manager | Supervisor (or systemd), to keep the queue worker running |
| Other | `git`, `cron`, an SMTP account for email, HTTPS (for example Let's Encrypt) |

To check the PHP extensions on the server, run `composer check-platform-reqs --no-dev` inside the project after cloning it.

## 2. First-time setup

Run these as the deploy user, the account that owns the code. That account is usually not `root`.

```bash
# 1. Get the code
git clone https://github.com/iamasgor/rugesaa.git /var/www/rugesaa
cd /var/www/rugesaa

# 2. Create the environment file and an app key
cp .env.example .env
composer install --no-dev --optimize-autoloader
php artisan key:generate

# 3. Edit .env for production (see section 3)
nano .env

# 4. Build, migrate, cache and fix permissions in one go
chmod +x deploy.sh
./deploy.sh            # add WEB_USER=nginx if PHP-FPM doesn't run as www-data

# 5. Add the membership plans (Life, General, Youth, General renewal)
php artisan db:seed --class=MembershipPlanSeeder --force

# 6. Create the first admin. It prints a generated password once, so copy it.
php artisan app:create-admin admin@your-domain.org --name="Your Name"
```

> **Do not run plain `php artisan db:seed` in production.** The default seeder also creates a demo admin, `admin@example.com`, whose password is `password`. Run only the `MembershipPlanSeeder` as shown above. Running it again is safe: plans that already exist are left unchanged.

Then set up the web server (section 4), the queue worker (section 5) and the scheduler (section 6). Open `https://your-domain.org` and sign in at `https://your-domain.org/admin`.

## 3. Environment file (`.env`)

Start from `.env.example` and change these values. Never commit `.env`.

### Application

| Key | Production value |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false`. Never leave it `true` in production: it shows secrets on error pages. |
| `APP_KEY` | Set by `php artisan key:generate`. Keep it; changing it logs everyone out and breaks encrypted data. |
| `APP_URL` | `https://your-domain.org`. Payment callbacks and email links use it. |
| `APP_TIMEZONE` | `Asia/Dhaka` |
| `LOG_LEVEL` | `error` or `warning` |

### Database

SQLite is the default and is enough for an association-sized site. The database is the single file `database/database.sqlite`, which the deploy script creates if it is missing.

```dotenv
DB_CONNECTION=sqlite
```

To use MySQL or MariaDB instead, create an empty database and a user, then set:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=rugesaa
DB_USERNAME=rugesaa
DB_PASSWORD=change-me
```

Sessions, cache and the queue are all stored in the database (`SESSION_DRIVER`, `CACHE_STORE` and `QUEUE_CONNECTION` are `database`), so no Redis is needed.

### Email

The default `MAIL_MAILER=log` writes emails to the log instead of sending them. Switch it to SMTP:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp.your-provider.com
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS="noreply@your-domain.org"
MAIL_FROM_NAME="RUGESAA"
```

### Payments: PayStation

```dotenv
PAYSTATION_SANDBOX=false          # true only for testing with sandbox credentials
PAYSTATION_MERCHANT_ID=...
PAYSTATION_PASSWORD=...
PAYSTATION_PAY_WITH_CHARGE=false  # true = the member pays the gateway charge
```

PayStation sends the result of each payment to `https://your-domain.org/payments/paystation/callback`, so the site must be reachable over HTTPS from the internet. If a callback is missed, the scheduler checks every pending payment every 15 minutes.

### SMS: ApiNet

```dotenv
SMS_ENABLED=true
SMS_USER_ID=...
SMS_USER_PASSWORD=...
SMS_SENDER=RUGESAA
```

While `SMS_ENABLED=false`, or while the credentials are empty, messages are only written to the log, never sent. Members receive their member ID and password by SMS, so turn SMS on before going live.

### Association details

```dotenv
RUGESAA_EMAIL=info@your-domain.org   # contact form messages are sent here
RUGESAA_PHONE=...
RUGESAA_OFFICE_HOURS=...
RUGESAA_FACEBOOK_URL=...
RUGESAA_LINKEDIN_URL=...
RUGESAA_YOUTUBE_URL=...
```

Admins can override most of these later from **Admin → Website → Contact settings**.

After any change to `.env`, run `php artisan optimize` and `php artisan queue:restart`. Running `./deploy.sh` also does both.

## 4. Web server (Nginx)

Point the site's root at the project's `public/` folder. Never point it at the project root. This sample is for PHP-FPM 8.5:

```nginx
server {
    listen 80;
    server_name your-domain.org www.your-domain.org;
    root /var/www/rugesaa/public;

    index index.php;
    charset utf-8;
    client_max_body_size 20M;   # uploads go up to 10 MB

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/run/php/php8.5-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Then enable HTTPS, for example with `sudo certbot --nginx -d your-domain.org -d www.your-domain.org`.

PHP must also accept uploads of up to 10 MB. Set `upload_max_filesize = 12M` and `post_max_size = 20M` in the PHP-FPM `php.ini`.

## 5. Queue worker

Emails and SMS are sent from the queue. **If no worker is running, members get no emails or SMS.** Create `/etc/supervisor/conf.d/rugesaa-worker.conf`:

```ini
[program:rugesaa-worker]
command=php /var/www/rugesaa/artisan queue:work --sleep=3 --tries=3 --max-time=3600
user=www-data
autostart=true
autorestart=true
stopwaitsecs=3600
redirect_stderr=true
stdout_logfile=/var/www/rugesaa/storage/logs/worker.log
```

Then load it:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start rugesaa-worker
```

`deploy.sh` runs `queue:restart` on every deploy, so the worker picks up new code by itself.

## 6. Scheduler (cron)

Add one cron entry for the web server user (`sudo crontab -u www-data -e`):

```cron
* * * * * cd /var/www/rugesaa && php artisan schedule:run >> /dev/null 2>&1
```

It runs:

- `memberships:expire` every day at 06:00, to send renewal reminders 30 days ahead and expire lapsed memberships;
- `payments:reconcile` every 15 minutes, to confirm PayStation payments whose callback was missed.

To check that it is set up, run `php artisan schedule:list`.

## 7. Deploying updates

Every update goes through `deploy.sh` in the project root. It runs these steps in order:

1. puts the site in maintenance mode;
2. resets the code to `origin/main`;
3. installs Composer packages without dev dependencies;
4. builds the assets with `npm ci` and `npm run build`;
5. runs the migrations;
6. links storage;
7. rebuilds the Laravel and Filament caches;
8. fixes the permissions on `storage/` and `bootstrap/cache/`;
9. restarts the queue workers;
10. brings the site back up.

If a step fails, the script brings the site back up on the code it was running before.

**Manually**, on the server:

```bash
cd /var/www/rugesaa
./deploy.sh                      # deploys main
BRANCH=staging ./deploy.sh       # another branch
WEB_USER=nginx ./deploy.sh       # if PHP-FPM runs as a user other than www-data
```

**Automatically from GitHub.** `.github/workflows/deploy.yml` runs `deploy.sh` over SSH after the `tests` workflow passes on a push to `main`. You can also start it by hand from the Actions tab. Add these repository secrets under Settings → Secrets and variables → Actions:

| Secret | Value |
|---|---|
| `DEPLOY_HOST` | Server hostname or IP |
| `DEPLOY_PORT` | SSH port (optional, default `22`) |
| `DEPLOY_USER` | The deploy user on the server |
| `DEPLOY_PATH` | `/var/www/rugesaa` |
| `DEPLOY_SSH_KEY` | A private key whose public key is in the deploy user's `~/.ssh/authorized_keys` |

The deploy user must be able to `git fetch` from GitHub. For a private repository, add a read-only deploy key to the repository.

## 8. Backups

Back up two things: the database, and uploaded files in `storage/app/public` (member photos, gallery, documents). **Take a backup before every deploy that includes migrations.** Some migrations remove columns, and the data in them cannot be recovered afterwards.

```bash
# SQLite: a consistent copy, even while the site is running
sqlite3 database/database.sqlite ".backup '/backups/rugesaa-$(date +%F).sqlite'"

# MySQL
mysqldump -u rugesaa -p rugesaa > /backups/rugesaa-$(date +%F).sql

# Uploaded files
tar -czf /backups/rugesaa-uploads-$(date +%F).tar.gz storage/app/public
```

Keep copies off the server too. Admins can also export members and transactions as CSV or Excel from the admin panel.

## 9. Troubleshooting

| Symptom | Fix |
|---|---|
| Admin pages or the alumni directory return **500** right after a deploy | The web server user can't write to `storage/`. Run `./deploy.sh` again with the right `WEB_USER`. |
| "Unable to locate file in Vite manifest" | The assets weren't built. Run `npm ci && npm run build`. |
| Images and photos don't load | The storage link is missing. Run `php artisan storage:link`. |
| No emails or SMS arrive | Check that the worker is running (`sudo supervisorctl status`), then read `storage/logs/laravel.log`. Make sure `MAIL_MAILER` isn't `log` and `SMS_ENABLED=true`. |
| Payments stay "pending" | Check the PayStation credentials and `PAYSTATION_SANDBOX=false`, that `APP_URL` is the real HTTPS address, and that the scheduler cron is installed. |
| A `.env` change has no effect | The config is cached. Run `php artisan optimize`, then `php artisan queue:restart`. |
| Forgot the admin password | Run `php artisan app:create-admin admin@your-domain.org` and confirm the reset. |

Logs are in `storage/logs/laravel.log`. Never set `APP_DEBUG=true` on the live site to debug; read the log instead.
