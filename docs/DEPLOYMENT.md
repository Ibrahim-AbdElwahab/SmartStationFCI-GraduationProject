# Deployment guide

## 1. Presentation / demo (one command)
```bash
docker compose -f docker-compose.yml -f docker-compose.demo.yml up --build
# http://localhost:8000/app   (API playground: /demo)
```
Demo mode enables passwordless demo login, the role switcher, `/demo` and `APP_DEBUG`. Never use it on a public server.

## 2. Production checklist
1. Environment (`.env` or container variables)
   ```
   APP_ENV=production
   APP_DEBUG=false
   DEMO_MODE=false
   APP_URL=https://your-domain
   CORS_ALLOWED_ORIGINS=https://your-domain
   DB_PASSWORD=<strong password>
   ```
2. `docker compose up -d --build` (debug/demo are OFF by default in `docker-compose.yml`).
3. **Replace the seeded demo accounts** (`*@smartstation.eg`, password `password123`) — create real accounts and delete the demo users, or at minimum change their passwords.
4. Put the app behind HTTPS (reverse proxy such as Nginx/Caddy/Traefik); the compose file binds PostgreSQL to `127.0.0.1` only.
5. The container runs the scheduler loop (`schedule:run` every minute). Without Docker add a cron entry:
   `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1`
6. Back up the `pgdata` volume (`pg_dump smartstation`).

## 3. Manual installation (no Docker)
Requirements: PHP ≥ 8.2 with `pdo_pgsql`, Composer, PostgreSQL ≥ 14 with PostGIS.
```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env && php artisan key:generate
createdb smartstation && psql smartstation -c "CREATE EXTENSION IF NOT EXISTS postgis;"
php artisan migrate --force --seed
php artisan config:cache && php artisan route:cache
```

## 4. Upgrading an existing database
Run `php artisan migrate`. Two migrations were added for the queue-token scope and queue precision:
`drop_slot_and_unit_columns_from_booking_tokens_table` (removes `unit_id`, `slot_start_at`, `slot_end_at`) and
`increase_queue_status_timestamp_precision`. On a throw-away database `php artisan migrate:fresh --seed` is simplest.
