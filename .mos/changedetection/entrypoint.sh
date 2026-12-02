#!/bin/sh
# A fresh changedetection.io adds example watches and fetches them at once, so the first start creates an empty
# datastore instead. The server then runs under this loop, which mos-account pauses to write the owner's password.
cd /app
if [ ! -f /datastore/changedetection.json ]; then
  python -c 'from changedetectionio import store, get_version; store.ChangeDetectionStore(datastore_path="/datastore", include_default_watches=False, version_tag=get_version())' >/dev/null 2>&1
fi
trap 'kill "$server" 2>/dev/null; wait "$server"; exit 0' TERM INT
while true; do
  while [ -f /tmp/mos-hold ]; do sleep 1; done
  "$@" &
  server=$!
  echo "$server" > /tmp/changedetection.pid
  wait "$server"
  sleep 1
done
