#!/bin/sh
# Mealie names mail encryption TLS (STARTTLS), SSL (implicit TLS) or NONE.
case "$MOS_SMTP_SECURITY" in
  tls) export SMTP_AUTH_STRATEGY=SSL ;;
  none) export SMTP_AUTH_STRATEGY=NONE ;;
  *) export SMTP_AUTH_STRATEGY=TLS ;;
esac
exec /app/run.sh "$@"
