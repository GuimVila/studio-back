#!/bin/sh
set -eu
cd "$(dirname "$0")"
file=${STUDIO_ENV:-./production.env}
test -r "$file" || { echo "Cal configurar $file" >&2; exit 1; }
for var in APP_KEY REVERB_APP_KEY REVERB_APP_SECRET MAIL_FROM_ADDRESS; do
  grep -Eq "^${var}=.+$" "$file" || { echo "Falta $var" >&2; exit 1; }
done
if grep -q '^MAIL_MAILER=resend$' "$file"; then
  grep -Eq '^RESEND_API_KEY=.+$' "$file" || { echo "Falta RESEND_API_KEY" >&2; exit 1; }
fi
docker compose --env-file "$file" config --quiet
