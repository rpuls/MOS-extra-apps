# ntfy MOS package

Installs ntfy on [My Own Suite](https://myownsuite.org) as an external app, from this community catalog: paste `https://github.com/rpuls/MOS-extra-apps` into the Apps search in Suite Manager. The app itself is [binwiederhier/ntfy](https://github.com/binwiederhier/ntfy), dual-licensed Apache-2.0 and GPL-2.0.

## Service

One service, `ntfy`, built from the upstream image pinned by digest, running `ntfy serve` on port 80: the publish/subscribe API, the web app, and an SQLite user database and message cache.

## Environment

| Variable | Value |
| --- | --- |
| `NTFY_BASE_URL` | The app's public origin, used in links, attachments and the web app |
| `NTFY_BEHIND_PROXY` | `true`: rate limits per client use the MOS proxy's `X-Forwarded-For` (without a proxy in front, every client would share one limit) |
| `NTFY_ENABLE_LOGIN` | `true`: the web app has a sign-in page |
| `NTFY_AUTH_FILE` | `/var/lib/ntfy/user.db` |
| `NTFY_AUTH_DEFAULT_ACCESS` | `deny-all`: anonymous visitors can neither read nor publish |
| `NTFY_CACHE_FILE`, `NTFY_ATTACHMENT_CACHE_DIR` | In the volume, so messages survive a restart for the cache period (12 hours by default) |

Not configured: the upstream relay for instant iOS delivery (`NTFY_UPSTREAM_BASE_URL`), Firebase, Web Push and email notifications.

## Volume

`data` at `/var/lib/ntfy`: `user.db` (users, access rules, tokens), `cache.db` (recent messages) and `attachments/`.

## Owner account

`mos-account` reads `{username, email, password}` from stdin. It takes the password's JSON string value and decodes it in `awk` (`\"`, `\\`, `\/` and `\uXXXX`; control characters are refused), then pipes it twice to ntfy's own `ntfy user add --role=admin <name>`, or to `ntfy user change-pass <name>` and `ntfy user change-role <name> admin` when the user exists. ntfy reads the password and its confirmation from stdin when stdin is not a terminal, so the password is never an argument or an environment variable.

## Health

`GET /v1/health` on port 80.
