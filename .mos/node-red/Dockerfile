# The upstream image, pinned by its multi-architecture index digest
# (Node-RED 5.0.10, linux/amd64 and linux/arm64).
FROM nodered/node-red:5.0.10@sha256:3622786c15b6f57f61bf1d0ece59d06a18b742c5c8955f588d189b6bee8dc97d

USER root
COPY mos-settings.js /usr/src/node-red/mos-settings.js
COPY mos-healthcheck.js /usr/src/node-red/mos-healthcheck.js
COPY mos-account /usr/local/bin/mos-account
# The image's starter flow is a comment warning about volumes, which MOS always mounts.
RUN sed -i 's/\r$//' /usr/local/bin/mos-account \
    && chmod 0755 /usr/local/bin/mos-account \
    && chmod 0644 /usr/src/node-red/mos-settings.js /usr/src/node-red/mos-healthcheck.js \
    && rm -f /data/flows.json
USER node-red

HEALTHCHECK --interval=30s --timeout=10s --start-period=30s --retries=5 CMD ["node", "/usr/src/node-red/mos-healthcheck.js"]

CMD ["--settings", "/usr/src/node-red/mos-settings.js"]
