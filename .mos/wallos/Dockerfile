# The upstream image, pinned by its multi-architecture index digest
# (Wallos 5.13.0, linux/amd64 and linux/arm64).
FROM bellamy/wallos@sha256:b2d5a5490433c0c6874288c062d684381fafd204d3289b315d8c2a689cfbbcc7

# Wallos asks GitHub for its latest release at every start and every six hours; this package makes that job a no-op.
RUN echo '<?php' > /var/www/html/endpoints/cronjobs/checkforupdates.php \
    && sed -i '/checkforupdates/d' /etc/cron.d/cronjobs

# The interface loads its font from fonts.gstatic.com; serve checksum-pinned copies from the app instead.
COPY vendor-fonts.php /tmp/vendor-fonts.php
RUN php /tmp/vendor-fonts.php && rm /tmp/vendor-fonts.php

COPY mos-account /usr/local/bin/mos-account
COPY mos-account.php /usr/local/lib/mos/account.php
RUN sed -i 's/\r$//' /usr/local/bin/mos-account /usr/local/lib/mos/account.php \
    && chmod 0755 /usr/local/bin/mos-account && chmod 0644 /usr/local/lib/mos/account.php
