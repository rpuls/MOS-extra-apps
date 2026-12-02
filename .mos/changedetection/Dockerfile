# The upstream image, pinned by its multi-architecture index digest
# (changedetection.io 0.71.1, linux/amd64 and linux/arm64).
FROM ghcr.io/dgtlmoon/changedetection.io@sha256:abac7e59b7dd891e25b4f9aba264335fc382c4bfd0fea57c33b0aca336784351

COPY vendor-cdn-scripts.py /tmp/vendor-cdn-scripts.py
RUN python /tmp/vendor-cdn-scripts.py && rm /tmp/vendor-cdn-scripts.py

COPY entrypoint.sh /usr/local/bin/mos-entrypoint
COPY mos-account /usr/local/bin/mos-account
RUN sed -i 's/\r$//' /usr/local/bin/mos-entrypoint /usr/local/bin/mos-account \
    && chmod 0755 /usr/local/bin/mos-entrypoint /usr/local/bin/mos-account

ENTRYPOINT ["/usr/local/bin/mos-entrypoint"]
CMD ["/docker-entrypoint.sh", "python", "./changedetection.py", "-d", "/datastore"]
