#!/bin/sh
# Boots the API in one container: migrations, a queue worker and the HTTP server.
set -e

# Render's generated secrets are not in Laravel's "base64:" format: derive a valid, stable key from them.
case "$APP_KEY" in
  base64:*) ;;
  "") echo "APP_KEY is required" >&2; exit 1 ;;
  *) export APP_KEY="$(php -r 'echo "base64:".base64_encode(hash("sha256", getenv("APP_KEY"), true));')" ;;
esac

php artisan config:cache
php artisan route:cache
php artisan migrate --force

# Background worker that turns uploaded PDFs into embeddings.
php artisan queue:work --sleep=2 --tries=1 --timeout=600 &

# Optionally index the public sample documents on first boot (idempotent).
if [ "${RAG_IMPORT_SAMPLES_ON_BOOT:-false}" = "true" ]; then
  php artisan rag:import-samples &
fi

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}" --no-reload
