#!/bin/sh
set -e

[ -f .env ] || cp .env.example .env
grep -q '^APP_KEY=base64' .env || php artisan key:generate --force --no-interaction

# wait for PostGIS
until php -r 'new PDO("pgsql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD"));' >/dev/null 2>&1; do
  echo "Waiting for database..."; sleep 2
done

php artisan migrate --force

# seed the Zagazig demo data once (users + stations + 11 AHP candidate sites)
USERS=$(php -r '$p=new PDO("pgsql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); echo $p->query("select count(*) from users")->fetchColumn();')
if [ "$USERS" = "0" ]; then
  php artisan db:seed --force
fi

# scheduler (bookings:expire every minute) in the background, then the web server
(while true; do php artisan schedule:run --no-interaction >/dev/null 2>&1; sleep 60; done) &
exec php artisan serve --host=0.0.0.0 --port=8000
