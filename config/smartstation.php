<?php

return [
    // Demo mode exposes /auth/demo-login and the role-switcher in the UI. NEVER enable in production.
    'demo_mode' => (bool) env('DEMO_MODE', false),

    // Queue estimation: wait = ceil(active tickets / available units) * average service time (minutes).
    'avg_service_minutes' => (int) env('AVG_SERVICE_MINUTES', 15),

    // An operator's manual queue report counts as a lower bound of the wait for this many minutes.
    'manual_report_ttl_minutes' => (int) env('MANUAL_REPORT_TTL_MINUTES', 30),

    // Lifetime of a queue token (minutes). Unused tokens are expired by `bookings:expire`.
    'queue_token_ttl_minutes' => (int) env('QUEUE_TOKEN_TTL_MINUTES', 45),

    // Default GIS study area.
    'study_area' => env('STUDY_AREA', 'Zagazig, Sharqia, Egypt'),
];
