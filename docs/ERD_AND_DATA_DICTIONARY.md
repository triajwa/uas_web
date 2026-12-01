# CargoTrace — ERD & Data Dictionary

## Entity-Relationship Diagram

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : "owns (customer_id)"
    USERS ||--o{ SHIPMENTS : "creates (created_by)"
    CARRIERS ||--o{ SHIPMENTS : "carries"
    LOCATIONS ||--o{ SHIPMENTS : "origin"
    LOCATIONS ||--o{ SHIPMENTS : "destination"
    SHIPMENTS ||--o{ SHIPMENT_ITEMS : "contains"
    SHIPMENTS ||--o{ TRACKING_EVENTS : "logs"
    LOCATIONS ||--o{ TRACKING_EVENTS : "checkpoint"
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : "experiences"
    USERS ||--o{ NOTIFICATIONS : "receives"
    SHIPMENTS ||--o{ NOTIFICATIONS : "triggers"
    USERS ||--o{ AUDIT_LOGS : "performs"

    USERS {
        bigint id PK
        string name
        string email UK
        string role "admin|operator|customer"
        string phone
        string company_name
        boolean is_active
    }
    CARRIERS {
        bigint id PK
        string name
        string code UK
        string mode "SEA|AIR|LAND|MULTIMODAL"
        boolean is_active
    }
    LOCATIONS {
        bigint id PK
        string name
        string code UK
        string city
        string country
        string type "PORT|AIRPORT|HUB|WAREHOUSE"
        decimal latitude
        decimal longitude
    }
    SHIPMENTS {
        bigint id PK
        string shipment_number UK
        bigint customer_id FK
        bigint carrier_id FK
        bigint origin_location_id FK
        bigint destination_location_id FK
        string current_status
        boolean is_delayed
        decimal delay_hours
        string delay_severity
    }
```

## Data Dictionary

| Table | Purpose | Key Relationships & Constraints |
|---|---|---|
| `users` | Stores platform accounts and RBAC roles (`admin`, `operator`, `customer`). | Unique `email`, indexed `role`. `hasMany` shipments, notifications, audit_logs. |
| `carriers` | Logistics carriers (Sea, Air, Land, Multimodal). | Unique `code`. `hasMany` shipments. |
| `locations` | Ports, airports, hubs, and warehouses with coordinates. | Unique `code`, composite index on `(country, city)`. |
| `shipments` | Core shipment records, schedule timestamps, and ETA delay evaluation. | Unique `shipment_number`, FKs to `users`, `carriers`, `locations` (`restrictOnDelete`). |
| `shipment_items` | Cargo line items belonging to a shipment. | FK `shipment_id` (`cascadeOnDelete`). |
| `tracking_events` | Append-only chronological history of shipment milestones. | FK `shipment_id` (`cascadeOnDelete`), indexed `(shipment_id, occurred_at)`. |
| `shipment_exceptions` | Operational exceptions (`CUSTOMS_HOLD`, `WEATHER_DELAY`, etc.) and resolution tracking. | FK `shipment_id` (`cascadeOnDelete`), indexed `(shipment_id, status)`. |
| `notifications` | In-app alerts for customers regarding status updates, delays, and exceptions. | FK `user_id`, nullable FK `shipment_id`. |
| `audit_logs` | Immutable audit trail of actor, action, entity, and JSON diff values. | Nullable FK `user_id`, indexed `(entity_type, entity_id)`. |
| `system_settings` | Key-value configuration (e.g. `delay_threshold_hours`). | Unique `key`. |
