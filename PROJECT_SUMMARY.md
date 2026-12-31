# AquaSense — Project Summary

## 1. Overview

AquaSense is a full-stack water tank monitoring and pump control system. It combines a **PHP/MySQL web application** (role-based dashboards, tank management, assignments, alerts, simulation, and reports) with an **ESP32 DevKit V1** that measures water level with an ultrasonic sensor and drives a relay-controlled pump. Each physical tank is linked to exactly one ESP32 device, and the tank's dimensions and pump rules are stored in the database and downloaded by the firmware.

## 2. Technology Stack

| Layer | Technology |
|---|---|
| Frontend | HTML5, CSS3, vanilla JavaScript (separate CSS/JS files, responsive layout) |
| Backend | PHP 8+ (PDO MySQL), JSON REST APIs, PHP sessions |
| Database | MySQL / MariaDB (`aquasense`, `utf8mb4_unicode_ci`) |
| Firmware | ESP32 DevKit V1 (Arduino C++), ESP32 WiFi/HTTPClient, ArduinoJson |
| Hardware | HC-SR04-type ultrasonic sensor, 1 kΩ / 2 kΩ voltage divider, 5 V relay module, low-voltage DC pump |
| Server stack | XAMPP (Apache + MySQL) |

## 3. System Architecture

```
Ultrasonic sensor ──> ESP32 (WiFi STA, 2.4 GHz)
                          │  POST /api/readings.php  (X-Device-Key, JSON: level, distance_mm,
                          │                           pump, mode, fault, ack)
                          │  <── 200 {"ok":true,"command":{...}|null,"tank":{settings}}
                          v
                     Apache / PHP API  <────────>  MySQL (aquasense)
                          ^
                          │  Session-authenticated JSON requests
                          v
        Admin dashboard / User dashboard (login.html, admin-landing.php, user-landing.php)
```

- The ESP32 authenticates with `X-Device-Key`, which maps to one row in `iot_devices` and therefore one tank.
- The web app authenticates with PHP sessions (`$_SESSION['user_id']`, `$_SESSION['role']`).
- Commands flow in the opposite direction: Web UI → `commands` table (`pending`) → included in the next ESP32 POST reply → acknowledged via `ack` → `done` (or `expired` after 30 seconds).
- A device is considered **online** if `tank_status.last_seen` is within the last 10 seconds.
- The ESP32 posts status every 2 seconds; `readings` stores one history row per minute or whenever pump state or fault changes.

## 4. Database Models

Full fresh-install schema: `database.sql` (also includes the ESP32 tables). `database-esp32.sql` contains the ESP32 device models separately.

| Table | Purpose | Key columns |
|---|---|---|
| `users` | Accounts and roles (`user`, `admin`) | `id`, `full_name`, `email` (unique), `role`, `password_hash` (bcrypt) |
| `tanks` | Physical tank definition, calibration and pump thresholds | `id`, `tank_code` (unique), `tank_name`, `capacity_liters`, `height_cm`, `breadth_cm`, `width_cm`, `pump_on_level` (default 20), `pump_off_level` (default 90), `location`, `description`, `is_active` |
| `tank_assignments` | Many-to-many access control between users and tanks | `tank_id`, `user_id` (unique pair) |
| `iot_devices` | **One ESP32 per tank** (1:1 unique `tank_id`) | `id`, `device_name`, `device_key` (unique secret), `tank_id` (unique FK → `tanks.id`), `last_seen` |
| `tank_status` | Latest device state per tank | `tank_id` (PK/FK), `level`, `distance_mm`, `pump`, `mode` (`auto`/`on`/`off`), `fault`, `last_seen` |
| `readings` | Device history per tank | `id`, `tank_id`, `level`, `distance_mm`, `pump`, `mode`, `fault`, `recorded_at` |
| `commands` | Queued pump commands per tank | `id`, `tank_id`, `action` (`on`/`off`/`auto`), `status` (`pending`/`done`/`expired`), `created_at` |
| `tank_readings` | Dashboard/report time-series for both real ESP32 and simulated readings | `id`, `tank_id`, `water_level_percent`, `water_volume_liters`, `source` (`esp32` / `simulation`), `recorded_at` |
| `notifications` | Alerts for assigned users | `id`, `user_id`, `tank_id`, `reading_id`, `alert_type`, `title`, `message`, `is_read`, `created_at` |

Relationships: `tanks` 1—1 `iot_devices`, `tanks` 1—1 `tank_status`, `tanks` 1—N `tank_readings`, `readings`, `commands`, `notifications`, `tank_assignments`.

