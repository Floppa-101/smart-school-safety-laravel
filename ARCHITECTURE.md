# Architecture & Dataflow Specification

## 1. Layered Request Lifecycle

1. **Ingress & Auth (`routes/web.php`, `app/Http/Middleware/`)**
   - Session authentication via `App\Models\User` (`user_id`, `password_hash`).
   - Role middleware (`EnsureRole`) and permission middleware (`EnsurePermission`).
   - CSRF verification across web forms and AJAX calls; `/api/sensor` allows unauthenticated ESP32 telemetry while `action=set_sensor_status` explicitly checks session auth, `staff|admin|super_admin` role, and session CSRF token.
2. **Validation (`app/Http/Requests/`)**
   - Enforces simulated map codes (`^1[1-4][1-5]$`), valid enums (`incident_type`, `severity`, `status`), and privilege boundaries (non-`super_admin` cannot create `super_admin`).
3. **Dataflow Services (`app/Services/`)**
   - `IncidentDataflowService`: 5-minute duplicate clustering -> transactional DB insert -> `SpatialRiskEngineService` -> `incident_locations` persistence -> `NotificationDataflowService` broadcast -> `ActivityLogger`.
   - `LocationDataflowService`: Resolves `111–145` codes or `room_id`, handles `evacuated_off_campus`, updates `user_responses` + `user_locations`, triggers responder-only SOS notifications.
   - `SensorDataflowService`: Records heartbeats, detects stale sensors (>5 min -> `offline` + maintenance alert), ingests smoke (>400 PPM) / temperature (>55 C) to auto-create fire incidents.
   - `SpatialRiskEngineService`: Builds dynamic campus topology graph, invokes `spatial_risk_engine` Rust binary via `Symfony\Component\Process\Process`, and falls back to an identical PHP implementation when no binary is present.
4. **Rust Engine (`rust_engine/src/`)**
   - `graph.rs`: Adjacency list graph of rooms, corridors, staircases, exits, and assembly points.
   - `risk.rs`: BFS hazard propagation, offline blind-spot tracking, and fire-to-offline compromise escalation.
   - `pathfinder.rs`: Risk-weighted Dijkstra shortest path to exits/assembly points.
   - `stats.rs`: Agent confirmation and zone occupancy metrics.
