#!/bin/sh
# Kimai takes mail settings as one DSN, so it is assembled here from the MOS relay, and only when one is set.
if [ -n "$MOS_SMTP_HOST" ]; then
  MAILER_URL=$(php -r '
    $user = (string) getenv("MOS_SMTP_USERNAME");
    $auth = $user === "" ? "" : rawurlencode($user) . ":" . rawurlencode((string) getenv("MOS_SMTP_PASSWORD")) . "@";
    echo getenv("MOS_SMTP_SECURITY") === "tls" ? "smtps" : "smtp", "://", $auth, getenv("MOS_SMTP_HOST"), ":", getenv("MOS_SMTP_PORT");')
  export MAILER_URL
  [ -n "$MOS_SMTP_FROM" ] && export MAILER_FROM="$MOS_SMTP_FROM"
fi
unset MOS_SMTP_PASSWORD
exec docker-php-entrypoint "$@"
