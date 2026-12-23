"""Writes the settings MOS owns into Hermes's config.yaml on every start.

Everything else in the file stays as Hermes, its web app or the agent left it. Secrets are
written as ${VAR} references, which Hermes expands when it reads the file.
"""
import ipaddress
import json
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
# The model MOS last wrote, so a model picked in the web app lasts until the owner changes MOS's choice.
APPLIED_MODEL = os.path.join(HOME, "mos-applied-model.json")
EXAMPLE = "/opt/hermes/cli-config.yaml.example"
WEBAPP_PORT = 9120
# The web app names a server after its key: this one reads "My Own Suite" under Connections.
SUITE_SERVER = "my_own_suite"

# Versions before 1.5.0 wrote one of these to agent.disabled_toolsets on every start, which Hermes applies
# after the web app's switches, so a switch turned on did nothing. The switches are now the only say.
FORCED_BEFORE_1_5 = {
    "bot_room", "browser", "catalog", "code_execution", "coding", "computer_use", "cronjob",
    "connections", "debugging", "delegation", "desktop_ui", "discord", "discord_admin",
    "file", "image_gen", "kanban", "onboarding", "project", "safe", "search", "skills",
    "terminal", "tts", "video", "video_gen", "vision", "web", "x_search",
}
WEB_LIFTED_IN_1_4 = FORCED_BEFORE_1_5 - {"coding", "debugging", "safe", "search", "web"}
ON_UNDER_FORCED = ["memory", "session_search", "todo"]
NEW_INSTALL_TOOLSETS = ["clarify", "memory", "session_search", "todo", "web"]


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


def what_was_on(saved, forced):
    on = []
    for name in saved:
        if name.startswith("hermes-"):
            on += ON_UNDER_FORCED + ([] if "web" in forced else ["web"])
        elif name not in forced:
            on.append(name)
    return list(dict.fromkeys(on))


def apply_tool_switches(config, fresh):
    """Leaves the agent's tools to the web app's switches, which write platform_toolsets.cli."""
    platforms = config.setdefault("platform_toolsets", {})
    agent = config.setdefault("agent", {})
    forced = agent.get("disabled_toolsets")
    if fresh:
        platforms["cli"] = list(NEW_INSTALL_TOOLSETS)
    elif isinstance(forced, list) and set(forced) in (FORCED_BEFORE_1_5, WEB_LIFTED_IN_1_4):
        platforms["cli"] = what_was_on(platforms.get("cli") or ["hermes-cli"], set(forced))
        del agent["disabled_toolsets"]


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


def apply_model(config):
    try:
        with open(APPLIED_MODEL, encoding="utf-8") as handle:
            applied = json.load(handle)
    except FileNotFoundError:
        applied = None
    wanted = model_settings()
    if wanted == applied:
        return
    if wanted:
        config["model"] = wanted
    elif config.get("model") == applied:
        config.pop("model", None)
    with open(APPLIED_MODEL, "w", encoding="utf-8") as handle:
        json.dump(wanted, handle)


def apply_first_start_defaults(config):
    """Off at install; the web app's own settings change them after that."""
    config.setdefault("updates", {})["check"] = False
    config["telemetry"] = {"shared_metrics": {"enabled": False, "send": False}}
    config.setdefault("auxiliary", {}).setdefault("background_review", {})["enabled"] = False


def main():
    fresh = not os.path.exists(CONFIG)
    if fresh:
        shutil.copyfile(EXAMPLE, CONFIG)
    with open(CONFIG, encoding="utf-8") as handle:
        config = yaml.safe_load(handle) or {}

    if fresh:
        apply_first_start_defaults(config)
    apply_model(config)
    apply_tool_switches(config, fresh)
    apply_tool_server(config)
    apply_webapp(config)
    config.setdefault("security", {})["allow_lazy_installs"] = False
    config.setdefault("auth", {})["adopt_external_logins"] = False

    with open(CONFIG, "w", encoding="utf-8") as handle:
        yaml.safe_dump(config, handle, sort_keys=False, width=2**31 - 1)


if __name__ == "__main__":
    main()
