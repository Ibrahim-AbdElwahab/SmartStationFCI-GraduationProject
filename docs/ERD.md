# Database schema (PostgreSQL + PostGIS)

```mermaid
erDiagram
    users ||--o{ stations : "operator_id"
    users ||--o{ stations : "verified_by_admin_id"
    users ||--o{ booking_tokens : "user_id"
    users ||--o{ feedbacks : "user_id"
    users ||--o{ feedback_responses : "operator_id"
    users ||--o{ queue_statuses : "reported_by_user_id"
    gis_candidate_sites ||--o{ stations : "candidate_site_id"
    stations ||--o{ charger_pumps : "station_id"
    stations ||--o{ station_services : "station_id"
    stations ||--o{ queue_statuses : "station_id"
    stations ||--o{ booking_tokens : "station_id"
    stations ||--o{ feedbacks : "station_id"
    charger_pumps ||--o{ booking_tokens : "unit_id"
    feedbacks ||--o{ feedback_responses : "feedback_id"

    users {
        uuid user_id PK
        string full_name
        string email UK
        string phone
        string role "Driver|Station_Operator|Investor|System_Admin"
        string account_status "Active|Suspended"
    }
    stations {
        uuid station_id PK
        uuid operator_id FK
        uuid verified_by_admin_id FK
        uuid candidate_site_id FK
        string name
        string station_type "EV|CNG|Hybrid"
        geography location "Point 4326 (GiST)"
        jsonb opening_hours
        boolean supports_booking
        int queue_capacity
        string verification_status "Pending|Verified|Rejected|Inactive"
    }
    charger_pumps {
        uuid unit_id PK
        uuid station_id FK
        string unit_category "EV_Charger|CNG_Pump"
        string connector_or_nozzle_type
        decimal power_kw_or_pressure_bar
        string availability_status "Available|Occupied|Unavailable|Unknown"
    }
    queue_statuses {
        uuid queue_status_id PK
        uuid station_id FK
        string queue_category "Empty|Low|Medium|Crowded|Unknown"
        int estimated_wait_mins
        string source_type "operator_manual|telemetry|booking_system|test_import"
        timestamptz observed_at
    }
    booking_tokens {
        uuid booking_id PK
        uuid user_id FK
        uuid station_id FK
        uuid unit_id FK
        string booking_mode "scheduled_slot|queue_token"
        string token_code UK
        timestamptz slot_start_at
        timestamptz slot_end_at
        timestamptz expires_at
        string status "Pending|Confirmed|Checked_In|No_Show|Expired|Cancelled"
    }
    gis_candidate_sites {
        uuid site_id PK
        int source_fid UK
        string site_name
        string station_type "EV|CNG|Hybrid"
        string recommended_station_type
        string corridor
        decimal ahp_suitability_score "0-5"
        decimal solar_irradiance "solar score"
        decimal land_score "0-5"
        int coverage_gap_rank
        geography geom "Point 4326 (GiST)"
    }
    feedbacks {
        uuid feedback_id PK
        uuid user_id FK
        uuid station_id FK
        string category "Rating|Complaint|Suggestion"
        int rating "1-5"
        string ticket_status "Received|Under_Review|Resolved|Closed"
    }
    feedback_responses {
        uuid response_id PK
        uuid feedback_id FK
        uuid operator_id FK
        text response_text
    }
    station_services {
        uuid service_id PK
        uuid station_id FK
        string service_type
        boolean is_available
    }
```
