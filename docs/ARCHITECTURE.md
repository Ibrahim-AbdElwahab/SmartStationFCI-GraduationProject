# System architecture

```mermaid
flowchart LR
    subgraph Clients
        D[Driver] --> UI
        O[Station Operator] --> UI
        I[Investor] --> UI
        A[System Admin] --> UI
        UI[Vue 3 SPA<br/>Leaflet map · RTL Arabic UI]
    end

    UI -- "HTTPS · JSON · Bearer token" --> API

    subgraph Backend["Laravel 12 backend"]
        API[REST API /api/v1<br/>Sanctum + role middleware<br/>throttling · validation]
        SVC[QueueService<br/>Geo · Ahp helpers]
        CMD[Artisan commands<br/>gis:import · gis:import-candidates<br/>gis:ahp · bookings:expire]
        SCH[Scheduler<br/>every minute]
        API --> SVC
        SCH --> CMD
        CMD --> SVC
    end

    SVC --> DB[(PostgreSQL 16 + PostGIS<br/>geography points · GiST indexes)]
    API --> DB
    GEO[GeoJSON files<br/>AHP candidate sites<br/>existing stations] --> CMD
```

## Booking flow (electronic queue token)

```mermaid
sequenceDiagram
    participant Dr as Driver
    participant API as API
    participant DB as PostgreSQL
    participant Op as Operator
    Dr->>API: POST /bookings {station_id}
    API->>DB: BEGIN; lock station row
    API->>DB: verified? supports tokens? units usable? already queued? capacity?
    API->>DB: insert token (Confirmed, expires_at = now + TTL)
    API->>DB: insert queue snapshot (tickets / units × service time)
    API->>DB: COMMIT
    API-->>Dr: 201 token_code SS-XXXXXX
    Op->>API: PATCH /bookings/{id}/status Checked_In
    API->>DB: BEGIN; lock token; must be Pending/Confirmed
    API->>DB: update status + new queue snapshot; COMMIT
    Note over API,DB: bookings:expire (every minute) expires unused tokens the same way
```

## Roles and access

| Layer | Rule |
|---|---|
| Public | search / details of **Verified** stations, reviews of Verified stations, investor preview |
| `auth:sanctum` | token expires after `SANCTUM_TOKEN_EXPIRATION` min; suspended accounts get 403 |
| `role:Driver` | tokens, own bookings, feedback |
| `role:Station_Operator,System_Admin` | own stations / units / services / queue / tokens / feedback replies (ownership checked) |
| `role:Investor,Station_Operator,System_Admin` | GIS sites, analytics |
| `role:System_Admin` | verification, users, GIS sites, all bookings |
