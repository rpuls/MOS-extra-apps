# The LinuxServer.io Grocy image, pinned by its multi-architecture index digest
# (Grocy v4.7.1, build ls353, linux/amd64 and linux/arm64).
FROM lscr.io/linuxserver/grocy@sha256:51e27435a92331529979c9eedd0527a781ee0adec92df462d2b856a49c383c3d

COPY mos-account /usr/local/bin/mos-account
COPY mos-account.php /usr/local/lib/mos-account.php
RUN sed -i 's/\r$//' /usr/local/bin/mos-account /usr/local/lib/mos-account.php \
    && chmod 0755 /usr/local/bin/mos-account \
    && chmod 0644 /usr/local/lib/mos-account.php
