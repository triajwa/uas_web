# CargoTrace — Global Shipment Visibility & Tracking Platform

CargoTrace is a Laravel-based **Global Shipment Visibility & Tracking Platform** built for Web Programming 2 (UAS Final Project). It centralizes shipment lifecycle management, chronological tracking timelines, interactive route mapping, deterministic ETA/delay evaluation, exception handling, role-based access control, and a Sanctum-authenticated REST API.

## Problem Statement
Logistics operators and customers often face fragmented shipment updates, lack of centralized delay/exception visibility, and unvalidated status changes. CargoTrace solves this by enforcing backend business rules, preserving an append-only tracking history, and providing real-time operational dashboards.

## Key Features
- **Role-Based Access Control (RBAC)**:
  - `admin`: Manage users & roles, carriers, locations, audit logs, and configurable delay threshold settings.
  - `operator`: Create/update shipments, record tracking events, and manage/resolve shipment exceptions.
  - `customer`: View only their own shipments, timelines, route maps, ETA evaluations, and notifications.
- **Shipment Lifecycle & Validation**: Enforces valid state transitions (`CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED` and `CANCELLED`). Terminal statuses (`DELIVERED`, `CANCELLED`) are locked against invalid reverts.
- **Historical Tracking Timeline**: Append-only `tracking_events` with chronological timestamp validation and coordinate storage.
- **Deterministic ETA & Delay Engine (`EtaService`)**: Compares `estimated_arrival_at` (or `actual_delivery_at`) against `expected_arrival_at` using a configurable threshold (default: `12` hours) and classifies severity (`0–6h: LOW`, `>6–24h: MEDIUM`, `>24h: HIGH`) with an explicit explanation.
- **Exception Management**: Supports `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, and `DOCUMENTATION_ISSUE` with `OPEN -> INVESTIGATING -> RESOLVED` workflow.
- **Interactive Map & External APIs**:
  - **Leaflet.js + OpenStreetMap** route map with origin, destination, and tracking checkpoint markers.
  - **OpenStreetMap Nominatim** geocoding integration for facility coordinates.
  - **Open-Meteo** weather telemetry integration (informational only) with timeout/error/empty-response handling.
- **Dashboard & Search**: Live database KPIs, Chart.js visualizations, multi-criteria filtering, sorting, and server-side pagination.
- **Audit Logs & In-App Notifications**: Tracks critical mutations and notifies customers on status updates, delays, and exceptions.

## Tech Stack
- **Backend**: PHP 8.4+, Laravel 13, Laravel Sanctum, Laravel HTTP Client
- **Database**: MySQL 8+ (production) / SQLite (local development & automated testing)
- **Frontend**: Blade Templates, Tailwind CSS, Vanilla JavaScript + Fetch API, Leaflet.js, Chart.js
- **Testing**: PHPUnit 12

## Setup Instructions

### 1. Clone & Install Dependencies
```bash
git clone <your-repo-url> cargotrace
cd cargotrace
composer install
cp .env.example .env
php artisan key:generate
```

### 2. Configure Database
By default, `.env.example` can use SQLite for quick local evaluation or MySQL 8+ for production:
- **SQLite (Quick Local)**:
  ```env
  DB_CONNECTION=sqlite
  ```
- **MySQL 8+**:
  ```env
  DB_CONNECTION=mysql
  DB_HOST=127.0.0.1
  DB_PORT=3306
  DB_DATABASE=cargotrace
  DB_USERNAME=root
  DB_PASSWORD=
  ```
  (A `docker-compose.yml` with MySQL 8.0 is also included if you run `docker compose up -d`.)

### 3. Migrate & Seed Demo Data
```bash
php artisan migrate --seed
```

### 4. Run the Application
```bash
php artisan serve
```
Visit `http://127.0.0.1:8000` in your browser.

## Demo Accounts
All seeded accounts use the password: `password`
- **Admin**: `admin@cargotrace.test`
- **Logistics Operator**: `operator@cargotrace.test`
- **Customer 1**: `customer@cargotrace.test`
- **Customer 2**: `import@eurotrade.test`

## Running Automated Tests
```bash
php artisan test
```
Tests cover:
- API registration, login, invalid credentials, and unauthenticated rejection (`401`)
- Role-based authorization (`403` for unauthorized customer/operator actions) and shipment CRUD validation (`422`)
- Shipment status transition rules, terminal state locking, and exception resolution
- Deterministic `EtaService` delay calculations and severity thresholds
- External API (`Open-Meteo`) success and upstream failure (`502`) handling via `Http::fake()`

## REST API Overview
Import `docs/CargoTrace.postman_collection.json` into Postman to test all endpoints:
- `POST /api/register`, `POST /api/login`, `POST /api/logout`, `GET /api/user`
- `GET/POST /api/shipments`, `GET/PUT/PATCH/DELETE /api/shipments/{id}`
- `GET/POST /api/shipments/{id}/tracking`
- `GET/POST /api/shipments/{id}/exceptions`, `PATCH /api/exceptions/{id}`
- `GET/POST /api/carriers`, `GET/POST /api/locations`
- `GET /api/dashboard/stats`, `GET /api/notifications`, `PATCH /api/notifications/{id}/read`
- `GET /api/external/geocode`, `GET /api/external/weather`

## Documentation
- [ERD & Data Dictionary](docs/ERD_AND_DATA_DICTIONARY.md)
- [System Architecture](docs/ARCHITECTURE.md)
- [Postman Collection](docs/CargoTrace.postman_collection.json)

## Known Limitations & Future Work
- Notifications are currently in-app only; email/SMS dispatch via Laravel Queues can be added as a next phase.
- Carrier tracking URLs and live GPS vessel AIS feeds are out of scope for this MVP and use synthetic/manual tracking events.

## Attribution
- [Laravel Framework](https://laravel.com) & [Laravel Sanctum](https://laravel.com/docs/sanctum)
- [Tailwind CSS](https://tailwindcss.com)
- [Leaflet.js](https://leafletjs.com) & [OpenStreetMap](https://www.openstreetmap.org/copyright)
- [Chart.js](https://www.chartjs.org)
- [Open-Meteo Weather API](https://open-meteo.com) & [Nominatim Geocoding](https://nominatim.openstreetmap.org)
- [NGA Publication 150 — World Port Index (2019 edition)](https://msi.nga.mil/Publications/WPI) via [`tayljordan/ports`](https://github.com/tayljordan/ports)
