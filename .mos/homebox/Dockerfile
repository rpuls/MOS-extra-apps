# The upstream image, pinned by its multi-architecture index digest
# (Homebox 0.27.1 from sysadminsmedia, linux/amd64 and linux/arm64).
FROM ghcr.io/sysadminsmedia/homebox@sha256:9d0b64776c694f018c0ca06faf52105a33ca376024f46bb58e6ab0e2b728bb61

COPY entrypoint.sh /usr/local/bin/mos-entrypoint
COPY mos-account /usr/local/bin/mos-account
RUN sed -i 's/\r$//' /usr/local/bin/mos-entrypoint /usr/local/bin/mos-account \
    && chmod 0755 /usr/local/bin/mos-entrypoint /usr/local/bin/mos-account

ENTRYPOINT ["/usr/local/bin/mos-entrypoint"]
CMD ["/data/config.yml"]
