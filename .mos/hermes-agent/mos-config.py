"""Writes the settings MOS owns into Hermes's config.yaml on every start.

Everything else in the file stays as Hermes or the agent left it. Secrets are
written as ${VAR} references, which Hermes expands when it reads the file.
"""
import os
import re
import shutil
import sys
from urllib.parse import urlparse

sys.path.insert(0, "/opt/hermes")
import hermes_yaml as yaml  # noqa: E402  (the image ships ruamel behind this module, not PyYAML)

HOME = os.environ.get("HERMES_HOME", "/opt/data")
CONFIG = os.path.join(HOME, "config.yaml")
EXAMPLE = "/opt/hermes/cli-config.yaml.example"

# Shell, files, browser, code, media and outbound web tools stay off: the agent
# reaches your things only through the tool servers MOS hands it.
DISABLED_TOOLSETS = [
    "bot_room", "browser", "catalog", "code_execution", "coding", "computer_use", "cronjob",
    "connections", "debugging", "delegation", "desktop_ui", "discord", "discord_admin",
    "file", "image_gen", "kanban", "onboarding", "project", "safe", "search", "skills",
    "terminal", "tts", "video", "video_gen", "vision", "web", "x_search",
]

TOOL_SERVER = re.compile(r"^MCP_([A-Z0-9]+)_URL$")


# MOS 0.24 passes an optional field left empty as its literal ${config.x} template.
def value_of(name):
    value = os.environ.get(name, "").strip()
    return "" if value.startswith("${") else value


def model_settings():
    base_url = value_of("MOS_AI_BASE_URL").rstrip("/")
    model = value_of("MOS_AI_MODEL")
    if not base_url or not model:
        return None
    if urlparse(base_url).hostname == "api.anthropic.com":
        return {"provider": "anthropic", "default": model}
    settings = {"provider": "custom", "default": model, "base_url": base_url}
    if value_of("MOS_AI_API_KEY"):
        settings["api_key"] = "${MOS_AI_API_KEY}"
    return settings


def tool_servers():
    servers = {}
    for name in sorted(os.environ):
        match = TOOL_SERVER.match(name)
        url = value_of(name)
        if not match or not url.startswith(("http://", "https://")):
            continue
        key = match.group(1)
        server = {"url": url}
        if value_of(f"MCP_{key}_TOKEN"):
            server["headers"] = {"Authorization": "Bearer ${MCP_%s_TOKEN}" % key}
        servers[key.lower()] = server
    return servers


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
    config.setdefault("agent", {})["disabled_toolsets"] = DISABLED_TOOLSETS
    config["mcp_servers"] = tool_servers()
    config.setdefault("security", {})["allow_lazy_installs"] = False
    config.setdefault("updates", {})["check"] = False
    config.setdefault("auth", {})["adopt_external_logins"] = False
    config["telemetry"] = {"shared_metrics": {"enabled": False, "send": False}}
    review = os.environ.get("HERMES_BACKGROUND_REVIEW", "false").strip().lower() == "true"
    config.setdefault("auxiliary", {}).setdefault("background_review", {})["enabled"] = review

    with open(CONFIG, "w", encoding="utf-8") as handle:
        yaml.safe_dump(config, handle, sort_keys=False, width=2**31 - 1)


if __name__ == "__main__":
    main()
