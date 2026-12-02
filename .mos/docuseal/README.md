# DocuSeal MOS package

Installs DocuSeal on [My Own Suite](https://myownsuite.org) as an external app, from this community catalog: paste `https://github.com/rpuls/MOS-extra-apps` into the Apps search in Suite Manager. The app itself is [docusealco/docuseal](https://github.com/docusealco/docuseal), AGPL-3.0 with one additional term under section 7(b): the DocuSeal attribution stays in the interface.

## Service

One service, `docuseal`, from the official `docuseal/docuseal` image pinned by digest: Rails with Puma on port 3000 and an SQLite database. `mos-start` runs first and then starts Puma with the image's own command.

## Environment

| Variable | Value |
| --- | --- |
| `MOS_APP_SCHEME` | Becomes `FORCE_SSL=true` when MOS serves the app over HTTPS |
| `MOS_PUBLIC_URL` | Read by the account command, which stores it as the app URL, like the setup page does |
| `SMTP_ADDRESS`, `SMTP_PORT`, `SMTP_USERNAME`, `SMTP_PASSWORD`, `SMTP_FROM` | The owner's MOS mail relay |
| `MOS_SMTP_SECURITY`, `MOS_SMTP_ALLOW_INVALID_CERT` | Mapped by `mos-start`: `tls` sets `SMTP_ENABLE_SSL=true`, `none` sets `SMTP_ENABLE_STARTTLS=false`, an accepted untrusted certificate sets `SMTP_SSL_VERIFY=false` |

DocuSeal switches SMTP on whenever `SMTP_ADDRESS` is set, even to an empty string, so without a relay `mos-start` unsets the mail variables and DocuSeal's own email settings page stays usable.

## Volume

`data` at `/data/docuseal`: `db.sqlite3`, uploaded and signed documents, and `docuseal.env` with the generated `SECRET_KEY_BASE`.

## Owner account

DocuSeal normally creates its first account on a web setup page. `mos-account` runs `mos-account.rb` through `bin/rails runner`; it reads `{username, email, password}` from stdin and:

1. when no user exists yet, does what `SetupController#create` does: an account (UTC, en-US), the admin user, the app URL from `MOS_PUBLIC_URL`, a generated signing certificate, and full-text search on;
2. otherwise sets the password of the user with that email, or, when the email is new and there is a single admin, moves that admin to the new email.

Answers `not-ready` before the database is migrated, and `password-rejected` when DocuSeal's validation refuses the password. Owners never see the setup page or the newsletter sign-up that follows it.

## Field detection

The image ships an ONNX model (`/app/tmp/model.onnx`) that finds fields in uploaded PDFs locally (Autodetect fields). The PDF-template API (`POST /api/templates/pdf`) is a Pro feature and answers 404 in this edition.

## Health

`GET /up` on port 3000.
