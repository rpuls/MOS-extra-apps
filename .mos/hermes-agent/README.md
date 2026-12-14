# Hermes Agent MOS package

Installs Hermes Agent on [My Own Suite](https://myownsuite.org) as an external app, from this community catalog: paste `https://github.com/rpuls/MOS-extra-apps` into the Apps search in Suite Manager. The app itself is [NousResearch/hermes-agent](https://github.com/NousResearch/hermes-agent), MIT licensed.

**Hermes does nothing without an AI model.** It is the agent loop around a model, not a model. Every answer comes from the AI service the owner turns on for it in Settings → AI; with none, every request fails. That is why this package is a community app and never an official one: an official MOS app works the moment it is installed, without a subscription or hardware it cannot assume.

## Service

One service, `hermes`, built from the upstream image `nousresearch/hermes-agent` v1.0.0 pinned by its multi-architecture digest. The image is large (about 4.7 GB: it bundles Chromium, Node and FFmpeg for tools this package switches off) and idles at about 350 MB of memory.

The container starts as root so the image's s6-overlay init can fix ownership of `/opt/data`, then runs everything as the `hermes` user (UID 10000). `CMD` is `gateway run`: the gateway with only its OpenAI-compatible API server on port 8642, no chat platforms, no web dashboard.

## Start

`mos-start` runs before the image's own entrypoint and hands over to it as PID 1. It runs `mos-config.py`, which rewrites the keys MOS owns in `/opt/data/config.yaml` on every start and leaves the rest as Hermes left it:

| Key | Value |
| --- | --- |
| `model` | From MOS's AI service: `provider: custom` with `base_url`, `default` (the model) and `api_key: ${MOS_AI_API_KEY}`. An `https://api.anthropic.com` address uses Hermes's native `anthropic` provider instead, with the key exported as `ANTHROPIC_API_KEY`. Removed when no AI service is on |
| `agent.disabled_toolsets` | Everything except `memory`, `session_search` and `todo`: no terminal, files, browser, web search, code execution, media, delegation, skills, scheduled jobs or remote connectors |
| `mcp_servers` | One entry per `MCP_<NAME>_URL` variable, named `<name>`, with `Authorization: Bearer ${MCP_<NAME>_TOKEN}` when that token is set |
| `security.allow_lazy_installs` | `false` (also `HERMES_DISABLE_LAZY_INSTALLS=1`): nothing is installed from npm or PyPI at runtime |
| `updates.check` | `false`: no daily request to the GitHub API. The image never updates itself; a new version is a new package version |
| `auth.adopt_external_logins` | `false` |
| `telemetry.shared_metrics` | `enabled: false`, `send: false` |
| `auxiliary.background_review.enabled` | `false`, unless `HERMES_BACKGROUND_REVIEW=true`: the post-turn review that saves memories costs a second model call per turn |

## Environment

| Variable | Value |
| --- | --- |
| `API_SERVER_KEY` | Generated at install, 64 hex characters. Required as `Authorization: Bearer` on every API call except `/health` |
| `API_SERVER_ENABLED`, `API_SERVER_HOST`, `API_SERVER_PORT` | `true`, `0.0.0.0`, `8642` (set in the Dockerfile) |
| `MOS_AI_BASE_URL`, `MOS_AI_API_KEY`, `MOS_AI_MODEL` | The AI service the owner chose for this app. Unset while AI is off for it |
| `MCP_MOS_URL`, `MCP_MOS_TOKEN` | `${mcp.url}` and `${mcp.token}`: the suite's MCP address and the token MOS minted for this app, which declares `assistant`. The app is listed under Settings → AI assistants, every app at Off; what it may do is the levels set there. Unset while the suite has no HTTPS address or the assistant is turned off |

More tool servers go in as owner environment variables in developer mode, one `MCP_<NAME>_URL` and optional `MCP_<NAME>_TOKEN` pair each. For example, Home Assistant's MCP Server integration: `MCP_HOME_URL` set to `<home assistant>/api/mcp` and `MCP_HOME_TOKEN` to a long-lived access token.

Version 1.1.0 replaced the four tool-server setup fields with `assistant` and needs MOS 0.25.0. An install that set the second server through `extraToolsUrl` adds it again as `MCP_HOME_URL`/`MCP_HOME_TOKEN` (or another name) after the update.

## API

Every route needs the bearer key. The useful one is `POST /v1/chat/completions` in the OpenAI format; the answer is `choices[0].message.content`. Without an `X-Hermes-Session-Id` header Hermes derives the session from the first message, so send your own id to keep or separate conversations. The server also exposes `/v1/responses`, `/v1/runs`, `/api/sessions` and `/api/jobs` behind the same key; there is no switch to narrow that, so treat the key as full control of the agent.

## Volume

`data` at `/opt/data`: `config.yaml`, `.env`, `SOUL.md` (the agent's persona), `state.db` (every conversation, SQLite with full-text search), `memories/MEMORY.md` and `USER.md`, logs and caches.

## Health

`GET /health` on port 8642, no key: `{"status": "ok", "platform": "hermes-agent", "version": "1.0.0"}`.
