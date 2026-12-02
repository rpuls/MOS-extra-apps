# Forgejo MOS package

Installs Forgejo on [My Own Suite](https://myownsuite.org) as an external app, from this community catalog: paste `https://github.com/rpuls/MOS-extra-apps` into the Apps search in Suite Manager. The app itself is [Forgejo](https://codeberg.org/forgejo/forgejo), GPL-3.0-or-later licensed. The icon is the Forgejo logo by Caesar Schinas, CC BY-SA 4.0.

## Service

One service, `forgejo`, built from the upstream **rootless** image pinned by digest: the Forgejo server on port 3000 as uid 1000, with SQLite. SSH is off, because MOS routes HTTP only; Git works over HTTPS. Forgejo is configured with mixed-case `FORGEJO__section__KEY` variables, which a MOS manifest cannot name (env keys are upper case), so the manifest passes `MOS_*` variables and `entrypoint.sh` sets the Forgejo ones before handing over to the image's own entrypoint. That entrypoint writes them into `app.ini` on every start, so editing these settings in `app.ini` by hand does not stick.

## Environment

From the manifest: `MOS_ROOT_URL` and `MOS_DOMAIN` (the app's public address) and `MOS_SMTP_HOST`, `…PORT`, `…USERNAME`, `…PASSWORD`, `…FROM`, `…SECURITY` (the MOS email relay).

Set by `entrypoint.sh`:

| Forgejo setting | Value |
| --- | --- |
| `security.INSTALL_LOCK` | `true`: no web installer; the image generates its secret keys into `app.ini` on first start |
| `server.ROOT_URL`, `server.DOMAIN` | From `MOS_ROOT_URL`, `MOS_DOMAIN` |
| `server.DISABLE_SSH` | `true` |
| `server.OFFLINE_MODE` | `true`: no fonts or scripts from CDNs |
| `picture.DISABLE_GRAVATAR` | `true` |
| `cron.update_checker.ENABLED` | `false` (passed with `env`, as a shell cannot export a name containing a dot) |
| `service.DISABLE_REGISTRATION` | `true`: the owner adds people |
| `service.REQUIRE_SIGNIN_VIEW` | `true`: nothing is visible without signing in |
| `mailer.*` | From the relay when one is set, with `PROTOCOL` `smtps`, `smtp+starttls` or `smtp`; otherwise `mailer.ENABLED=false`. `MOS_SMTP_PASSWORD` is unset before Forgejo starts |

## Volume

`data` at `/var/lib/gitea`: `app.ini`, the SQLite database, all repositories, attachments and avatars.

## Owner account

Forgejo's command line takes passwords only as arguments, which MOS does not allow for the owner's password. So `mos-account` reads `{username, email, password}` from stdin and:

1. creates the user as an administrator with `forgejo admin user create`, or for an existing user resets it with `forgejo admin user change-password`, in both cases to a throwaway random password;
2. uses that throwaway once, over loopback, for `PATCH /api/v1/admin/users/<name>`, whose JSON body is built by `sed` straight from the stdin line, so the owner's password reaches Forgejo in the request body and never in an argument, an environment variable or a file.

Passwords that Forgejo rejects (shorter than 8 characters) are reported as `password-rejected`; the account then keeps the throwaway password until the command runs again with a valid one.

## Health

`GET /api/healthz` on port 3000.
