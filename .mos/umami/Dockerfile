# The upstream image, pinned by its multi-architecture index digest
# (Umami 3.5.0, PostgreSQL build, linux/amd64 and linux/arm64).
FROM ghcr.io/umami-software/umami@sha256:b64f40400d77bcadd39cf5c62a1e368c99524ca442024f96e1133355a19a5dbc

USER root
COPY mos-account /usr/local/bin/mos-account
RUN sed -i 's/\r$//' /usr/local/bin/mos-account && chmod 0755 /usr/local/bin/mos-account
USER nextjs
