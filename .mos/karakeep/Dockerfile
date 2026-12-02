# The upstream all-in-one image (web app and background workers), pinned by its
# multi-architecture index digest (Karakeep 0.35.0, linux/amd64 and linux/arm64).
FROM ghcr.io/karakeep-app/karakeep@sha256:6f7d32ef296ddf1fc7c67ff56b8a201b7006a6a47b92b202afee1338841b353d

COPY entrypoint.sh /usr/local/bin/mos-entrypoint
COPY mos-account /usr/local/bin/mos-account
RUN sed -i 's/\r$//' /usr/local/bin/mos-entrypoint /usr/local/bin/mos-account \
    && chmod 0755 /usr/local/bin/mos-entrypoint /usr/local/bin/mos-account

ENTRYPOINT ["/usr/local/bin/mos-entrypoint"]