The distance-to-percentage conversion uses `height_cm` (sensor face to tank bottom) and the `full_distance_cm` derived from the tank dimensions, and volume is calculated from `height_cm × breadth_cm × width_cm`.

## 5. Authentication and Roles

- `api/signup.php` creates **regular users only** (`role = 'user'`), with `password_hash()` and duplicate-email protection (MySQL 23000). Admin accounts are seeded only via `database.sql`.
- `api/login.php` verifies the password with `password_verify()` and sets `$_SESSION['user_id']` and `$_SESSION['role']`, returning the redirect target (`admin-landing.php` for admins, `user-landing.php` for users).
- `admin-landing.php` requires `role = 'admin'`; `user-landing.php` requires `role = 'user'`.
- API access control: admin-only endpoints (`api/tanks.php`, `api/assignments.php`); user-only (`api/user-tanks.php`); shared with tank-ownership checks (`api/command.php`, `api/reports.php`).
- `api/logout.php` destroys the PHP session; all logout controls (profile menu, sidebar, topbar) call it before redirecting to `login.html`.
- `api/profile.php` lets a signed-in account view/update its own name, email, and optionally password.

Seed demo accounts: `admin@gmail.com` / `admin11` and `rajneesh11@gmail.com` / `rajneesh11`.

## 6. Web Application Modules

**Public pages:** `index.html` (responsive landing page with features and "How it works"), `login.html`, `signup.html`.

**Admin workspace (`admin-landing.php`, `admin-landing.css`, `admin-landing.js`):**
- **Dashboard** — system overview stats and low/full thresholds.
- **Tank Management** — create/edit/delete tanks, including dimensions, `pump_on_level`, `pump_off_level`, and linked IoT `device_key` / `device_name`.
- **Tank Assignments** — modal to grant/revoke user access to tanks.
- **Live Monitoring** — per-tank pump cards (**Auto / Manual On / Manual Off**), plus an ESP32 Pump Control panel polling `api/status.php` every 2 s and showing level, distance, pump state, mode, fault, online badge, and command status.
- **Water Simulation** — inject test readings into `tank_readings` (`source = simulation`) to verify alerts and charts.
- **Reports & Analytics** — date/tank-filtered summary (total readings, average/highest/lowest level, average volume), Canvas line chart, and reading history table (`api/reports.php`, default last 7 days).
- **Notifications & Profile** — alert panel with per-notification and "Mark all as read" actions, plus profile edit/logout menu.

**User workspace (`user-landing.php`, `user-landing.css`, `user-landing.js`):**
- Real data only from assigned tanks: current level/volume, pump status and Auto / Manual On / Manual Off controls, notifications with mark-as-read, profile menu, and logout.

## 7. REST API Reference

| Endpoint | Methods | Auth | Description |
|---|---|---|---|
| `api/login.php` | POST | Public | Verify credentials, start session, return role and redirect |
| `api/signup.php` | POST | Public | Register a new `user` account |
| `api/logout.php` | POST | Session | Destroy session |
| `api/profile.php` | GET, PUT | Session | View/update own profile and password |
| `api/tanks.php` | GET, POST, PUT, DELETE | Admin | CRUD for tanks with linked IoT device info |
| `api/assignments.php` | GET, POST, DELETE | Admin | List users/tanks/assignments; assign or revoke tank access |
| `api/user-tanks.php` | GET | `user` | Tanks assigned to the signed-in user with live status |
| `api/readings.php` | GET, POST | `X-Device-Key` (ESP32) | GET returns linked tank settings; POST stores state/history/alerts, acks command, returns newest pending command + tank settings. Browser GET/simulation POST uses the session |
| `api/status.php` | GET | Session | Latest device status, online flag, recent history and pending command (optional `tank_id`, `hours` 1–24) |
| `api/command.php` | POST | Session | Queue `on`, `off`, or `auto` for a tank; only newest pending command counts |
| `api/reports.php` | GET | Session | Aggregated reading history and stats for assigned tanks |
| `api/notifications.php` | GET, PUT | Session | List alerts; mark one or all as read (admins see all alerts, users only their own) |

## 8. ESP32 Firmware and IoT Integration

