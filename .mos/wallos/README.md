# Wallos MOS package

Installs Wallos on [My Own Suite](https://myownsuite.org) as an external app, from this community catalog: paste `https://github.com/rpuls/MOS-extra-apps` into the Apps search in Suite Manager. The app itself is [ellite/Wallos](https://github.com/ellite/Wallos), GPL-3.0 licensed.

## Service

One service, `wallos`, built from the upstream image pinned by digest: nginx, PHP-FPM and cron on port 80, with SQLite. The image's own `startup.sh` creates and migrates the database on every start.

The Dockerfile makes two changes to the upstream image:

- It empties `endpoints/cronjobs/checkforupdates.php` and removes its cron line: Wallos would otherwise ask the GitHub API for the latest release at every start and every six hours.
- It runs `vendor-fonts.php`, which downloads the 15 Barlow font files that `styles/barlow.css` loads from `fonts.gstatic.com`, checks each against a pinned SHA-256, stores them under `styles/fonts/barlow/` and rewrites the stylesheet to use them. The build fails if a checksum, a URL in the stylesheet, or an unpinned Google Fonts URL does not match.

Email reminders, exchange rates (Fixer) and AI suggestions are configured inside Wallos and stored in its database; the package does not wire the MOS email relay or AI service into them.

## Volumes

- `db` at `/var/www/html/db`: `wallos.db`, with every subscription, setting and user.
- `logos` at `/var/www/html/images/uploads/logos`: uploaded and fetched subscription logos and avatars.

## Owner account

`mos-account` switches to `www-data`, which owns the database, and runs `mos-account.php` with stdin passed through. That script reads `{username, email, password}`:

- On a fresh database it submits Wallos's own registration form on loopback (`registration.php`, main currency Euro, language English), so Wallos creates the owner's household, categories, payment methods, currencies and settings itself. Wallos then closes registration, as it does after the first user.
- On a later run it updates the first user's username and email, and their password with PHP's `password_hash` (bcrypt, the same Wallos uses) if it changed.

## Health

`GET /health.php` on port 80.
