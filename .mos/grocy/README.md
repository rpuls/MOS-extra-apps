# Grocy MOS package

Installs Grocy on [My Own Suite](https://myownsuite.org) as an external app, from this community catalog: paste `https://github.com/rpuls/MOS-extra-apps` into the Apps search in Suite Manager. The app itself is [grocy/grocy](https://github.com/grocy/grocy), MIT. The image is [linuxserver/docker-grocy](https://github.com/linuxserver/docker-grocy) (GPL-3.0 build scripts), which Grocy's README lists as its Docker option.

## Service

One service, `grocy`, from `lscr.io/linuxserver/grocy` pinned by digest: nginx and PHP-FPM on port 80, run by s6 as user `abc`, with an SQLite database.

## Environment

Grocy reads any `config.php` setting from a `GROCY_<SETTING>` environment variable.

| Variable | Value |
| --- | --- |
| `GROCY_CURRENCY` | The currency code chosen at install (Grocy has no setting for it in the web interface) |
| `GROCY_MODE` | `production`: no demo data |

Everything else keeps Grocy's defaults, including the Open Food Facts barcode lookup plugin.

## Volume

`config` at `/config`: `data/grocy.db`, `data/config.php`, uploaded product pictures, plugins, and nginx and PHP config and logs.

## Owner account

Grocy creates its database, with a default user `admin` / `admin`, when its start page is first requested; requests to `/login` alone do not run the migrations. `mos-account` runs `mos-account.php` as `abc`, which reads `{username, email, password}` from stdin and works on `grocy.db` directly:

1. if the database has not been migrated yet, it requests `http://127.0.0.1/` once, and answers `not-ready` if that did not help;
2. a user with that name gets the new password (`updated`);
3. otherwise, while `admin` is the only user, it is renamed and given the password (`created`);
4. otherwise a new user is added (`created`).

The user always gets the `ADMIN` permission, and its sessions are deleted, so a changed password signs out other browsers. Passwords are hashed with `password_hash(..., PASSWORD_ARGON2ID)`, as Grocy does.

## Health

`GET /login` on port 80.
