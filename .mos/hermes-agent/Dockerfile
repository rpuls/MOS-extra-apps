# Hermes Agent v1.0.4, pinned by its multi-architecture index digest (linux/amd64 and linux/arm64).
FROM nousresearch/hermes-agent@sha256:d4d5a7ccb8970eb225a094b96e310c3ab72f7ce271d79e9c54e91b5e7bf2bd7b

COPY mos-start /usr/local/bin/mos-start
COPY mos-config.py /usr/local/bin/mos-config.py
COPY mos-account /usr/local/bin/mos-account
RUN sed -i 's/\r$//' /usr/local/bin/mos-start /usr/local/bin/mos-config.py /usr/local/bin/mos-account \
    && chmod 0755 /usr/local/bin/mos-start /usr/local/bin/mos-account
# Hermes hardcodes its OIDC provider's name, which its sign-in button shows; MOS is that provider.
RUN provider=/opt/hermes/plugins/dashboard_auth/self_hosted/__init__.py \
    && sed -i 's/display_name = "Self-Hosted OIDC"/display_name = "My Own Suite"/' "$provider" \
    && grep -q 'display_name = "My Own Suite"' "$provider"

# The web app's Actions switches set the chat's tools only; the API (the phone shortcut) resolves to the same ones, live.
RUN toolsets=/opt/hermes/tools/toolsets.py \
    && sed -i '/"""Resolve which individual toolset names are enabled for a platform."""/a\    platform = "cli" if platform == "api_server" else platform' "$toolsets" \
    && grep -q '^    platform = "cli" if platform == "api_server" else platform$' "$toolsets"

# Hermes would install a provider's SDK on first use, into the data volume; this package turns that off, so
# every SDK the web app's Actions and Messaging pages offer is installed here from Hermes's own lockfile.
RUN cd /opt/hermes \
    && uv="$(echo /opt/hermes/tools/uv-*/uv)" \
    && "$uv" export --frozen --no-hashes --no-dev --no-emit-project -o /tmp/extras.txt \
        --extra edge-tts --extra tts-premium --extra mistral --extra piper --extra stt-whisper \
        --extra ddgs --extra exa --extra firecrawl --extra parallel-web --extra documents-pdf \
        --extra sms --extra teams --extra feishu --extra daytona --extra modal --extra vercel \
    && "$uv" pip install --no-cache --python /opt/hermes/.venv/bin/python -r /tmp/extras.txt \
    && rm /tmp/extras.txt

ENV API_SERVER_ENABLED=true \
    API_SERVER_HOST=0.0.0.0 \
    API_SERVER_PORT=8642 \
    HERMES_DISABLE_LAZY_INSTALLS=1

ENTRYPOINT ["/usr/local/bin/mos-start"]
CMD ["gateway", "run"]
