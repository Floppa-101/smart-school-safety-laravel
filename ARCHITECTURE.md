# Architecture & Dataflow Specification

## 1. Layered Request Lifecycle

1. **Ingress & Auth (`routes/web.php`, `app/Http/Middleware/`)**
   - Session authentication via `App\Models\User` (`user_id`, `password_hash`) with one-click role sign-in (`POST /login/role/{role}`) and TP-APPS SSO support (`/sso/login`, `/sso-callback`).
   - Role middleware (`EnsureRole`) protects `/incidents`, `/buildings`, and `/users` (`role:super_admin,admin`); permission middleware (`EnsurePermission`) is available for fine-grained checks.
   - CSRF verification across web forms and AJAX calls.
   - `/api/sensor` allows unauthenticated ESP32 telemetry while `action=set_sensor_status` explicitly checks session auth, `staff|admin|super_admin` role, and session CSRF token.
   - `/api/hardware/status` is readable by the hardware bridge; `/api/hardware/trigger` validates optional `X-Hardware-Token`; `/api/hardware/reset` requires `admin|super_admin` session auth and CSRF token.
2. **Validation (`app/Http/Requests/`)**
   - Enforces valid room codes (`1–3` on Floor 1 of Building 1), valid enums (`incident_type`, `severity`, `status`), and privilege boundaries (non-`super_admin` cannot create `super_admin` accounts in `UserController`).
3. **Dataflow Services (`app/Services/`)**
   - `IncidentDataflowService`: 5-minute duplicate clustering -> transactional DB insert -> `SpatialRiskEngineService` -> `incident_locations` persistence -> `NotificationDataflowService` broadcast -> `ActivityLogger`.
   - `LocationDataflowService`: Resolves Floor 1 rooms (`1–3`) or `room_id`, handles `evacuated_off_campus`, updates `user_responses` + `user_locations`, triggers responder-only (`super_admin`, `admin`, `staff`) SOS notifications.
   - `NotificationDataflowService`: Dispatches multi-channel records (`web`, `push`, `line`) on broadcast/SOS while the web notification inbox displays a single `web` notice per report to avoid duplicate entries.
   - `SensorDataflowService`: Records heartbeats, detects stale sensors (>5 min -> `offline` + maintenance alert), ingests smoke (>400 PPM) / temperature (>55 °C) to auto-create fire incidents.
   - `SpatialRiskEngineService`: Builds dynamic campus topology graph, invokes `spatial_risk_engine` Rust binary via `Symfony\Component\Process\Process`, and falls back to an identical PHP implementation when no binary is present.
4. **Rust Spatial Risk Engine (`rust_engine/src/`)**
   - `graph.rs`: Adjacency list graph of rooms, corridors, staircases, exits, and assembly points.
   - `risk.rs`: BFS hazard propagation, offline blind-spot tracking, and fire-to-offline compromise escalation.
   - `pathfinder.rs`: Risk-weighted Dijkstra shortest path to exits/assembly points.
   - `stats.rs`: Agent confirmation and zone occupancy metrics.
5. **Rust Arduino Hardware Bridge (`hardware_bridge/src/main.rs`)**
   - Connects to an Arduino Mega 2560 over serial (`EVENT:TRIGGER`, `STATE:ALERT`, `STATE:NORMAL`).
   - Sends `POST /api/hardware/trigger` on button press (strictly latched so only one active emergency is created) and polls `GET /api/hardware/status` to send `RESET` / `ALERT` commands back to the Arduino when an `admin`/`super_admin` resolves the incident.

## 2. Role-Based Access Control (RBAC) Summary

| Role | DB `role_id` | Route / API Enforcement |
| :--- | :---: | :--- |
| `super_admin` | 1 | Full access to all routes, APIs, hardware reset, sensor override, and `super_admin` user creation. |
| `admin` | 2 | Same as `super_admin` except cannot create `super_admin` accounts (`manage_roles`). |
| `staff` | 3 | Responder access: receives SOS alerts, sees occupant lists on `/api/map-data` & dashboard stats, can override sensor status via `/api/sensor`; no access to `/incidents`, `/buildings`, `/users`, or `/api/hardware/reset`. |
| `user` | 4 | Standard user access: dashboard, map (no occupant list), location check-in, SOS, incident reporting, notifications, reports. |
