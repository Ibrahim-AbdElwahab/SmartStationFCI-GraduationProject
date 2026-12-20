# Testing report

**Result: 62 tests, 173 assertions — all passing** (PHPUnit 11 on PHP 8.3, PostgreSQL 16 + PostGIS 3, `php artisan test`, ~4 s).
Code style: `vendor/bin/pint --test` — clean (enforced in CI).

## How to reproduce
```bash
createdb smartstation_test && psql smartstation_test -c "CREATE EXTENSION IF NOT EXISTS postgis;"
php artisan test            # or: vendor/bin/phpunit --testdox
vendor/bin/pint --test
```
Tests use `RefreshDatabase` on the dedicated `smartstation_test` database (see `phpunit.xml`). CI runs the same on every push (`.github/workflows/tests.yml`).

## Manual / system checks (executed on a real PostGIS database)
| Check | Result |
|---|---|
| `php artisan migrate:fresh --seed` | all migrations + seed OK |
| `gis:import stations` / `gis:import-candidates` | 7 stations with units/services/queue, 11 ranked candidate sites; re-running does not duplicate |
| Live API smoke test (`artisan serve`): ping, spatial search with pagination, login, take token, station details, investor GeoJSON, `/app`, `/` redirect, `/demo` | all as expected |
| **Concurrency test:** 10 drivers take a token at the same moment, station `queue_capacity = 3` (server with 10 PHP workers) | **3 × HTTP 201, 7 × HTTP 409; exactly 3 active tokens in the database** (row lock works) |
| `schedule:list` | `bookings:expire` registered, every minute |

## Coverage by area
| Area | Tests |
|---|---|
| Full multi-role workflow (register → search → create/verify station → queue report → token → check-in → feedback → analytics → GIS) | `SmartStationApiTest` |
| Electronic queue token rules, queue estimation, expiry | `BookingRulesTest` |
| Authentication, authorization, security, validation | `SecurityAndAuthTest` |
| PostGIS search: distance order, radius, invalid coordinates, stored point | `SpatialSearchTest` |
| GIS import idempotency, investor preview, filters, analytics, AHP command | `GisAndImportTest` |
| Haversine, queue categories, AHP maths (Saaty reference example) | `Unit/*` |

## Not covered (be honest in the defence)
* The Vue front-end has no automated tests (component / end-to-end).
* The concurrency test above was run manually, not inside PHPUnit (PHPUnit runs requests sequentially).
* No load/performance testing.

## All test cases
```
Ahp (Tests\Unit\Ahp)
 ✔ Perfectly consistent matrix has zero cr and exact weights
 ✔ Saaty three criteria example
 ✔ Inconsistent matrix is flagged
 ✔ Invalid matrices are rejected
 ✔ Non positive comparison is rejected
 ✔ Ranking orders sites by weighted score
 ✔ Sensitivity detects rank changes
Booking Rules (Tests\Feature\BookingRules)
 ✔ Token is issued with code and expiry
 ✔ Booking mode is optional and defaults to queue token
 ✔ Scheduled slots are not supported
 ✔ A specific unit cannot be reserved
 ✔ Cannot take token at unverified station
 ✔ Cannot take token at station without queue support
 ✔ Cannot take token when every unit is out of service
 ✔ Driver cannot hold two active tokens at same station
 ✔ Token is rejected when station queue is full
 ✔ Driver can retake a token after cancelling
 ✔ Driver cannot cancel someone elses token
 ✔ Admin role cannot take driver tokens
 ✔ Finished token cannot change status again
 ✔ Operator cannot update a token of another operators station
 ✔ Estimated wait grows with tickets and shrinks when released
 ✔ More units divide the estimated wait
 ✔ Recent manual operator report is a lower bound
 ✔ Latest queue status is ordered even within the same second
 ✔ Expire command releases overdue tokens only
 ✔ Expire command does not touch finished tokens
Geo (Tests\Unit\Geo)
 ✔ Distance to same point is zero
 ✔ One degree of latitude is about 111 km
 ✔ Distance is symmetric
Gis And Import (Tests\Feature\GisAndImport)
 ✔ Candidate import is ranked typed and idempotent
 ✔ Station import creates units services and queue with valid values
 ✔ Public investor preview returns nearest station distance
 ✔ Investor type filter only returns requested type
 ✔ Gis min score filter uses the 0 to 5 scale
 ✔ Analytics counts candidate types
 ✔ Ahp command reports weights cr and sensitivity
 ✔ Ahp command fails on a missing file
Queue Service (Tests\Unit\QueueService)
 ✔ Category thresholds
Security And Auth (Tests\Feature\SecurityAndAuth)
 ✔ Protected routes require authentication
 ✔ Register cannot create admin or investor accounts
 ✔ Wrong password is rejected
 ✔ Suspended user cannot login or use existing token
 ✔ Demo login is disabled by default
 ✔ Demo login works only in demo mode and only for demo accounts
 ✔ Operator cannot modify another operators station
 ✔ Admin cannot suspend own account
 ✔ Station list can be paginated
 ✔ Search term with sql wildcards does not break the query
 ✔ Public station details hide unverified stations
 ✔ Public feedback list hides unverified stations
 ✔ Feedback cannot be submitted for unverified stations
 ✔ Unverified stations never appear in public search
 ✔ Registration validates input
 ✔ Duplicate email is rejected
Smart Station Api (Tests\Feature\SmartStationApi)
 ✔ Full smart station backend workflow
Spatial Search (Tests\Feature\SpatialSearch)
 ✔ Results are sorted by distance and carry distance km
 ✔ Radius filters out far stations
 ✔ Invalid coordinates are rejected
 ✔ Type filter
 ✔ Station creation rejects invalid coordinates
 ✔ Created station is stored at the given point
```
