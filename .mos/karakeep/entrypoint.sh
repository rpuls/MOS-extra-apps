#!/bin/sh
# Karakeep turns AI on only when it has an API key, and a local AI service may need none.
if [ -n "$OPENAI_BASE_URL" ] && [ -z "$OPENAI_API_KEY" ]; then
  export OPENAI_API_KEY=unused
fi
exec /init "$@"
