# The LinuxServer.io BookStack image, pinned by its multi-architecture index digest
# (BookStack v26.09.3, build ls302, linux/amd64 and linux/arm64).
FROM lscr.io/linuxserver/bookstack@sha256:b78cfdc9035b4edc0195901fdf655591ddfce7245ebd5e282af5fdbef2fe1220

COPY mos-account /usr/local/bin/mos-account
COPY mos-account.php /usr/local/lib/mos-account.php
# The image waits only 30 s for the database before migrating; a first MariaDB start can take longer.
RUN sed -i 's/\r$//' /usr/local/bin/mos-account /usr/local/lib/mos-account.php \
    && chmod 0755 /usr/local/bin/mos-account \
    && chmod 0644 /usr/local/lib/mos-account.php \
    && grep -q 'END=$((SECONDS + 30))' /etc/s6-overlay/s6-rc.d/init-bookstack-config/run \
    && sed -i 's/END=$((SECONDS + 30))/END=$((SECONDS + 300))/' /etc/s6-overlay/s6-rc.d/init-bookstack-config/run
