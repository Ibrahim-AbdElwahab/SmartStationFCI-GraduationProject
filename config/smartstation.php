<?php

return [
    // Demo mode exposes /auth/demo-login and the role-switcher in the UI. NEVER enable in production.
    'demo_mode' => (bool) env('DEMO_MODE', false),

    // Minutes added to / removed from the estimated wait for every booking issued / released.
    'minutes_per_booking' => (int) env('MINUTES_PER_BOOKING', 4),

    // Lifetime of a queue-token booking (minutes) and grace period after a scheduled slot ends.
    'queue_token_ttl_minutes' => (int) env('QUEUE_TOKEN_TTL_MINUTES', 45),
    'slot_grace_minutes' => (int) env('SLOT_GRACE_MINUTES', 15),

    // Default GIS study area.
    'study_area' => env('STUDY_AREA', 'Zagazig, Sharqia, Egypt'),
];
