# Hermes Agent v1.0.4, pinned by its multi-architecture index digest (linux/amd64 and linux/arm64).
FROM nousresearch/hermes-agent@sha256:d4d5a7ccb8970eb225a094b96e310c3ab72f7ce271d79e9c54e91b5e7bf2bd7b

COPY mos-start /usr/local/bin/mos-start
COPY mos-config.py /usr/local/bin/mos-config.py
COPY mos-account /usr/local/bin/mos-account
RUN sed -i 's/\r$//' /usr/local/bin/mos-start /usr/local/bin/mos-config.py /usr/local/bin/mos-account \
    && chmod 0755 /usr/local/bin/mos-start /usr/local/bin/mos-account

ENV API_SERVER_ENABLED=true \
    API_SERVER_HOST=0.0.0.0 \
    API_SERVER_PORT=8642 \
    HERMES_DISABLE_LAZY_INSTALLS=1

ENTRYPOINT ["/usr/local/bin/mos-start"]
CMD ["gateway", "run"]
