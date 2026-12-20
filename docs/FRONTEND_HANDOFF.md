# Front-end hand-off (what the API now expects)

The backend follows the project scope: **Electronic Queue Token only, no AI, no scheduled slots, no reservation of a specific unit.**
`resources/views/app.blade.php` was NOT changed by the backend work, so these items remain on the front-end side:

## Must change (scope)
1. **Remove the AI assistant**: the "المساعد الذكي" tab in the navbar and footer, the AI chat page, and its scripted replies (`askAi` / related state).
2. **Booking form**: remove the `scheduled_slot` option (the select that offers it) and any date/time fields. Send only
   `POST /api/v1/bookings` with `{ "station_id": "<uuid>" }` (`booking_mode` is optional and must be `queue_token`).
   `scheduled_slot` now returns **422**.
3. Do not send `unit_id`, `slot_start_at`, `slot_end_at` — they no longer exist (the API ignores/doesn't return them).
4. Station cards should show **when the queue was last updated**: use `latest_queue_status.observed_at` and warn when it is old.

## New API behaviour to handle
| Situation | Response |
|---|---|
| Station not verified (public details / reviews) | 404 |
| Queue full | 409 `The station queue is full…` |
| Already holding a token at that station | 409 |
| Station without token support / all units out of service | 422 |
| Token already finished (cancel / check-in twice) | 422 |
| Too many logins | 429 |
| Expired API token | 401 → send the user back to login |
| List endpoints | accept `?per_page=N` (max 100) and then return `meta` |

## Login
With `DEMO_MODE=false` (default in Docker/production) the UI shows a real e-mail/password box; with `DEMO_MODE=true` the demo role buttons use `/auth/demo-login`.
