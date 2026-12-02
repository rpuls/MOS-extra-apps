# The upstream image, pinned by its multi-architecture index digest
# (FreshRSS 1.31.0, linux/amd64, linux/arm64 and linux/arm/v7).
FROM freshrss/freshrss@sha256:31b0acfcb8e11600aa6ce697ff8d9d7ea620c85d766e5e764f487b433d20d066

COPY mos-account /usr/local/bin/mos-account
COPY mos-account.php /usr/local/lib/mos/account.php
RUN sed -i 's/\r$//' /usr/local/bin/mos-account /usr/local/lib/mos/account.php \
    && chmod 0755 /usr/local/bin/mos-account && chmod 0644 /usr/local/lib/mos/account.php
