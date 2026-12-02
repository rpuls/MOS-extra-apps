#!/bin/sh
# Homebox's registration switch also blocks the first user, so it stays open only until mos-account has created
# the owner (behind MOS's "being set up" page), and mos-account then stops the server for this loop to restart it closed.
trap 'kill "$server" 2>/dev/null; wait "$server"; exit 0' TERM INT
while true; do
  if [ -f /data/.mos-owner ]; then
    export HBOX_OPTIONS_ALLOW_REGISTRATION=false
  else
    export HBOX_OPTIONS_ALLOW_REGISTRATION=true
  fi
  /app/api "$@" &
  server=$!
  echo "$server" > /tmp/homebox.pid
  wait "$server"
  sleep 1
done
