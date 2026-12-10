# Hermes Agent v1.0.0, pinned by its multi-architecture index digest (linux/amd64 and linux/arm64).
FROM nousresearch/hermes-agent@sha256:0e964bd756f03328d591d12e5457259fdc494f014defc800dfe36798f9d392a8

COPY mos-start /usr/local/bin/mos-start
COPY mos-config.py /usr/local/bin/mos-config.py
RUN sed -i 's/\r$//' /usr/local/bin/mos-start /usr/local/bin/mos-config.py \
    && chmod 0755 /usr/local/bin/mos-start

ENV API_SERVER_ENABLED=true \
    API_SERVER_HOST=0.0.0.0 \
    API_SERVER_PORT=8642 \
    HERMES_DISABLE_LAZY_INSTALLS=1

ENTRYPOINT ["/usr/local/bin/mos-start"]
CMD ["gateway", "run"]
