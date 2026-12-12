#!/bin/sh
# The application container's start (AS-025). With a command (`docker compose run app php artisan migrate --force`, the
# launcher's one-off runs) it runs that command; without one it builds the caches from the environment compose gives
# (the launcher's env file) and starts the server. The migrations and the seed are the launcher's (B-LAUNCH-6).
set -e
cd /app
if [ "$#" -gt 0 ]; then
  exec "$@"
fi
php artisan optimize
exec php artisan serve --host=0.0.0.0 --port=8000 --no-reload
