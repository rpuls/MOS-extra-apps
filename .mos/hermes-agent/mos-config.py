"""Writes the settings MOS owns into Hermes's config.yaml on every start.

Everything else in the file stays as Hermes, its web app or the agent left it. Secrets are
written as ${VAR} references, which Hermes expands when it reads the file.
"""
import ipaddress
import os
import shutil
import socket
import struct
import sys
from urllib.parse import urlparse

sys.path.insert(0, "/opt/hermes")
import hermes_yaml as yaml  # noqa: E402  (the image ships ruamel behind this module, not PyYAML)

HOME = os.environ.get("HERMES_HOME", "/opt/data")
CONFIG = os.path.join(HOME, "config.yaml")
EXAMPLE = "/opt/hermes/cli-config.yaml.example"
WEBAPP_PORT = 9120
# The web app names a server after its key: this one reads "My Own Suite" under Connections.
SUITE_SERVER = "my_own_suite"

# The agent's own shell, files, browser, code and media tools stay off: it reaches your things
# only through tool servers. Web search stays off too unless the owner turns it on.
DISABLED_TOOLSETS = [
    "bot_room", "browser", "catalog", "code_execution", "coding", "computer_use", "cronjob",
    "connections", "debugging", "delegation", "desktop_ui", "discord", "discord_admin",
    "file", "image_gen", "kanban", "onboarding", "project", "safe", "search", "skills",
    "terminal", "tts", "video", "video_gen", "vision", "web", "x_search",
]
# Hermes strips a tool when any disabled toolset holds it, so web search needs every one of these lifted.
WEB_TOOLSETS = {"coding", "debugging", "safe", "search", "web"}


def env(name):
    return os.environ.get(name, "").strip()


def model_settings():
    base_url = env("MOS_AI_BASE_URL").rstrip("/")
    model = env("MOS_AI_MODEL")
    if not base_url or not model:
        return None
    if urlparse(base_url).hostname == "api.anthropic.com":
        return {"provider": "anthropic", "default": model}
    settings = {"provider": "custom", "default": model, "base_url": base_url}
    if env("MOS_AI_API_KEY"):
        settings["api_key"] = "${MOS_AI_API_KEY}"
    return settings


def own_network():
    """The package network: its web service is the only proxy in front of the web app."""
    with open("/proc/net/route", encoding="ascii") as routes:
        next(routes)
        for line in routes:
            fields = line.split()
            destination, mask = (socket.inet_ntoa(struct.pack("<I", int(f, 16))) for f in (fields[1], fields[7]))
            if destination != "0.0.0.0":
                return str(ipaddress.ip_network(f"{destination}/{mask}"))
    return None


def apply_web_search(config):
    if env("MOS_WEB_SEARCH").lower() != "true":
        config.setdefault("agent", {})["disabled_toolsets"] = DISABLED_TOOLSETS
        return
    config.setdefault("agent", {})["disabled_toolsets"] = [t for t in DISABLED_TOOLSETS if t not in WEB_TOOLSETS]
    cli = (config.get("platform_toolsets") or {}).get("cli")
    if isinstance(cli, list) and "web" not in cli:
        cli.append("web")


def apply_tool_server(config):
    servers = config.get("mcp_servers") or {}
    for written_by_1_0 in ("mos", "extra"):
        servers.pop(written_by_1_0, None)
    if env("MOS_MCP_URL") and env("MOS_MCP_TOKEN"):
        servers[SUITE_SERVER] = {**(servers.get(SUITE_SERVER) or {}), "url": env("MOS_MCP_URL"),
                                 "headers": {"Authorization": "Bearer ${MOS_MCP_TOKEN}"}}
    else:
        servers.pop(SUITE_SERVER, None)
    config["mcp_servers"] = servers


def apply_webapp(config):
    config["webapp"] = {**(config.get("webapp") or {}), "enabled": True, "host": "0.0.0.0",
                        "port": WEBAPP_PORT, "public_url": env("MOS_PUBLIC_URL")}
    dashboard = config.setdefault("dashboard", {})
    network = own_network()
    dashboard["trusted_proxies"] = [network] if network else []
    oauth = dashboard.setdefault("oauth", {})
    if env("HERMES_DASHBOARD_OIDC_ISSUER"):
        oauth["provider"] = "self-hosted"
    else:
        oauth.pop("provider", None)


def main():
    if not os.path.exists(CONFIG):
        shutil.copyfile(EXAMPLE, CONFIG)
    with open(CONFIG, encoding="utf-8") as handle:
        config = yaml.safe_load(handle) or {}

    model = model_settings()
    if model:
        config["model"] = model
    else:
        config.pop("model", None)
    apply_web_search(config)
    apply_tool_server(config)
    apply_webapp(config)
    config.setdefault("security", {})["allow_lazy_installs"] = False
    config.setdefault("updates", {})["check"] = False
    config.setdefault("auth", {})["adopt_external_logins"] = False
    config["telemetry"] = {"shared_metrics": {"enabled": False, "send": False}}
    review = env("HERMES_BACKGROUND_REVIEW").lower() == "true"
    config.setdefault("auxiliary", {}).setdefault("background_review", {})["enabled"] = review

    with open(CONFIG, "w", encoding="utf-8") as handle:
        yaml.safe_dump(config, handle, sort_keys=False, width=2**31 - 1)


if __name__ == "__main__":
    main()
