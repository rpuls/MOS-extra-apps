# Hermes Agent MOS package

Installs Hermes Agent on [My Own Suite](https://myownsuite.org) as an external app, from this community catalog: paste `https://github.com/rpuls/MOS-extra-apps` into the Apps search in Suite Manager. The app itself is [NousResearch/hermes-agent](https://github.com/NousResearch/hermes-agent), MIT licensed.

**Hermes does nothing without an AI model.** It is the agent loop around a model, not a model. Every answer comes from the AI service the owner turns on for it in Settings → AI; with none, every request fails. That is why this package is a community app and never an official one: an official MOS app works the moment it is installed, without a subscription or hardware it cannot assume.

## Services

| Service | Image | Port | Role |
| --- | --- | --- | --- |
| `hermes` | `nousresearch/hermes-agent` v1.0.4, pinned by its multi-architecture digest | 8642 (API), 9120 (web app) | The gateway: the agent, its OpenAI-compatible API server and its web app |
| `web` | `caddy` 2.11.9, pinned by its multi-architecture digest | 8080 | The app's one address: `/v1/*` goes to the API on 8642, everything else to the web app on 9120 |

A service has one routed port, and Hermes serves its API and its web app on two, so `web` puts both behind the single route `hermes`. Only `/v1/*` of the API is reachable from outside, plus `/health` from private addresses; its `/api/sessions` and `/api/jobs` stay inside the package network. `web` trusts `X-Forwarded-*` from private addresses only (`trusted_proxies static private_ranges`), so the web app sees the suite's HTTPS.

The `hermes` image is large (about 5.6 GB: it bundles Chromium, Node and FFmpeg, and the package adds about 620 MB of provider SDKs) and idles at about 350 MB of memory. The container starts as root so the image's s6-overlay init can fix ownership of `/opt/data`, then runs everything as the `hermes` user (UID 10000). `CMD` is `gateway run`, with no chat platforms.

## Sign-in

Hermes never serves its web app on a non-loopback address without a sign-in provider, so the package gives it two.

**Password.** The manifest declares `account`: the install asks for a username (the owner's email by default, no spaces) and a password, and MOS hands both once to `/usr/local/bin/mos-account` on stdin, in the `hermes` container. The command waits until the gateway answers on `127.0.0.1:8642/health` (`not-ready` until then, which MOS retries), runs `hermes webapp password --username <name> --password-stdin`, which writes `dashboard.basic_auth` to `config.yaml` with only an scrypt hash and a signing secret, and then `hermes gateway restart --yes`, since the gateway reads the sign-in when it starts. The restart takes about 15 seconds and happens inside the container, under s6. MOS holds the app's address until the command succeeds, so the page opens signed-out at Hermes's login form. **Set a new password** in the app's settings runs the same command and interrupts a turn in progress. Hermes's docs present this provider for LAN or VPN use; it allows 10 attempts a minute per address and keeps a sign-in for 30 days.

**My Own Suite.** The manifest declares `oidc` with the redirect path `/auth/callback`, and projects `${oidc.issuer}`, `${oidc.clientId}` and `${oidc.clientSecret}` as `HERMES_DASHBOARD_OIDC_ISSUER`, `HERMES_DASHBOARD_OIDC_CLIENT_ID` and `HERMES_DASHBOARD_OIDC_CLIENT_SECRET`, which Hermes's bundled `self-hosted` provider reads directly. It sends the secret with HTTP Basic and always adds PKCE (`S256`). MOS hands over the sign-in for every install, whatever the source, so the login form always offers it beside the password. With two providers Hermes does not redirect to either on its own. MOS signs in only the owner, which matches Hermes's model of one owner per install.

There is no switch to remove pages from the web app. A signed-in owner gets its terminal and file browser, both inside this container as the `hermes` user, including `/opt/data` with `.env`.

## Start

`mos-start` runs before the image's own entrypoint and hands over to it as PID 1. It runs `mos-config.py`, which rewrites the keys MOS owns in `/opt/data/config.yaml` on every start and leaves the rest as Hermes and its web app left it. A key the web app can change is never forced back: it is written at the first start, or when the matching MOS setting changes, and the web app owns it after that.

| Key | Value |
| --- | --- |
| `model` | From MOS's AI service: `provider: custom` with `base_url`, `default` (the model) and `api_key: ${MOS_AI_API_KEY}`. An `https://api.anthropic.com` address uses Hermes's native `anthropic` provider instead, with the key exported as `ANTHROPIC_API_KEY`. Written only when the AI service MOS hands over differs from the one recorded in `/opt/data/mos-applied-model.json`, so a model picked in the web app, such as a ChatGPT sign-in or a local model, lasts until the owner changes the service in Settings → AI. Turning the service off removes the model only if it is still the one MOS wrote |
| `platform_toolsets.cli` | The web app's Actions switches, which the owner owns. A new install starts with `clarify`, `memory`, `session_search`, `todo` and `web`. Versions before 1.5.0 forced a list into `agent.disabled_toolsets`, which Hermes applies after the switches, so a switch turned on did nothing; the first start of 1.5.0 recognises that list, writes what it left on (plus `web` if it was lifted) as `platform_toolsets.cli` and deletes it. The Dockerfile makes Hermes's `_get_platform_tools` (`tools/toolsets.py`) resolve `api_server` as `cli`, so the API and the phone shortcut get the same actions as the chat, read on each request |
| `mcp_servers.my_own_suite` | `${MOS_MCP_URL}` with `Authorization: Bearer ${MOS_MCP_TOKEN}`; removed while those are unset, along with the `mos` and `extra` entries version 1.0 wrote. The web app names a server after its key, so this one reads My Own Suite. Other entries, such as servers the owner adds on the web app's MCP page, are left alone |
| `webapp` | `enabled: true`, `host: 0.0.0.0`, `port: 9120`, `public_url` from `MOS_PUBLIC_URL` |
| `dashboard.basic_auth` | Not touched: written only by `mos-account` |
| `dashboard.trusted_proxies` | The package network's subnet, read from `/proc/net/route`: `web` is the only proxy in it |
| `dashboard.oauth.provider` | `self-hosted` while `HERMES_DASHBOARD_OIDC_ISSUER` is set, otherwise removed |
| `security.allow_lazy_installs` | `false` (also `HERMES_DISABLE_LAZY_INSTALLS=1`): Hermes would otherwise install a provider's SDK on first use into the data volume, as a full copy of its venv. The Dockerfile installs those SDKs from Hermes's own `uv.lock` instead: edge-tts, ElevenLabs, Mistral, Piper, local Whisper, the DuckDuckGo, Exa, Firecrawl and Parallel search clients, PDF extraction, the SMS, Teams and Feishu connectors and the Daytona, Modal and Vercel sandboxes. The web app's Local models page still downloads its llama.cpp build and models into `/opt/data` |
| `updates.check` | `false` at the first start: no daily request to the GitHub API. The web app says updates are managed outside it; a new version is a new package version |
| `auth.adopt_external_logins` | `false` |
| `telemetry.shared_metrics` | `enabled: false`, `send: false` at the first start. The web app asks whether to share usage statistics and keeps the answer |
| `auxiliary.background_review.enabled` | `false` at the first start: the post-turn review that saves memories costs a second model call per turn |

## Environment

| Variable | Value |
| --- | --- |
| `API_SERVER_KEY` | From the `apiKey` setup field: 64 hex characters, an `ownerKey`, so it exists only once the owner makes one, in the install form or later in the app's settings, which also replace or remove it and restart Hermes. Required as `Authorization: Bearer` on every `/v1/*` call. Unset until then: `mos-start` binds the API to `127.0.0.1`, under the key the image generates into `/opt/data/.env` for its own jobs, so `/v1/*` from outside gets Caddy's 502. When set, `mos-start` deletes that generated line first, because `.env` overrides the environment |
| `API_SERVER_ENABLED`, `API_SERVER_HOST`, `API_SERVER_PORT` | `true`, `0.0.0.0`, `8642` (set in the Dockerfile) |
| `MOS_AI_BASE_URL`, `MOS_AI_API_KEY`, `MOS_AI_MODEL` | The AI service the owner chose for this app. Unset while AI is off for it |
| `MOS_MCP_URL`, `MOS_MCP_TOKEN` | `${mcp.url}` and `${mcp.token}`: the suite's MCP address and the token MOS minted for this app, which declares `assistant`. The app is listed under Settings → AI assistants, every app at Off; what it may do is the levels set there. Unset while the suite has no HTTPS address or the assistant is turned off |
| `MOS_PUBLIC_URL` | `${app.scheme}://${app.host}`, the web app's `public_url` |
| `HERMES_DASHBOARD_OIDC_ISSUER`, `_CLIENT_ID`, `_CLIENT_SECRET` | The app's client of MOS's sign-in. Unset until the owner turns sign-in on |

Hermes refreshes a server's tools when the server announces `notifications/tools/list_changed`, which MOS sends when the owner changes what an assistant may use, so a level raised under Settings → AI assistants reaches Hermes without a restart.

Another tool server, such as Home Assistant's MCP Server integration, is added on the web app's MCP page, which writes it to `mcp_servers` in `config.yaml` and its token to `/opt/data/.env`.

Version 1.1.0 replaced the four tool-server setup fields with `assistant` and the web app, and needs MOS 0.25.0. An install that set a second server through `extraToolsUrl` adds it again on the MCP page after the update. Version 1.3.0 marks the API key an owner key (MOS 0.25.0), so it can be copied at install and replaced in the app's settings; before, Suite Manager never showed it. Version 1.3.2 asks for no key at install and keeps the API inside the container until the owner makes one; an install updated from an earlier version keeps its key. Version 1.4.0 added a `webSearch` setting; 1.5.0 retires it, gives every Actions switch back to the web app, keeps a model picked there across restarts, and bakes the provider SDKs into the image. Version 1.2.0 added the password sign-in; an install updated from 1.1.0 sets it with **Set a new password** in the app's settings, and until then opens only with Sign in with My Own Suite turned on.

## API

`POST /v1/chat/completions` on the app's address, in the OpenAI format, with the bearer key; the answer is `choices[0].message.content`. Without an `X-Hermes-Session-Id` header Hermes derives the session from the first message, so send your own id to keep or separate conversations. `/v1/responses` and `/v1/runs` are reachable too. Conversations made through the API appear in the web app.

## Volume

`data` at `/opt/data`: `config.yaml`, `.env`, `SOUL.md` (the agent's persona), `state.db` (every conversation, SQLite with full-text search), `memories/MEMORY.md` and `USER.md`, the web app's state, logs and caches.

## Health

`GET http://web:8080/health`, no key. MOS probes a package's health through the published port of a routed service, so the check goes through `web`, which forwards `/health` from private addresses to the web app's public `GET /api/status` on 9120, since the API on 8642 listens only inside the container while there is no API key. It answers 200 with `gateway_running` and `gateway_state` once the web app is up, which needs a sign-in method: MOS's sign-in, which this package always receives, or the password. A request from a public address falls through to the web app. Any other request `web` cannot forward, such as a page load while the gateway restarts, gets Caddy's own 502.
