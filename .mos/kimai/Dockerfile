# The upstream Apache image, pinned by its multi-architecture index digest
# (Kimai 2.74.0, linux/amd64 and linux/arm64).
FROM kimai/kimai2@sha256:66538f228da652fb14ae5ec4046af76472200acc10c4c1825cf5cba4a3607a2b

COPY entrypoint.sh /usr/local/bin/mos-entrypoint
COPY mos-account /usr/local/bin/mos-account
COPY mos-account.php /usr/local/lib/mos/account.php
RUN sed -i 's/\r$//' /usr/local/bin/mos-entrypoint /usr/local/bin/mos-account /usr/local/lib/mos/account.php \
    && chmod 0755 /usr/local/bin/mos-entrypoint /usr/local/bin/mos-account && chmod 0644 /usr/local/lib/mos/account.php

ENTRYPOINT ["/usr/local/bin/mos-entrypoint"]
CMD ["/entrypoint.sh"]
