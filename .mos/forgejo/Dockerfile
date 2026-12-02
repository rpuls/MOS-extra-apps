# The upstream rootless image, pinned by its multi-architecture index digest
# (Forgejo 17.0.2, linux/amd64 and linux/arm64).
FROM codeberg.org/forgejo/forgejo@sha256:39362ab93a94c0c9b8b330d2a877ddbb3f02fa8c0cba1b8d686d437b39f36a04

USER root
COPY entrypoint.sh /usr/local/bin/mos-entrypoint
COPY mos-account /usr/local/bin/mos-account
RUN sed -i 's/\r$//' /usr/local/bin/mos-entrypoint /usr/local/bin/mos-account \
    && chmod 0755 /usr/local/bin/mos-entrypoint /usr/local/bin/mos-account
USER 1000:1000

ENTRYPOINT ["/usr/bin/dumb-init", "--", "/usr/local/bin/mos-entrypoint"]
