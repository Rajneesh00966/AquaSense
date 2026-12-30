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

// The device counts as online if it sent data in the last 10 seconds.
function tank_status(): array
{
    $row = db()->query(
        'SELECT level, distance_mm, pump, mode, fault,
                TIMESTAMPDIFF(SECOND, last_seen, NOW()) AS seconds_ago,
                COALESCE(last_seen >= NOW() - INTERVAL 10 SECOND, 0) AS online
         FROM tank_status WHERE id = 1'
    )->fetch();

    if (!$row) {
        return [
            'level' => 0,
            'distance_mm' => 0,
            'pump' => 0,
            'mode' => 'auto',
            'fault' => 0,
            'seconds_ago' => null,
            'online' => 0,
        ];
    }

    return $row;
}

// A command that waited too long must never start the motor later.
function expire_old_commands(): void
{
    db()->exec("UPDATE commands SET status = 'expired'
                WHERE status = 'pending' AND created_at < NOW() - INTERVAL 30 SECOND");
}

// Alert band used by AquaSense notifications: <=20% low water, >=90% tank full.
function water_alert_band(float $level): string
{
    if ($level <= 20) {
        return 'low_water';
    }
    if ($level >= 90) {
        return 'tank_full';
    }
    return 'normal';
}
