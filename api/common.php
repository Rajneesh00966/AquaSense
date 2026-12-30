<?php
declare(strict_types=1);

/* Shared helpers for the ESP32 device and pump-control APIs.
   Adapted from the Water Tank ESP32 sample to AquaSense's PDO connection and session login. */

require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function send(int $code, array $data): never
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

set_exception_handler(function (Throwable $e) {
    error_log($e->getMessage());
    send(500, ['ok' => false, 'error' => 'Server error']);
});

function db(): PDO
{
    global $pdo;
    return $pdo;
}

function need_method(string $method): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $method) {
        send(405, ['ok' => false, 'error' => "Use $method"]);
    }
}

function read_json(): array
{
    if (!str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
        send(415, ['ok' => false, 'error' => 'Send JSON']);
    }
    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) {
        send(400, ['ok' => false, 'error' => 'Invalid JSON']);
    }
    return $data;
}

function start_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

// Uses AquaSense's role-based login session (user_id and role set by api/login.php).
function need_login(): void
{
    start_session();
    if (empty($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'user'], true)) {
        send(401, ['ok' => false, 'error' => 'Please log in']);
    }
    session_write_close();
}

// Resolve an ESP32 device key to the single tank it is connected to.
function device_by_key(string $deviceKey): ?array
{
    $stmt = db()->prepare(
        'SELECT d.id AS device_id, d.device_name, d.device_key, d.tank_id, d.last_seen AS device_last_seen,
                t.id, t.tank_code, t.tank_name, t.capacity_liters,
                t.height_cm, t.breadth_cm, t.width_cm, t.pump_on_level, t.pump_off_level,
                t.location, t.is_active
         FROM iot_devices d
         INNER JOIN tanks t ON t.id = d.tank_id
         WHERE d.device_key = ?
         LIMIT 1'
    );
    $stmt->execute([$deviceKey]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function tank_by_id(int $tankId): ?array
{
    $stmt = db()->prepare(
        'SELECT id, tank_code, tank_name, capacity_liters, height_cm, breadth_cm, width_cm,
                pump_on_level, pump_off_level, location, description, is_active
         FROM tanks WHERE id = ? LIMIT 1'
    );
    $stmt->execute([$tankId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function first_device_tank_id(): ?int
{
    $id = db()->query(
        'SELECT d.tank_id
         FROM iot_devices d
         INNER JOIN tanks t ON t.id = d.tank_id
         WHERE t.is_active = 1
         ORDER BY d.id ASC
         LIMIT 1'
    )->fetchColumn();

    return $id !== false ? (int) $id : null;
}

function latest_status_tank_id(): ?int
{
    $id = db()->query(
        'SELECT ts.tank_id
         FROM tank_status ts
         INNER JOIN iot_devices d ON d.tank_id = ts.tank_id
         INNER JOIN tanks t ON t.id = ts.tank_id AND t.is_active = 1
         ORDER BY (ts.last_seen IS NULL), ts.last_seen DESC, ts.tank_id ASC
         LIMIT 1'
    )->fetchColumn();

    if ($id !== false) {
        return (int) $id;
    }

    return first_device_tank_id();
}

// Distance from the sensor to the water surface when the tank is full.
// The sensor cannot measure closer than 25 cm, so smaller tanks use their height.
function tank_full_distance_cm(array $tank): float
{
    $height = (float) ($tank['height_cm'] ?? 0);
    return $height > 0 ? min(25.0, $height) : 0.0;
}

// Convert an ultrasonic distance into a 0-100 % level using the tank height from the database.
function tank_level_from_distance(array $tank, int $distanceMm): ?int
{
    $height = (float) ($tank['height_cm'] ?? 0);
    if ($height <= 0) {
        return null;
    }

    $fullDistance = tank_full_distance_cm($tank);
    $range = $height - $fullDistance;
    if ($range <= 0) {
        return null;
    }

    $distanceCm = $distanceMm / 10.0;
    $percent = (($height - $distanceCm) * 100.0) / $range;
    return (int) max(0, min(100, round($percent)));
}

function tank_capacity_liters(array $tank): float
{
    $capacity = (float) ($tank['capacity_liters'] ?? 0);
    if ($capacity > 0) {
        return $capacity;
    }

    $height = (float) ($tank['height_cm'] ?? 0);
    $breadth = (float) ($tank['breadth_cm'] ?? 0);
    $width = (float) ($tank['width_cm'] ?? 0);

    if ($height > 0 && $breadth > 0 && $width > 0) {
        return ($height * $breadth * $width) / 1000;
    }

    return 0.0;
}

function tank_volume_liters(array $tank, float $level): float
{
    $level = max(0.0, min(100.0, $level));
    return round(tank_capacity_liters($tank) * $level / 100, 2);
}

// Tank settings sent back to the ESP32 so it uses the same dimensions and pump rules as the web app.
function tank_settings_payload(array $tank): array
{
    return [
        'id' => (int) $tank['id'],
        'tank_code' => $tank['tank_code'],
        'tank_name' => $tank['tank_name'],
        'height_cm' => (float) $tank['height_cm'],
        'breadth_cm' => (float) $tank['breadth_cm'],
        'width_cm' => (float) $tank['width_cm'],
        'capacity_liters' => tank_capacity_liters($tank),
        'full_distance_cm' => tank_full_distance_cm($tank),
        'pump_on_level' => (int) ($tank['pump_on_level'] ?? 20),
        'pump_off_level' => (int) ($tank['pump_off_level'] ?? 90),
    ];
}

// The device counts as online if it sent data in the last 10 seconds.
function tank_status(?int $tankId = null): array
{
    if ($tankId !== null) {
        $stmt = db()->prepare(
            'SELECT tank_id, level, distance_mm, pump, mode, fault,
                    TIMESTAMPDIFF(SECOND, last_seen, NOW()) AS seconds_ago,
                    COALESCE(last_seen >= NOW() - INTERVAL 10 SECOND, 0) AS online
             FROM tank_status WHERE tank_id = ?'
        );
        $stmt->execute([$tankId]);
        $row = $stmt->fetch();
    } else {
        $row = db()->query(
            'SELECT ts.tank_id, ts.level, ts.distance_mm, ts.pump, ts.mode, ts.fault,
                    TIMESTAMPDIFF(SECOND, ts.last_seen, NOW()) AS seconds_ago,
                    COALESCE(ts.last_seen >= NOW() - INTERVAL 10 SECOND, 0) AS online
             FROM tank_status ts
             INNER JOIN iot_devices d ON d.tank_id = ts.tank_id
             INNER JOIN tanks t ON t.id = ts.tank_id AND t.is_active = 1
             ORDER BY (ts.last_seen IS NULL), ts.last_seen DESC, ts.tank_id ASC
             LIMIT 1'
        )->fetch();
    }

    if (!$row) {
        return [
            'tank_id' => $tankId,
            'level' => 0,
            'distance_mm' => 0,
            'pump' => 0,
            'mode' => 'auto',
            'fault' => 0,
            'seconds_ago' => null,
            'online' => 0,
        ];
    }

    $row['tank_id'] = (int) $row['tank_id'];
    return $row;
}

// A command that waited too long must never start the motor later.
function expire_old_commands(?int $tankId = null): void
{
    if ($tankId === null) {
        db()->exec("UPDATE commands SET status = 'expired'
                    WHERE status = 'pending' AND created_at < NOW() - INTERVAL 30 SECOND");
        return;
    }

    db()->prepare("UPDATE commands SET status = 'expired'
                   WHERE status = 'pending' AND tank_id = ?
                   AND created_at < NOW() - INTERVAL 30 SECOND")
        ->execute([$tankId]);
}

// Alert band used by AquaSense notifications. Defaults to <=20% low water, >=90% tank full.
function water_alert_band(float $level, int $lowLevel = 20, int $highLevel = 90): string
{
    if ($level <= $lowLevel) {
        return 'low_water';
    }
    if ($level >= $highLevel) {
        return 'tank_full';
    }
    return 'normal';
}
