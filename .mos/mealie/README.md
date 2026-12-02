# Mealie MOS package

Installs Mealie on [My Own Suite](https://myownsuite.org) as an external app, from this community catalog: paste `https://github.com/rpuls/MOS-extra-apps` into the Apps search in Suite Manager. The app itself is [mealie-recipes/mealie](https://github.com/mealie-recipes/mealie), AGPL-3.0 licensed.

## Service

One service, `mealie`, built from the upstream image pinned by digest. Mealie serves its web app and API from one process on port 9000, with SQLite as its database. `entrypoint.sh` translates the MOS email relay's encryption setting into Mealie's own words, then hands over to the image's own start script.

## Environment

| Variable | Value |
| --- | --- |
| `BASE_URL` | The app's public origin, used in emailed links and shared-recipe meta tags |
| `ALLOW_SIGNUP` | `false`: new people join by invitation from the owner |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASSWORD`, `SMTP_FROM_EMAIL` | The MOS email relay. Empty when none is set, and Mealie then leaves email off |
| `SMTP_FROM_NAME` | `Mealie` |
| `MOS_SMTP_SECURITY` | The relay's encryption; the entrypoint sets `SMTP_AUTH_STRATEGY` to `TLS` (STARTTLS), `SSL` or `NONE` from it |

## Volume

`data` at `/app/data`: the database, recipe images, backups Mealie makes itself, and its secret keys.

## Owner account

Mealie creates a placeholder administrator (`changeme@example.com`) the first time it starts. MOS keeps the app's address on its "being set up" page until `mos-account` has run, so that placeholder is never reachable. `mos-account` reads `{username, email, password}` from stdin and turns the placeholder into the owner's account, or on a later run updates the owner's username, email and password and clears any login lockout. It drops to the user that owns `/app/data` before touching the database. Mealie's bcrypt hashing reads only the first 72 bytes of a password, which the manifest declares.

## Health

`GET /api/app/about` on port 9000, the same endpoint the image's own healthcheck uses.
