# Deploying to Babal.Host (cPanel)

The server only runs PHP. Everything else (Composer packages, compiled CSS/JS) is built on your
computer and uploaded as a single zip, so the server has nothing to install and nothing to break.

Folder layout on the server:

```
/home/CPANEL_USER/
├── global-certification/      ← the app (outside public_html, so code/.env are never public)
│   └── public/                ← the domain's document root points here
└── public_html/               ← unused (or a symlink to global-certification/public)
```

---

## 1. One-time server setup

1. **PHP version**: cPanel → *Select PHP Version* → choose **8.3** → *Extensions*: enable
   `intl`, `zip`, `pdo_mysql`, `mbstring`, `gd`, `bcmath`, `fileinfo`, `openssl`, `curl`, `xml`.
   (Babal's site lists PHP up to 8.1; ask support to enable 8.3 if it is missing.)
2. **SSH / Terminal**: make sure *Terminal* appears in cPanel (or ask support to enable SSH).
   Run `php -v` there and confirm it says 8.3.
3. **Database**: cPanel → *MySQL Database Wizard* → create a database and a user, grant
   **ALL PRIVILEGES**. Note the full names (cPanel adds a prefix, e.g. `cpuser_gcert`).
4. **Email**: cPanel → *Email Accounts* → create `no-reply@your-domain.com` (used for
   verification and password-reset emails).
5. **SSL**: cPanel → *SSL/TLS Status* → run AutoSSL so the site works on `https://`, then
   cPanel → *Domains* → turn on **Force HTTPS Redirect**.
6. **Document root**: cPanel → *Domains* → edit your domain → set document root to
   `global-certification/public`.
   If cPanel won't let you change it for the primary domain, use a symlink instead (in Terminal):
   ```bash
   cd ~ && mv public_html public_html_old && ln -s ~/global-certification/public public_html
   ```
7. **Cron** (for scheduled tasks): cPanel → *Cron Jobs* → *Once Per Minute*:
   ```
   cd ~/global-certification && php artisan schedule:run >> /dev/null 2>&1
   ```
   Among other things, this deletes website-visit records older than 400 days each night
   (`config/site.php` → `visits_retention_days`).

## 2. First deployment

On your computer:

```bash
git add -A && git commit -m "Release"   # packaging refuses uncommitted changes
composer deploy:package                  # runs every check, then builds build/global-certification-*.zip
php artisan key:generate --show          # copy this APP_KEY and keep it in a password manager
```

On the server:

1. cPanel *File Manager* → upload the zip to your home folder → *Extract* into `global-certification`.
2. In `global-certification/`, copy `.env.production.example` to `.env` and fill in every value
   (APP_KEY from above, APP_URL, database, email). **Never change APP_KEY later**: it would
   log everyone out and break two-factor logins.
3. In Terminal:
   ```bash
   cd ~/global-certification
   bash scripts/post-deploy.sh      # checks PHP/.env, migrates, caches, goes live
   php artisan app:create-admin --username=admin   # asks for email, name and password
   php artisan db:seed --class=SiteContentSeeder --force   # starter ISO standards, products, clients…
   ```
   Type the password at the hidden prompt: it is never shown, never put in a file and is
   stored only as a bcrypt hash. Never pass a password on the command line or put it in a seeder.
   After the first sign-in, turn on two-factor authentication: avatar menu (top right) →
   *Account settings* → *Security*.
   The content seeder is safe to re-run: it updates the starter rows by name/slug and never
   duplicates them or touches form submissions. Skip it if you prefer to enter everything yourself.
   It also schedules sample festival greetings (Dashain, Tihar, Christmas and New Year, Holi,
   Nepali New Year, Teej). Staff should check their dates: see `docs/festival-greetings.md`.
4. Open `https://your-domain.com/up` (should say *Application up*), then sign in at `/admin/login`
   with your username or email (opening `/admin` while signed out goes there too). Only staff have accounts: customers request
   quotations without signing up, and there is no public registration. Add more staff accounts
   from the admin panel's Users page or with `php artisan app:create-admin`.
5. Submit the contact form once and check that the email arrives at `SITE_NOTIFICATION_EMAIL`.
   Every submission is also stored in the database, so nothing is lost if email fails.
6. **Phone notifications** (admins get a notification on their iPhone/Android for every new request):
   ```bash
   cd ~/global-certification
   php artisan push:keys --write    # once; never again, or every phone has to be set up again
   ```
   Set `VAPID_SUBJECT` in `.env` to a real address, e.g. `"mailto:info@your-domain.com"`
   (Apple rejects `example.com`), then run `php artisan optimize`. They need the `openssl` and `curl`
   PHP extensions (step 1). On each phone: open `https://your-domain.com/admin` in Safari →
   Share → *Add to Home Screen* → open **GC Admin** from the Home Screen → menu → *Phone notifications*
   → *Turn on notifications* → *Allow* → *Send a test notification*. Needs iOS 16.4 or newer.
   Notifications set up on a test address (e.g. a temporary tunnel) don't carry over: set the phone up
   again on the real domain.

## 3. Updating the live site

On your computer: commit, then `composer deploy:package`. Upload the new zip to your home folder.
Then in Terminal (replace the zip name):

```bash
cd ~
unzip -q global-certification-YYYYMMDD-HHMMSS.zip -d gc-release
cp global-certification/.env gc-release/.env
rsync -a global-certification/storage/app/ gc-release/storage/app/      # keep uploaded files
rm -rf gc-previous && mv global-certification gc-previous && mv gc-release global-certification
cd global-certification && bash scripts/post-deploy.sh
```

Swapping whole folders (instead of extracting over the old one) guarantees no stale files remain.

**Rollback** (if the new version misbehaves and it added no migrations):
```bash
cd ~ && mv global-certification gc-broken && mv gc-previous global-certification
cd global-certification && php artisan optimize && php artisan up
```

## 4. Troubleshooting

| Symptom | Fix |
|---|---|
| "500 Server Error" | Read `~/global-certification/storage/logs/laravel-*.log`. |
| Site shows a file listing or 404 | Document root is not pointing to `global-certification/public`. |
| "could not find driver" | Enable `pdo_mysql` in *Select PHP Version → Extensions*. |
| "Vite manifest not found" | The zip wasn't built with `composer deploy:package`; rebuild and re-upload. |
| Stuck on "Be right back" page | A deploy step failed; fix the error shown, re-run `bash scripts/post-deploy.sh`. |
| Changed `.env` but nothing happened | Run `php artisan optimize` (config is cached). |
| Emails not arriving | Check the `MAIL_*` values against cPanel → *Email Accounts → Connect Devices*, and `SITE_NOTIFICATION_EMAIL`. Failures are logged in `storage/logs`. |
| Visitor sees "Too Many Requests" on a form | Rate limit: 5 submissions per minute / 30 per day per IP address. Wait a minute. |
| Edited site text doesn't change | Run `php artisan cache:clear` (site settings are cached). |
| Mixed-content / insecure warnings | `APP_URL` must start with `https://`. |
| No phone notifications | Admin → *Phone notifications* must show "This device gets a notification…"; tap *Send a test notification*. If the page says "Not set up on the server yet", run step 6 of the first deployment. On iPhone it only works in the **GC Admin** Home Screen app, with Settings → Notifications → GC Admin allowed. Delivery problems are logged in `storage/logs`. |
