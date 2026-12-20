# Smart Station REST API — v1

Base URL: `/api/v1` · Format: JSON · Auth: `Authorization: Bearer <token>` (Laravel Sanctum).
All responses have `success` and `message`. List endpoints also return `count` and `data`;
add `?per_page=N` (max 100) to any list endpoint to paginate (a `meta` block is added).

Errors: `401` unauthenticated · `403` wrong role / suspended / not your resource · `404` not found ·
`409` conflict (duplicate token, queue full) · `422` validation error · `429` rate limited.

## Public
| Method | Path | Notes |
|---|---|---|
| GET | `/ping` | health check |
| POST | `/auth/register` | `full_name, email, phone?, password(min 8), role: Driver\|Station_Operator` — 5 req/min |
| POST | `/auth/login` | `email, password` — 10 req/min |
| POST | `/auth/demo-login` | `email` of a `@smartstation.eg` demo account. **404 unless `DEMO_MODE=true`** |
| GET | `/stations` | filters: `lat,lng,radius(km, default 15), type(EV\|CNG\|Hybrid), connector, supports_booking, available_only, search, per_page`. With `lat/lng` each row has `distance_km` and results are sorted by distance. Only **Verified** stations. |
| GET | `/stations/{id}` | **Verified stations only** (404 otherwise) — station details, units, services, latest queue, last 10 reviews |
| GET | `/stations/{id}/feedbacks` | Verified stations only (404 otherwise) — reviews + `average_rating` |
| GET | `/investor/candidate-sites?type=ALL\|EV\|CNG\|Hybrid` | GeoJSON `FeatureCollection` of ranked candidate sites + nearest verified station and its distance (km) |

## Any authenticated user
| Method | Path |
|---|---|
| GET | `/auth/me` |
| POST | `/auth/logout` |

## Driver (`role:Driver`)
| Method | Path | Notes |
|---|---|---|
| POST | `/bookings` | Take an **electronic queue token**: `station_id` (`booking_mode` optional, only `queue_token` is accepted). Rules: station must be Verified, support queue tokens and have at least one usable unit · one active token per driver per station (409) · rejected with 409 when active tokens ≥ `queue_capacity`. Runs in a transaction with a row lock (verified with 10 simultaneous requests for 3 places: 3×201, 7×409). There are no time slots and no reservation of a specific charger/pump. |
| GET | `/bookings/my` | |
| PATCH | `/bookings/{id}/cancel` | only own `Pending/Confirmed` bookings |
| POST | `/feedbacks` | `station_id, category: Rating\|Complaint\|Suggestion, rating(1-5; required for Rating), comment_text` |
| GET | `/feedbacks/my` | |

## Station operator (`role:Station_Operator,System_Admin`) — only for stations they own (admin: all)
| Method | Path |
|---|---|
| GET | `/operator/stations` |
| POST | `/stations` — creates a **Pending** station (admin-created stations are auto-Verified); optional nested `units[]`, `services[]` |
| PUT | `/stations/{id}` |
| POST | `/stations/{id}/units` · PATCH `/units/{id}/status` (`Available\|Occupied\|Unavailable\|Unknown`) |
| POST | `/stations/{id}/services` · PATCH `/services/{id}` |
| POST | `/stations/{id}/queue-status` — `queue_category: Empty\|Low\|Medium\|Crowded\|Unknown`, `estimated_wait_mins` |
| GET | `/operator/stations/{id}/bookings` |
| PATCH | `/bookings/{id}/status` — `Checked_In\|No_Show\|Expired\|Cancelled`; only from `Pending/Confirmed` (otherwise 422) |
| GET | `/operator/feedbacks` · POST `/feedbacks/{id}/respond` (`response_text`, `ticket_status?`) |

## Investor / Operator / Admin
| Method | Path | Notes |
|---|---|---|
| GET | `/gis-sites` | `study_area, station_type, min_score (0-5), per_page` |
| GET | `/analytics/summary` | station counts, GIS opportunities, booking demand |

## System admin (`role:System_Admin`)
| Method | Path |
|---|---|
| GET | `/admin/stations` · `/admin/stations/pending` |
| PATCH | `/admin/stations/{id}/verify` — `verification_status: Verified\|Rejected\|Inactive` |
| POST | `/admin/gis-sites` — `site_name, latitude, longitude, ahp_suitability_score(0-5), analysis_date, recommended_station_type?, corridor?, land_score?, …` |
| GET | `/admin/bookings` · `/admin/users` |
| PATCH | `/admin/users/{id}/status` — `Active\|Suspended` (an admin cannot change their own status) |

## Queue estimation
Each queue snapshot (`queue_statuses`) is recalculated whenever a token is issued, cancelled, checked-in or expired:

```
wait = max( ceil(active tokens / usable units) * AVG_SERVICE_MINUTES ,  recent operator report )
```
* *usable units* = units not `Unavailable` (minimum 1); *active tokens* = `Pending/Confirmed` and not past `expires_at`.
* A manual report by the operator (`source_type = operator_manual`) is a **lower bound** for `MANUAL_REPORT_TTL_MINUTES` (default 30) — it captures cars waiting without an electronic token.
* Category: `0 → Empty`, `≤7 → Low`, `≤15 → Medium`, `>15 → Crowded`.
* Every snapshot has `observed_at` (microsecond precision) so clients can show **when** the queue was last updated and warn about stale data.
* `php artisan bookings:expire` (scheduled every minute) expires overdue tokens (`QUEUE_TOKEN_TTL_MINUTES`, default 45) and releases their place.
