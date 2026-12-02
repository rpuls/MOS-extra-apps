# Audiobookshelf MOS package

Installs Audiobookshelf on [My Own Suite](https://myownsuite.org) as an external app, from this community catalog: paste `https://github.com/rpuls/MOS-extra-apps` into the Apps search in Suite Manager. The app itself is [advplyr/audiobookshelf](https://github.com/advplyr/audiobookshelf), GPL-3.0 licensed.

## Service

One service, `audiobookshelf`, built from the upstream image pinned by digest: a Node.js server on port 80 with SQLite (`/config/absdatabase.sqlite`) and ffmpeg for transcoding and podcast downloads. The image's own environment (`PORT=80`, `CONFIG_PATH=/config`, `METADATA_PATH=/metadata`) is used unchanged.

## Volumes

| Volume | Path | Holds |
| --- | --- | --- |
| `config` | `/config` | The database: users, libraries, listening progress, settings |
| `metadata` | `/metadata` | Cached covers, author images, backups Audiobookshelf makes itself, logs |
| `audiobooks` | `/audiobooks` | The Audiobooks library: books uploaded through the web app |
| `podcasts` | `/podcasts` | The Podcasts library: downloaded episodes |

Audiobookshelf cannot read the owner's existing drives under the constrained external profile, so books arrive by upload and episodes by download, into the two library volumes.

## Owner account

`mos-account` reads `{username, email, password}` from stdin. On a fresh server it calls Audiobookshelf's own first-run endpoint, `POST /init`, on loopback to create the root user, signs in, and creates an **Audiobooks** library on `/audiobooks` and a **Podcasts** library on `/podcasts` (each only if no library uses that folder yet). On a later run it only confirms the sign-in works and the libraries exist: Audiobookshelf offers no way to set the root password from outside, so the manifest declares `reset: false` and the owner changes it in Settings → Users.

## Health

`GET /healthcheck` on port 80.
