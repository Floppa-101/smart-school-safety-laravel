# Smart School Safety System (ECIMS) — Laravel + Rust Dataflow Edition

**ระบบอัจฉริยะเพื่อความปลอดภัยในสถานศึกษา (Emergency & Incident Management System)**

Live Hosted Web App (GitHub Pages): [https://floppa-101.github.io/smart-school-safety-laravel/](https://floppa-101.github.io/smart-school-safety-laravel/)

Rewritten from the procedural PHP prototype into a layered **Laravel 13 + Rust** dataflow architecture with one-click role sign-in, strict 4-tier RBAC, student location privacy, Arduino Mega 2560 hardware emergency bridge, ESP32 IoT watchdog correlation, and Dijkstra safe-path evacuation routing.

---

## System Workflow & Dataflow Architecture

```mermaid
flowchart LR
    UI["Blade UI & Floor 1 Map (Rooms 1–3)"] -->|"Session + CSRF"| Web["Web Controllers & FormRequests"]
    Arduino["Arduino Mega 2560 Button/Siren"] <-->|"Serial (Rust hardware_bridge)"| HwApi["HardwareApiController (/api/hardware/*)"]
    IoT["ESP32 IoT Sensors"] -->|"POST /api/sensor"| Api["API Controllers"]
    Web --> IncidentSvc["IncidentDataflowService"]
    Web --> LocationSvc["LocationDataflowService"]
    HwApi --> IncidentSvc
    HwApi --> RiskSvc["SpatialRiskEngineService"]
    Api --> SensorSvc["SensorDataflowService"]
    Api --> IncidentSvc
    Api --> LocationSvc
    IncidentSvc --> RiskSvc
    RiskSvc -->|"JSON stdin/stdout (Symfony Process)"| Rust["Rust spatial_risk_engine v2.0.0"]
    Rust -->|"zones, safe_path, compromised_blind_spots, stats"| IncidentSvc
    IncidentSvc --> DB[("SQLite / MySQL")]
    IncidentSvc --> NotifSvc["NotificationDataflowService (web inbox + push/line)"]
    LocationSvc --> NotifSvc
    SensorSvc --> NotifSvc
```

### Core Operational Workflows
1. **Incident Triggering (Web / Hardware / IoT)**
   - **Web Report**: Any authenticated user can report an incident (`/report-incident` or `POST /api/incidents`), or `admin`/`super_admin` can dispatch directly from `/incidents`. Duplicate reports within 5 minutes are clustered.
   - **Arduino Hardware Button**: Pressing the physical button sends `EVENT:TRIGGER` over serial to `hardware_bridge`, which calls `POST /api/hardware/trigger`. This latches a single active campus-wide emergency across Rooms 1–3 until an `admin`/`super_admin` resolves/resets it (`POST /api/hardware/reset`).
   - **ESP32 Sensors**: `POST /api/sensor` ingests heartbeats and smoke (>400 PPM) / temperature (>55 °C) readings to auto-create fire incidents and flag stale sensors (>5 min) as `offline`.
2. **Spatial Risk Evaluation & Evacuation**
   - `SpatialRiskEngineService` sends the campus graph (Building 1, Floor 1, Rooms 1–3) to `spatial_risk_engine` (with automatic PHP fallback) to compute `danger`, `warning`, `sensor_offline`, and `safe` zones plus Dijkstra safe paths.
3. **Check-In, SOS & Responder Tracking**
   - Users confirm their room (`1–3`) or `evacuated_off_campus` (`/confirm-location`) and update safety status or trigger SOS (`/status`).
   - SOS alerts notify responders (`super_admin`, `admin`, `staff`) only. The web notification inbox displays a single `web` notice per report/alert.
4. **Resolution & Hardware Reset**
   - `admin` or `super_admin` resolves the active incident (`/incidents/status` or `POST /api/hardware/reset`). `hardware_bridge` polls `GET /api/hardware/status` and sends `RESET` back to the Arduino to clear the siren/LED latch.

---

## Key Features

- **Laravel 13 Layered Backend**: Eloquent ORM models (`User`, `Role`, `Permission`, `Building`, `Floor`, `Room`, `Incident`, `IncidentLocation`, `UserResponse`, `UserLocation`, `Notification`, `ActivityLog`, `Sensor`), FormRequest validation, and custom `role` / `permission` middleware.
- **Simplified 3-Room Campus Map**: Building 1 (`BLD-1`), Floor 1, Rooms `1`, `2`, `3` (`ห้อง 1`, `ห้อง 2`, `ห้อง 3`) with live risk zone coloring and hardware trigger state.
- **Rust Arduino Hardware Bridge (`hardware_bridge/`)**: Native Rust serial bridge synchronizing physical emergency button triggers and siren/LED reset state with Laravel `/api/hardware/*` endpoints.
- **Rust Spatial Risk Core (`rust_engine/`)**: Zero-dependency Rust crate (`spatial_risk_engine` v2.0.0) computing:
  - **Zone Propagation**: `danger` (epicenter), `warning` (1-hop adjacent), `sensor_offline` (blind spots), and `safe`.
  - **Fire-to-Offline Blind-Spot Correlation**: Offline/fault sensors adjacent to active fires escalate to `danger` (`compromised_blind_spots`).
  - **Dijkstra Evacuation Pathfinder**: Risk-weighted shortest path avoiding `danger` (1000x), `sensor_offline` (4x), and `warning` (2.5x) zones toward exits/assembly points.
  - **Occupancy & Evacuation Statistics**: Tracks confirmed, unconfirmed, SOS (`needs_help`), moving, at assembly, and `evacuated_off_campus`.
  - **Pure-PHP Fallback**: Automatic fallback if the compiled Rust binary is absent.
- **Strict Student Privacy & 4-Tier RBAC**:
  - `super_admin`, `admin`, `staff`, `user` (students/teachers).
  - `/api/map-data` and responder dashboard views restrict occupant lists strictly to `super_admin`, `admin`, and `staff`.

---

## Roles & Permissions (What Each Role Can Do)

The system defines **4 roles** (`super_admin`, `admin`, `staff`, `user`), each with a dedicated one-click login button.

### Role Comparison Matrix

| Capability / Feature | `super_admin` | `admin` | `staff` | `user` |
| :--- | :---: | :---: | :---: | :---: |
| **View dashboard, map, notifications, reports** | Yes | Yes | Yes | Yes |
| **Confirm own location & safety status / send SOS** | Yes | Yes | Yes | Yes |
| **Report an incident (`/report-incident`, `POST /api/incidents`)** | Yes | Yes | Yes | Yes |
| **Receive SOS alerts from users** | Yes | Yes | Yes | No |
| **View all users' locations & occupant list on map (`/api/map-data`)** | Yes | Yes | Yes | No (privacy restricted) |
| **View responder live stats on dashboard** | Yes | Yes | Yes | No |
| **Override sensor status (`POST /api/sensor` `set_sensor_status`)** | Yes | Yes | Yes | No |
| **Manage incidents: dispatch, update status, resolve (`/incidents`)** | Yes | Yes | No | No |
| **Reset latched Arduino hardware emergency (`POST /api/hardware/reset`)** | Yes | Yes | No | No |
| **Manage buildings, rooms & sensors UI (`/buildings`)** | Yes | Yes | No | No |
| **Manage users & toggle account status (`/users`)** | Yes | Yes | No | No |
| **Create `super_admin` accounts & manage roles (`manage_roles`)** | Yes | No | No | No |

### Seeded Permission Breakdown

- **`super_admin` (All 10 permissions)**: `manage_users`, `manage_roles`, `manage_buildings`, `announce_incident`, `update_incident`, `view_all_locations`, `record_assistance`, `confirm_location`, `request_help`, `view_reports`. Full system governance; the only role allowed to create another `super_admin` account.
- **`admin` (9 permissions)**: Everything except `manage_roles` (cannot create `super_admin` accounts). Can announce/resolve incidents, reset hardware emergencies, manage buildings/rooms/sensors, and manage non-`super_admin` users.
- **`staff` (5 permissions)**: `view_all_locations`, `record_assistance`, `confirm_location`, `request_help`, `view_reports`. First-responder monitoring role: receives SOS alerts, sees occupant locations on the map and responder dashboard stats, and can override sensor status via API, but cannot access `/incidents`, `/buildings`, `/users`, or reset hardware emergencies.
- **`user` (2 permissions)**: `confirm_location`, `request_help`. Standard campus member: receives emergency broadcasts, confirms own room/evacuation status, sends SOS, reports incidents, and views the safety map without seeing other users' private locations.

---

## Setup & Local Development

### Prerequisites
- PHP 8.3+ (`pdo_sqlite`, `sqlite3`, `mbstring`)
- Composer 2+
- Rust & Cargo (to compile `rust_engine` and optional `hardware_bridge`)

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

### 5. Optional: Run Arduino Hardware Bridge
```powershell
# Windows (auto-detects Arduino serial port or pass flags)
.\scripts\run_hardware_bridge.ps1
```

---

## One-Click Role Sign-In & Default Accounts

Active password enforcement is disabled on the login screen in favor of separate **"Sign in as ..."** one-click buttons for every role (`super_admin`, `admin`, `staff`, `user`). The underlying user-role database remains intact, and signing in via a role button displays the exact role name on the profile.

All seeded accounts use password: `password123` (retained in database):

| Username | DB Role | Login Button | Description |
| :--- | :--- | :--- | :--- |
| `super_admin1` | `super_admin` | `super_admin` | Full system governance |
| `admin1` | `admin` | `admin` | Incident dispatch & building/user management |
| `staff1` | `staff` | `staff` | Rescue monitoring & SOS responder |
| `teacher1` | `user` | — | User check-in & SOS |
| `student1` | `user` | `user` | User check-in & SOS |
| `student2` | `user` | — | Student check-in & SOS |
| `student3` | `user` | — | Student check-in & SOS |
| `student4` | `user` | — | Student check-in & SOS |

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
| `POST` | `/api/location` | Session + CSRF | Confirm room (`1–3`), `evacuated_off_campus`, or SOS |
| `GET` | `/api/map-data?floor=1` | Session | Room risk zones, Dijkstra safe path, role-filtered occupants |
| `POST` | `/api/sensor` | Device / Staff+CSRF | ESP32 heartbeat, smoke/temp auto-trigger, or manual fault override |
| `GET` | `/api/hardware/status` | Public | Poll active emergency latch & room zone statuses for Arduino bridge |
| `POST` | `/api/hardware/trigger` | Optional `X-Hardware-Token` | Trigger latched campus-wide emergency (Rooms 1–3) from Arduino button |
| `POST` | `/api/hardware/reset` | `admin`/`super_admin` + CSRF | Resolve active emergencies and clear hardware latch |

---

## Verification & Testing

```bash
# Rust spatial risk engine unit tests
cd rust_engine && cargo test

# Rust Arduino hardware bridge unit tests
cd hardware_bridge && cargo test

# Laravel feature & unit test suite
php artisan test
```
