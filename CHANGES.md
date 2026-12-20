# What changed in this revision

**Scope (V1.4): Electronic Queue Token only**
- Removed scheduled slots, slot-conflict logic and reservation of a specific unit from the booking API, models and database
  (migration `drop_slot_and_unit_columns_from_booking_tokens_table`). `scheduled_slot` now returns 422.
- No AI feature exists in the backend. The AI chat page and the scheduled-slot option still exist in the Vue front-end → see `docs/FRONTEND_HANDOFF.md`.

**Security**
- `GET /stations/{id}` and `GET /stations/{id}/feedbacks` returned Pending/Rejected stations → now **Verified only** (404 otherwise).
- Feedback can only be submitted for Verified stations.
- Cancel / check-in / expire re-read the token under a row lock → no double processing (race condition).
- No password in client code (`/auth/demo-login` only with `DEMO_MODE=true`); login/register throttling; token expiry; CORS via env; spatial SQL via bindings; LIKE wildcard escaping; admin cannot suspend self.
- Docker: debug and demo are **off** by default (`docker-compose.demo.yml` turns them on for presentations).

**Queue estimation**
- `wait = max(ceil(active tokens / usable units) × AVG_SERVICE_MINUTES, recent operator report)` instead of a fixed +4 minutes per booking.
- **Bug found by running the tests:** `observed_at` was stored with 1-second precision (Laravel drops microseconds), so updates in the same second tied and "latest queue status" could be stale → column is now `timestamptz(6)`, the model keeps microseconds, and an index `(station_id, observed_at DESC)` was added.

**Earlier fixes kept:** importer table/enum fixes, AHP score scale 0–5, Zagazig seeder and defaults, investor nearest-station fix, migration rename, PostgreSQL `.env.example` / `phpunit.xml`, pagination (`?per_page=`), local Vue/Leaflet, expiry command.

**GIS / science**
- `php artisan gis:ahp`: criteria weights, consistency ratio (CR), site ranking and weight-sensitivity analysis, verified against Saaty's reference example.
- `docs/GIS_METHODOLOGY.md`: tool documented; the team-specific inputs are listed as TODO (matrix, sources, screenshots).

**Quality / delivery**
- Tests: 31 → **62** (queue rules, security, spatial search, AHP). All pass on PostGIS; `pint --test` clean and enforced in CI (`.github/workflows/tests.yml`).
- Docs: README, API, ERD, ARCHITECTURE, DEPLOYMENT, TESTING_REPORT, FRONTEND_HANDOFF.

**Upgrade note:** on an existing database run `php artisan migrate` (or `migrate:fresh --seed` on a throw-away DB).
