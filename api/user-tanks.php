<?php
session_start();

header('Content-Type: application/json');

require_once __DIR__ . '/../config/db.php';

function respond($success, $message, $data = null, $status = 200) {
    http_response_code($status);

    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);

    exit;
}

// Only logged-in normal users can access this API
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'user'
) {
    respond(false, 'Unauthorized access.', null, 401);
}

try {

    $userId = $_SESSION['user_id'];

    $stmt = $pdo->prepare("
        SELECT
            t.id,
            t.tank_code,
            t.tank_name,
            t.capacity_liters,
            t.height_cm,
            t.breadth_cm,
            t.width_cm,
            t.pump_on_level,
            t.pump_off_level,
            t.location,
            t.description,
            t.is_active,
            ta.assigned_at
        FROM tank_assignments ta
        INNER JOIN tanks t ON t.id = ta.tank_id
        WHERE ta.user_id = ?
        AND t.is_active = 1
        ORDER BY ta.assigned_at DESC
    ");

    $stmt->execute([$userId]);

    $tanks = $stmt->fetchAll(PDO::FETCH_ASSOC);

    respond(true, 'Your assigned tanks loaded successfully.', $tanks);

} catch (PDOException $e) {

    error_log($e->getMessage());

    respond(false, 'Unable to load your tanks.', null, 500);
}