Sketches in `Water Tank ESP32 Code/`:
- `aquasense_esp32/aquasense_esp32.ino` — general AquaSense sketch (`DEVICE_KEY = "aquasense-device-key"`, API URL configurable to local PC IP).
- `prabins_tank/prabins_tank.ino` — tank-specific deployment (40 L tank, H 50 × B 40 × W 20 cm, HTTPS endpoint, `DEVICE_KEY = "esp32-tank"` or `"aquakey"` in deployed copy).
- `water_tank_esp32/water_tank_esp32.ino` — original sample sketch, kept for reference.
- `watertank/` — original sample web application from the guide.

**Hardware wiring (ESP32 DevKit V1):**
- Relay `IN` → `D25` (GPIO25); relay `VCC`/`GND` → 5 V rail / GND.
- Sensor `TRIG (RX)` → `D27` (GPIO27) directly.
- Sensor `ECHO (TX)` → 1 kΩ → `D26` (GPIO26), and `D26` → 2 kΩ → GND (level-shift divider for 3.3 V ESP32 input).
- Sensor `5V`/`GND` and ESP32 `VIN`/`GND` → shared 5 V rail and GND.
- Pump: battery `+` → relay `COM`, relay `NO` → pump `+`, pump `−` → battery `−` (`NC` unused). Low-voltage DC pump only, never 220 V mains. ESP32 powered separately via USB.

**Firmware behavior:**
1. Connects to 2.4 GHz Wi-Fi at boot (`WiFi.setAutoReconnect(true)`), fetches tank settings via GET and every 30 s, and applies updated settings from every POST reply.
2. Reads a 5-sample median distance once per second (rejects blind zone < 20 cm and out-of-range readings; 3 consecutive bad readings raise `fault = 1`).
3. Two FreeRTOS cores: sensor/pump `loop()` on the Arduino core and HTTP `webTask` on core 0, so slow Wi-Fi never delays pump control.
4. **Auto mode (`mode = 'A'`):** pump starts at or below `pump_on_level` (default 20%), stops at or above `pump_off_level` (default 90%), and locks off on sensor fault or a 5-minute continuous-run safety timeout (`fault = 2`).
5. **Manual On (`mode = '1'`):** the relay stays **latched ON** until an explicit Manual Off or Auto command from the dashboard. Level thresholds, the 5-minute timer, sensor faults, and temporary Wi-Fi/settings loss do **not** switch it off.
6. **Manual Off (`mode = '0'`):** relay stays off until another command.
7. `RELAY_ACTIVE_LOW = true` by default (most 5 V relay modules); set `false` if the relay logic is inverted.
8. Commands are delivered in the POST response (`{"id":7,"action":"on"}`) and confirmed via `ack` on the following POST.

## 9. Setup and Deployment

1. Start Apache and MySQL in XAMPP.
2. Import `database.sql` into MySQL (creates `aquasense`, 9 tables, and seeds the two demo accounts).
3. Open `http://localhost/Aquasense/login.html` and sign in as admin.
4. In **Tank Management**, add a tank with its dimensions, pump thresholds, and an IoT `device_key` (e.g. `aquasense-device-key`). Use **Tank Assignments** to give users access.
5. In Arduino IDE, install the `esp32` board package by Espressif Systems and `ArduinoJson` by Benoit Blanchon; select **DOIT ESP32 DEVKIT V1**.
6. In the chosen `.ino`, set `WIFI_NAME`, `WIFI_PASSWORD`, `API_URL` (server IP or domain, PC and ESP32 on the same network for local IPs), and `DEVICE_KEY` to match `iot_devices.device_key`.
7. Flash the sketch (hold `BOOT` during upload if needed). Allow Apache through Windows Firewall on private networks when using a local IP.
8. Open **Live Monitoring**; the device shows as online within ~2 s of its first POST and commands appear within ~2 s.

## 10. Security and Safety Notes

- Passwords are stored as `password_hash()` bcrypt hashes; device keys are arbitrary unique strings stored in `iot_devices`.
- All SQL uses PDO prepared statements; session-based role checks protect admin and user pages/APIs.
- The firmware uses `client.setInsecure()` for HTTPS (encrypted but no certificate verification).
- Manual On intentionally has **no automatic overfill or timeout shutoff** — use it only while supervising the pump.
- Use a relay and wiring rated for the pump's low-voltage DC load; keep mains voltage away from the ESP32 and sensor circuit.

## 11. Current Status

- Code base aligned with `origin/main` commit `38c9efc` ("Add tank-linked IoT controls and live dashboard polling").
- Local working-tree improvement: manual-on pump latching fix in both ESP32 sketches (see Section 8.4–8.5).
- Database freshly initialized from `database.sql`; no test readings or queued commands left behind.
