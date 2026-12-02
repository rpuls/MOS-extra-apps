# The official Leantime image, pinned by its multi-architecture index digest (3.17.0, linux/amd64 and linux/arm64).
FROM leantime/leantime@sha256:4b5c35703d78864f9f08984a37f464ee05d59dab38c5628c3e47025df5495584

USER root
COPY mos-start /usr/local/bin/mos-start
COPY mos-account.php /usr/local/bin/mos-account
RUN sed -i 's/\r$//' /usr/local/bin/mos-start /usr/local/bin/mos-account \
    && sed -i '1i #!/usr/bin/env php' /usr/local/bin/mos-account \
    && chmod 0755 /usr/local/bin/mos-start /usr/local/bin/mos-account
USER www-data

ENTRYPOINT ["/sbin/tini", "--", "/usr/local/bin/mos-start"]
