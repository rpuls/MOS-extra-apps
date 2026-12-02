# Forgejo MOS package

Installs Forgejo on [My Own Suite](https://myownsuite.org) as an external app, from this community catalog: paste `https://github.com/rpuls/MOS-extra-apps` into the Apps search in Suite Manager. The app itself is [Forgejo](https://codeberg.org/forgejo/forgejo), GPL-3.0-or-later licensed. The icon is the Forgejo logo by Caesar Schinas, CC BY-SA 4.0.

## Service

One service, `forgejo`, built from the upstream **rootless** image pinned by digest: the Forgejo server on port 3000 as uid 1000, with SQLite. SSH is off (`DISABLE_SSH`), because MOS routes HTTP only; Git works over HTTPS. `entrypoint.sh` turns the MOS email relay into Forgejo's mailer settings, then hands over to the image's own entrypoint, which writes every `FORGEJO__section__KEY` variable into `app.ini` on each start.

## Environment

| Variable | Value |
| --- | --- |
| `FORGEJO__security__INSTALL_LOCK` | `true`: no web installer; the image generates its secret keys into `app.ini` on first start |
| `FORGEJO__server__ROOT_URL`, `FORGEJO__server__DOMAIN` | The app's public address |
| `FORGEJO__server__DISABLE_SSH` | `true` |
| `FORGEJO__server__OFFLINE_MODE` | `true`: no fonts or scripts from CDNs |
| `FORGEJO__picture__DISABLE_GRAVATAR` | `true` |
| `FORGEJO__cron.update_checker__ENABLED` | `false` |
| `FORGEJO__service__DISABLE_REGISTRATION` | `true`: the owner adds people |
| `FORGEJO__service__REQUIRE_SIGNIN_VIEW` | `true`: nothing is visible without signing in |
| `FORGEJO__mailer__SMTP_ADDR`, `…SMTP_PORT`, `…USER`, `…PASSWD`, `…FROM` | The MOS email relay. When none is set, `entrypoint.sh` clears them and sets `FORGEJO__mailer__ENABLED=false` |
| `MOS_SMTP_SECURITY` | `entrypoint.sh` maps it to `FORGEJO__mailer__PROTOCOL`: `smtps`, `smtp+starttls` or `smtp` |

These are rewritten into `app.ini` on every start, so changing one of them in `app.ini` by hand does not stick.

## Volume

`data` at `/var/lib/gitea`: `app.ini`, the SQLite database, all repositories, attachments and avatars.

## Owner account

Forgejo's command line takes passwords only as arguments, which MOS does not allow for the owner's password. So `mos-account` reads `{username, email, password}` from stdin and:

1. creates the user as an administrator with `forgejo admin user create`, or for an existing user resets it with `forgejo admin user change-password`, in both cases to a throwaway random password;
2. uses that throwaway once, over loopback, for `PATCH /api/v1/admin/users/<name>`, whose JSON body is built by `sed` straight from the stdin line, so the owner's password reaches Forgejo in the request body and never in an argument, an environment variable or a file.

Passwords that Forgejo rejects (shorter than 8 characters) are reported as `password-rejected`; the account then keeps the throwaway password until the command runs again with a valid one.

## Health

`GET /api/healthz` on port 3000.
