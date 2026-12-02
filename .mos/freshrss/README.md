# FreshRSS MOS package

Installs FreshRSS on [My Own Suite](https://myownsuite.org) as an external app, from this community catalog: paste `https://github.com/rpuls/MOS-extra-apps` into the Apps search in Suite Manager. The app itself is [FreshRSS/FreshRSS](https://github.com/FreshRSS/FreshRSS), AGPL-3.0 licensed.

## Service

One service, `freshrss`, built from the upstream image pinned by digest: Apache with PHP on port 80, SQLite as the database, and cron refreshing every feed at 7 and 37 minutes past the hour.

## Environment

| Variable | Value |
| --- | --- |
| `FRESHRSS_INSTALL` | Options for the image's own first-start install: API on, SQLite, English, the app's public URL as base URL, and the owner's username as default user. On later starts the install reports "already installed" and changes nothing |
| `CRON_MIN` | `7,37`: the minutes at which cron refreshes feeds |
| `TZ` | `UTC` |

FreshRSS's own defaults that matter here: registrations are closed (`max_registrations` 1, the owner), the web updater is disabled in the Docker image, and feeds on private network addresses are refused unless listed in `internal_host_allowlist`.

## Volume

`data` at `/var/www/FreshRSS/data`: `config.php`, each user's SQLite database and settings, and the favicon and HTTP caches.

## Owner account

`mos-account` switches to `www-data`, which owns the data, and runs `mos-account.php` with stdin passed through. That script reads `{username, email, password}` and uses FreshRSS's own `FreshRSS_user_Controller` to create the user, or on a later run to update their email and password. It marks the user as administrator and makes them the default user. Passwords are 7 characters or more. The API password that mobile apps use is separate and is set by the owner in FreshRSS under Profile.

## Health

`GET /i/` on port 80, the sign-in page.
