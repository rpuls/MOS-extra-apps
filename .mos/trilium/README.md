# Trilium Notes MOS package

Installs Trilium Notes on [My Own Suite](https://myownsuite.org) as an external app, from this community catalog: paste `https://github.com/rpuls/MOS-extra-apps` into the Apps search in Suite Manager. The app itself is [TriliumNext/Trilium](https://github.com/TriliumNext/Trilium), the maintained continuation of Trilium Notes, AGPL-3.0 licensed.

## Service

One service, `trilium`, built from the upstream image pinned by digest: the Trilium server on port 8080 with an SQLite database. Trilium is single-user: one password, no username.

## Environment

| Variable | Value |
| --- | --- |
| `TRILIUM_NETWORK_TRUSTEDREVERSEPROXY` | `uniquelocal` (the private address ranges, where the MOS proxy sits): trust the MOS proxy's forwarded headers, so sign-in rate limiting sees the real client address |

The image's own `TRILIUM_DATA_DIR` (`/home/node/trilium-data`) is used unchanged.

## Volume

`data` at `/home/node/trilium-data`: `document.db` (every note and attachment), `config.ini`, logs, and Trilium's own rotating backups.

## Owner account

On a fresh server Trilium answers with a setup wizard and no password; MOS keeps the app's address on its "being set up" page until `mos-account` has run, so the wizard is never public. `mos-account` reads `{username, email, password}` from stdin and, on loopback:

1. creates an empty knowledge base with Trilium's own `POST /api/setup/new-document?skipDemoDb`;
2. sets the password with `POST /set-password`, and proves it by signing in (that route redirects whether or not it did anything);
3. with that session and its CSRF token from `/bootstrap`, turns off the `checkForUpdates` option, which would otherwise have the browser ask GitHub for new releases.

On a later run it only confirms the sign-in: Trilium changes a password only when given the current one, so the manifest declares `reset: false`. Passwords are 8 characters or more, without spaces at either end (Trilium trims them).

## Health

`GET /api/setup/status` on port 8080, which answers before and after setup.
