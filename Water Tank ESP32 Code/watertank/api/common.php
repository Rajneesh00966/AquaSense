<?php
// Shared by all endpoints
require __DIR__ . '/../config.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

function send(int $code, array $data): never {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

set_exception_handler(function (Throwable $e) {
    error_log($e->getMessage());
    send(500, ['ok' => false, 'error' => 'Server error']);
});

function db(): PDO {
    static $pdo;
    return $pdo ??= new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
         PDO::ATTR_EMULATE_PREPARES => false]
    );
}

function need_method(string $method): void {
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        send(405, ['ok' => false, 'error' => "Use $method"]);
    }
}

function read_json(): array {
    if (!str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
        send(415, ['ok' => false, 'error' => 'Send JSON']);
    }
    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) send(400, ['ok' => false, 'error' => 'Invalid JSON']);
    return $data;
}

function start_session(): void {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict',
                               'secure' => !empty($_SERVER['HTTPS'])]);
    session_start();
}

// If your web application already has a login, check it here instead
function need_login(): void {
    start_session();
    if (empty($_SESSION['logged_in'])) {
        send(401, ['ok' => false, 'error' => 'Please log in']);
    }
    session_write_close();
}

// The device counts as online if it sent data in the last 10 seconds
function tank_status(): array {
    return db()->query(
        'SELECT level, distance_mm, pump, mode, fault,
                TIMESTAMPDIFF(SECOND, last_seen, NOW()) AS seconds_ago,
                COALESCE(last_seen >= NOW() - INTERVAL 10 SECOND, 0) AS online
         FROM tank_status WHERE id = 1')->fetch();
}

// A command that waited too long must never start the motor later
function expire_old_commands(): void {
    db()->exec("UPDATE commands SET status = 'expired'
                WHERE status = 'pending' AND created_at < NOW() - INTERVAL 30 SECOND");
}
