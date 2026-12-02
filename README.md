# Smart School Safety System (ECIMS) — Laravel + Rust Dataflow Edition

**ระบบอัจฉริยะเพื่อความปลอดภัยในสถานศึกษา (Emergency & Incident Management System)**

Live Hosted Web App (GitHub Pages): [https://floppa-101.github.io/smart-school-safety-laravel/](https://floppa-101.github.io/smart-school-safety-laravel/)

Rewritten from the procedural PHP prototype into a layered **Laravel 13 + Rust** dataflow architecture with one-click role sign-in, strict RBAC, student location privacy, ESP32 IoT watchdog correlation, and Dijkstra safe-path evacuation routing.

---

## Dataflow Architecture

```mermaid
flowchart LR
    UI["Blade UI & LocationPicker (111-145)"] -->|"Session + CSRF"| Web["Web Controllers & FormRequests"]
    IoT["ESP32 IoT Sensors"] -->|"POST /api/sensor"| Api["API Controllers"]
    Web --> IncidentSvc["IncidentDataflowService"]
    Web --> LocationSvc["LocationDataflowService"]
    Api --> SensorSvc["SensorDataflowService"]
    Api --> IncidentSvc
    Api --> LocationSvc
    IncidentSvc -->|"JSON stdin/stdout (Symfony Process)"| Rust["Rust spatial_risk_engine v2.0.0"]
    Rust -->|"zones, safe_path, compromised_blind_spots, stats"| IncidentSvc
    IncidentSvc --> DB[("SQLite / MySQL")]
    IncidentSvc --> NotifSvc["NotificationDataflowService (web, push, line, maintenance)"]
    LocationSvc --> NotifSvc
    SensorSvc --> NotifSvc
```

---

## Key Features

- **Laravel 13 Layered Backend**: Eloquent ORM models (`User`, `Role`, `Permission`, `Building`, `Floor`, `Room`, `Incident`, `IncidentLocation`, `UserResponse`, `UserLocation`, `Notification`, `ActivityLog`, `Sensor`), FormRequest validation, and custom `role` / `permission` middleware.
- **Rust Spatial Risk Core (`rust_engine/`)**: Zero-dependency Rust crate (`spatial_risk_engine` v2.0.0) computing:
  - **Zone Propagation**: `danger` (epicenter), `warning` (1-hop adjacent), `sensor_offline` (blind spots), and `safe`.
  - **Fire-to-Offline Blind-Spot Correlation**: Offline/fault sensors adjacent to active fires escalate to `danger` (`compromised_blind_spots`).
  - **Dijkstra Evacuation Pathfinder**: Risk-weighted shortest path avoiding `danger` (1000x), `sensor_offline` (4x), and `warning` (2.5x) zones toward exits/assembly points.
  - **Occupancy & Evacuation Statistics**: Tracks confirmed, unconfirmed, SOS (`needs_help`), moving, at assembly, and `evacuated_off_campus`.
  - **Pure-PHP Fallback**: Automatic fallback if the compiled Rust binary is absent.
- **Strict Student Privacy & 4-Tier RBAC**:
  - `super_admin`, `admin`, `staff`, `user` (students/teachers).
  - `/api/map-data` and `/reports` restrict occupant lists strictly to `super_admin`, `admin`, and `staff`.

---

## Setup & Local Development

### Prerequisites
- PHP 8.3+ (`pdo_sqlite`, `sqlite3`, `mbstring`)
- Composer 2+
- Rust & Cargo (to compile `rust_engine`)

### 1. Install Dependencies & Environment
```bash
composer install
cp .env.example .env
php artisan key:generate
```

### 2. Build the Rust Engine
```bash
# Windows
scripts\build_rust.bat

# Linux / macOS
bash scripts/build_rust.sh
```

### 3. Migrate & Seed Database
```bash
php artisan migrate --seed
```

### 4. Start Server
```bash
php artisan serve --port=8000
```
Open [http://127.0.0.1:8000](http://127.0.0.1:8000).

---

## One-Click Role Sign-In & Default Accounts

Active password enforcement is disabled on the login screen in favor of separate **"Sign in as ..."** one-click buttons for every role (`super_admin`, `admin`, `staff`, `teacher`, `student`). The underlying user-role database remains intact, and signing in via a role button displays the exact role name on the profile.

All seeded accounts use password: `password123` (retained in database):

| Username | Role | Description |
| :--- | :--- | :--- |
| `super_admin1` | `super_admin` | Full system governance |
| `admin1` | `admin` | Incident dispatch & building/user management |
| `staff1` | `staff` | Rescue monitoring & SOS responder |
| `teacher1` | `user` | Teacher check-in & SOS |
| `student1` | `user` | Student check-in & SOS |
| `student2` | `user` | Student check-in & SOS |
| `student3` | `user` | Student check-in & SOS |
| `student4` | `user` | Student check-in & SOS |

---

## API Endpoints

| Method | Endpoint | Auth | Purpose |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/auth?action=login` | Public | Authenticate and return user + CSRF token |
| `GET` | `/api/auth?action=session` | Session | Inspect current authenticated session |
| `POST` | `/api/auth?action=logout` | Session | Terminate session |
| `GET` | `/api/incidents` | Public/Session | Fetch active incident or `?id=` |
| `POST` | `/api/incidents` | Session + CSRF | Report/create incident (5-min clustering + Rust eval) |
| `GET` | `/api/location` | Session | Fetch current user location for active incident |
| `POST` | `/api/location` | Session + CSRF | Confirm room (`111-145`), `evacuated_off_campus`, or SOS |
| `GET` | `/api/map-data?floor=1..4` | Session | Room risk zones, Dijkstra safe path, role-filtered occupants |
| `POST` | `/api/sensor` | Device / Staff+CSRF | ESP32 heartbeat, smoke/temp auto-trigger, or manual fault override |

---

## Verification & Testing

```bash
# Rust engine unit tests
cd rust_engine && cargo test

# Laravel feature & unit test suite
php artisan test
```
