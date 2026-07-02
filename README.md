# ⚡ Sokan Dash

A dashboard for a co-working space. Members register, post announcements, ask
for help, and earn **XP** for helping others — ranked on a live leaderboard.
Admins broadcast **special activities** (Tea time, Lunch time, Game time) that
pop up for everyone to **accept or decline**.

Built as plain **PHP 8 + SQLite** — no framework, no Composer, no build step.
It runs on any PHP host.

## Features

- **Accounts & dashboards** — register / log in; the **first user to register
  becomes the admin**. Each member sees their XP, level, rank, and requests.
- **Announcements** — anyone can post; newest first.
- **Help requests + XP** — post a request → someone clicks *"I'll help"* → the
  **requester** confirms it and picks the difficulty:
  - Simple = **10 XP**
  - Medium = **20 XP**
  - Solved a problem = **50 XP**
  - Teaching = **100 XP × hours**
- **Leaderboard** — everyone ranked by total XP, with levels and medals.
- **Special activities** — **anyone** can broadcast Tea/Lunch/Game time; a popup
  appears for every logged-in member (updates within ~5s via polling) to
  Accept/Decline, with live accept/decline tallies.
- **Admin panel** (`/admin`, admins only) — edit the XP reward amounts; adjust a
  member's XP; promote/demote, rename, reset-password, or delete members; and
  edit/delete announcements and help requests. Guardrails prevent deleting
  yourself or removing the last admin. Reward-amount changes are stored in a
  `settings` table that is created automatically on upgrade — **no existing user
  has to re-register and no data is lost.**

## Requirements

- PHP **8.1+** with the **PDO SQLite** extension (`pdo_sqlite`, on by default in
  most PHP builds).
- Write access to the `data/` directory (the database lives there).

## Project layout

```
public/     <- web root: point your DocumentRoot here
  index.php   front controller (router)
  assets/     css + js
src/        app code (db, auth, xp, helpers, controllers) — NOT web-served
views/      server-rendered templates
data/       app.sqlite is auto-created here on first request (keep writable)
```

## Run it locally

You need PHP on your machine, **or** use Docker:

```bash
# With PHP installed:
php -S localhost:8000 -t public

# With Docker (no local PHP needed):
docker run --rm -p 8000:8000 -v "$PWD":/app -w /app \
  php:8.2-cli php -S 0.0.0.0:8000 -t public
```

Open http://localhost:8000 and register — the first account is the admin.

## Deploy on a PHP server

### Shared hosting (cPanel / Apache)

1. Upload the whole project (or `git clone` it) onto the host.
2. Point the domain/subdomain **DocumentRoot at the `public/` folder**.
   - If you can't change DocumentRoot and must serve from a subfolder, drop the
     project under e.g. `public_html/sokan/` and browse to
     `https://yoursite/sokan/public/`. The app auto-detects its base path.
3. Make sure `data/` is writable by the web server:
   ```bash
   chmod -R 775 data
   ```
4. `mod_rewrite` must be enabled (standard on shared hosts). The included
   `public/.htaccess` handles routing.
5. Visit the site and register. The database and tables auto-create.

### nginx + PHP-FPM

```nginx
server {
    listen 80;
    server_name your.domain;
    root /var/www/sokan-dash/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }

    # Keep the database private (it's outside the web root anyway).
    location ~ /\. { deny all; }
}
```

## Security notes

- Passwords hashed with `password_hash()` (bcrypt).
- All SQL uses prepared statements (PDO).
- CSRF tokens on every form and the notification actions.
- All output escaped with `htmlspecialchars()`.
- Session cookies are `HttpOnly` + `SameSite=Lax`, and `Secure` under HTTPS.
- The SQLite file lives outside `public/`, plus a `data/.htaccess` deny rule.

## Resetting

Delete `data/app.sqlite` (and the `-wal`/`-shm` files) to wipe everything; the
schema recreates on the next request.
