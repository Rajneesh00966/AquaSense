<?php
declare(strict_types=1);

/* Database connection used by signup and login */

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'aquasense');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Shared secret the ESP32 sends in the X-Device-Key header (must match DEVICE_KEY in the .ino file).
define('DEVICE_KEY', 'aquasense-device-key');

// Optional tanks.id for the physical ESP32 sensor; null uses tank_id from payload or first active tank.
define('ESP32_TANK_ID', null);

$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $error) {
    // Do not show raw database errors to the browser.
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => false,
        'message' => 'Database connection failed. Start MySQL and check config/db.php.'
    ]);
    exit;
}
