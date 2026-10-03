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
   php artisan app:create-admin     # creates your first admin account
   ```
4. Open `https://your-domain.com/up` (should say *Application up*), then log in at `/login`.
   Admins are taken to `/admin`, customers to `/dashboard`.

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
| Emails not arriving | Check the `MAIL_*` values against cPanel → *Email Accounts → Connect Devices*. |
| Mixed-content / insecure warnings | `APP_URL` must start with `https://`. |
