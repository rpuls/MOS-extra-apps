# changedetection.io MOS package

Installs changedetection.io on [My Own Suite](https://myownsuite.org) as an external app, from this community catalog: paste `https://github.com/rpuls/MOS-extra-apps` into the Apps search in Suite Manager. The app itself is [dgtlmoon/changedetection.io](https://github.com/dgtlmoon/changedetection.io), Apache-2.0 licensed.

## Service

One service, `changedetection`, built from the upstream image pinned by digest: the Python web app on port 5000, with its own plain HTTP fetcher. There is no headless-browser fetcher, so pages that only render with JavaScript are not supported.

The Dockerfile also runs `vendor-cdn-scripts.py`, which downloads `html2canvas` 1.4.1 and `piexifjs` 1.0.6, checks them against pinned SHA-256 sums, puts them among the app's static files, and points the comparison page at those copies instead of `cdn.jsdelivr.net`. The build fails if a checksum or the template line no longer matches.

## Environment

| Variable | Value |
| --- | --- |
| `BASE_URL` | The app's public origin, used in alert links |
| `DISABLE_VERSION_CHECK` | `true`: otherwise the app posts its install ID, version and watch count to changedetection.io daily |
| `LLM_MODEL`, `LLM_API_BASE`, `LLM_API_KEY` | The AI service the owner chose for this app in MOS, as `openai/<model>` for the OpenAI-compatible endpoint. Unset while AI is off for the app |

Email alerts use an SMTP notification URL the owner enters per watch or globally in the app's settings; the MOS relay is not wired in, because the app takes mail settings as an Apprise URL rather than as environment variables.

## Volume

`datastore` at `/datastore`: `changedetection.json` (settings, including the password hash), one folder per watch with every snapshot, and `secret.txt`.

## Start and owner account

`entrypoint.sh` does two things before handing over to the image's own start command:

1. On the very first start, with no `changedetection.json` yet, it creates the datastore with changedetection.io's own `ChangeDetectionStore(..., include_default_watches=False)`. A fresh install otherwise adds two example watches (a news site and the project's changelog) and fetches them straight away.
2. It runs the server under a small loop that restarts it when it exits, unless `/tmp/mos-hold` exists, and forwards `TERM`/`INT` for a clean stop.

changedetection.io has one password and no username, kept as a salted PBKDF2-SHA256 hash (100,000 rounds, 32-byte salt) in `changedetection.json` and held in memory while the server runs. `mos-account` reads `{username, email, password}` from stdin. If the stored hash already matches, it answers `updated` and changes nothing. Otherwise it creates `/tmp/mos-hold`, stops the server (which saves its datastore on the way out), writes the new hash into `changedetection.json` atomically, and removes the hold so the loop starts the server again with the password in force. Passwords are 8 characters or more.

## Health

`GET /login` on port 5000.
