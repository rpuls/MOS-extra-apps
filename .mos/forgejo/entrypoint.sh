#!/bin/sh
# Forgejo reads mixed-case FORGEJO__section__KEY variables, which a MOS manifest cannot name, so they are set here.
export FORGEJO__security__INSTALL_LOCK=true
export FORGEJO__server__ROOT_URL="$MOS_ROOT_URL"
export FORGEJO__server__DOMAIN="$MOS_DOMAIN"
export FORGEJO__server__DISABLE_SSH=true
export FORGEJO__server__OFFLINE_MODE=true
export FORGEJO__service__DISABLE_REGISTRATION=true
export FORGEJO__service__REQUIRE_SIGNIN_VIEW=true
export FORGEJO__picture__DISABLE_GRAVATAR=true

if [ -n "$MOS_SMTP_HOST" ]; then
  export FORGEJO__mailer__ENABLED=true
  export FORGEJO__mailer__SMTP_ADDR="$MOS_SMTP_HOST"
  export FORGEJO__mailer__SMTP_PORT="$MOS_SMTP_PORT"
  export FORGEJO__mailer__USER="$MOS_SMTP_USERNAME"
  export FORGEJO__mailer__PASSWD="$MOS_SMTP_PASSWORD"
  export FORGEJO__mailer__FROM="$MOS_SMTP_FROM"
  case "$MOS_SMTP_SECURITY" in
    tls) export FORGEJO__mailer__PROTOCOL=smtps ;;
    none) export FORGEJO__mailer__PROTOCOL=smtp ;;
    *) export FORGEJO__mailer__PROTOCOL=smtp+starttls ;;
  esac
else
  export FORGEJO__mailer__ENABLED=false
fi
unset MOS_SMTP_PASSWORD
exec env FORGEJO__cron.update_checker__ENABLED=false /usr/local/bin/docker-entrypoint.sh "$@"
