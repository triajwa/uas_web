# CargoTrace — System Architecture

CargoTrace follows a layered Laravel architecture separating HTTP transport (Web & REST API) from business rules and external integrations.

```mermaid
flowchart LR
    Browser["Browser / Postman Client"] --> Routes["Routes + Middleware (auth, sanctum, role)"]
    Routes --> Controllers["Web & API Controllers + FormRequests + Policies"]
    Controllers --> Services["Service Layer"]
    Services --> ShipmentSvc["ShipmentService"]
    Services --> TrackingSvc["TrackingService"]
    Services --> EtaSvc["EtaService"]
    Services --> ExceptionSvc["ExceptionService"]
    Services --> ExternalSvc["ExternalIntegrationService"]
    Services --> AuditSvc["AuditService & NotificationService"]
    ShipmentSvc --> Eloquent["Eloquent ORM / MySQL 8+"]
    TrackingSvc --> Eloquent
    EtaSvc --> Eloquent
    ExceptionSvc --> Eloquent
    AuditSvc --> Eloquent
    ExternalSvc --> Nominatim["OpenStreetMap Nominatim API"]
    ExternalSvc --> OpenMeteo["Open-Meteo Weather API"]
```

## Layer Responsibilities
1. **Routes & Middleware**: Enforces authentication (`auth`, `auth:sanctum`) and role checks (`EnsureUserHasRole`).
2. **Controllers, FormRequests & Policies**: Handles request validation, policy authorization (`ShipmentPolicy`, `ShipmentExceptionPolicy`), and response formatting without embedding business logic.
3. **Service Layer**:
   - `ShipmentService`: Manages shipment creation, updates, and transition rules inside DB transactions.
   - `TrackingService`: Enforces append-only chronological tracking events and updates shipment state.
   - `EtaService`: Deterministically calculates delay hours, severity, and threshold evaluation.
   - `ExceptionService`: Manages exception lifecycle (`OPEN -> INVESTIGATING -> RESOLVED`).
   - `ExternalIntegrationService`: Wraps Laravel `Http` client with timeouts, retries, and graceful error responses.
