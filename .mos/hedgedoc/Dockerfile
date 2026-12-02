# The official HedgeDoc image, pinned by its multi-architecture index digest (1.12.3, linux/amd64 and linux/arm64).
FROM quay.io/hedgedoc/hedgedoc@sha256:9e5b57ef05b476d2e849042d7915872410a667380c1c29231ff17456e78897a2

COPY mos-entrypoint /usr/local/bin/mos-entrypoint
COPY mos-account /usr/local/bin/mos-account
COPY mos-account.js /usr/local/lib/mos-account.js
RUN sed -i 's/\r$//' /usr/local/bin/mos-entrypoint /usr/local/bin/mos-account /usr/local/lib/mos-account.js \
    && chmod 0755 /usr/local/bin/mos-entrypoint /usr/local/bin/mos-account \
    && chmod 0644 /usr/local/lib/mos-account.js \
    && mkdir -p /hedgedoc/data && chown hedgedoc /hedgedoc/data

ENTRYPOINT ["/usr/local/bin/mos-entrypoint"]
CMD ["node", "app.js"]
