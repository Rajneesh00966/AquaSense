
<?php
session_start();

header('Content-Type: application/json');

require_once __DIR__ . '/../config/db.php';

function respond($success, $message, $data = null, $status = 200)
{
    http_response_code($status);

    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);

    exit;
}

if (!isset($_SESSION['user_id'])) {
    respond(false, 'Please log in first.', null, 401);
}

$userId = (int) $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';

if (!in_array($role, ['admin', 'user'], true)) {
    respond(false, 'Access denied.', null, 403);
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    respond(false, 'Method not allowed.', null, 405);
}

// Default report period: last 7 days
$startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-6 days'));
$endDate = $_GET['end_date'] ?? date('Y-m-d');

// Validate date format
$start = DateTime::createFromFormat('!Y-m-d', $startDate);
$end = DateTime::createFromFormat('!Y-m-d', $endDate);

if (
    !$start || $start->format('Y-m-d') !== $startDate ||
    !$end || $end->format('Y-m-d') !== $endDate
) {
    respond(false, 'Invalid date format. Use YYYY-MM-DD.', null, 422);
}

if ($startDate > $endDate) {
    respond(false, 'Start date cannot be after end date.', null, 422);
}

$tankId = null;

if (isset($_GET['tank_id']) && $_GET['tank_id'] !== '') {
    $tankId = filter_var($_GET['tank_id'], FILTER_VALIDATE_INT);

    if (!$tankId || $tankId < 1) {
        respond(false, 'Invalid tank ID.', null, 422);
    }
}

try {

    $sql = "
        SELECT
            r.id,
            r.tank_id,
            t.tank_name,
            t.tank_code,
            t.capacity_liters,
            r.water_level_percent,
            r.water_volume_liters,
            r.source,
            r.recorded_at
        FROM tank_readings r
        INNER JOIN tanks t ON t.id = r.tank_id
    ";

    $conditions = [
        "t.is_active = 1",
        "r.recorded_at >= ?",
        "r.recorded_at < DATE_ADD(?, INTERVAL 1 DAY)"
    ];

    $params = [
        $startDate,
        $endDate
    ];

    // Users can only see their assigned tanks
    if ($role === 'user') {
        $conditions[] = "
            EXISTS (
                SELECT 1
                FROM tank_assignments ta
                WHERE ta.tank_id = t.id
                AND ta.user_id = ?
            )
        ";

        $params[] = $userId;
    }

    // Optional tank filter
    if ($tankId !== null) {
        $conditions[] = "t.id = ?";
        $params[] = $tankId;
    }

    $sql .= " WHERE " . implode(" AND ", $conditions);
    $sql .= " ORDER BY r.recorded_at ASC, r.id ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $readings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate report summary
    $levels = array_map(
        'floatval',
        array_column($readings, 'water_level_percent')
    );

    $volumes = array_map(
        'floatval',
        array_column($readings, 'water_volume_liters')
    );

    $summary = [
        'total_readings' => count($readings),
        'average_level' => count($levels)
            ? round(array_sum($levels) / count($levels), 2)
            : 0,
        'highest_level' => count($levels)
            ? max($levels)
            : 0,
        'lowest_level' => count($levels)
            ? min($levels)
            : 0,
        'average_volume' => count($volumes)
            ? round(array_sum($volumes) / count($volumes), 2)
            : 0
    ];

    respond(true, 'Report generated successfully.', [
        'period' => [
            'start_date' => $startDate,
            'end_date' => $endDate
        ],
        'summary' => $summary,
        'readings' => $readings
    ]);

} catch (PDOException $e) {
    error_log($e->getMessage());

    respond(false, 'A database error occurred while generating the report.', null, 500);
}
