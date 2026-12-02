#!/bin/sh
# Forgejo names mail encryption by protocol, and its mailer is switched on only when MOS has an email relay.
if [ -n "$FORGEJO__mailer__SMTP_ADDR" ]; then
  export FORGEJO__mailer__ENABLED=true
  case "$MOS_SMTP_SECURITY" in
    tls) export FORGEJO__mailer__PROTOCOL=smtps ;;
    none) export FORGEJO__mailer__PROTOCOL=smtp ;;
    *) export FORGEJO__mailer__PROTOCOL=smtp+starttls ;;
  esac
else
  unset FORGEJO__mailer__SMTP_ADDR FORGEJO__mailer__SMTP_PORT FORGEJO__mailer__USER FORGEJO__mailer__PASSWD FORGEJO__mailer__FROM
  export FORGEJO__mailer__ENABLED=false
fi
exec /usr/local/bin/docker-entrypoint.sh "$@"
