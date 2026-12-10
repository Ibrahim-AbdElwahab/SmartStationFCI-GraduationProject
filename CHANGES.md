# What changed in this revision

**Bugs fixed**
- `gis:import` wrote to a non-existent `services` table → now `station_services`; unit categories/status values now match the API (`CNG_Pump`, `Occupied`); queue categories unified (`Empty/Low/Medium/Crowded`).
- AHP score scale unified to **0–5** (API validation, `min_score` filter, seeder).
- `recommended_station_type` / `station_type` now filled by the importers → analytics and type filters are correct.
- Seeder, defaults and tests moved from “New Administrative Capital” to **Zagazig** (real candidate sites are imported by the seeder).
- `/investor/candidate-sites`: nearest-station distance was always empty (coordinates were never selected) → fixed; moved from a route closure to `InvestorController`.
- Migration renamed (`…add_zagazig_columns_to_gis_candidate_sites_table`), MySQL-only `->after()` removed. **Run `php artisan migrate:fresh --seed` on existing databases.**
- `.env.example` and `phpunit.xml` now use PostgreSQL/PostGIS (was SQLite / undefined).

**Booking logic**: transaction + row lock, queue-capacity check, slot-overlap check, unique token generation, status-transition guard, auto-expiry command (`bookings:expire`, scheduled every minute), `QueueService` replaces the schema-guessing helper. Only Drivers can create bookings/feedback (admins use `/admin/*`).

**Security**: no password in client code (passwordless `/auth/demo-login`, only when `DEMO_MODE=true`), real login/logout UI when demo mode is off, throttling on login/register, token expiry, CORS via env, SQL bindings for spatial queries, LIKE-wildcard escaping, admin can’t suspend self, API playground `/demo` only in demo mode.

**Quality/Delivery**: pagination (`?per_page=`), Vue/Leaflet vendored locally, 5 new test files, README, ERD, API docs, GIS methodology template, Dockerfile + docker-compose, GitHub Actions CI.
