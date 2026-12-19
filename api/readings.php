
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

// Check login
if (!isset($_SESSION['user_id'])) {
    respond(false, 'Please log in first.', null, 401);
}

$role = $_SESSION['role'] ?? '';
$userId = (int) $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

try {

    // GET: Retrieve the latest readings
    if ($method === 'GET') {

        if ($role === 'admin') {
            $sql = "
                SELECT
                    t.id,
                    t.tank_code,
                    t.tank_name,
                    t.capacity_liters,
                    t.location,
                    r.water_level_percent,
                    r.water_volume_liters,
                    r.source,
                    r.recorded_at
                FROM tanks t
                LEFT JOIN tank_readings r
                    ON r.id = (
                        SELECT r2.id
                        FROM tank_readings r2
                        WHERE r2.tank_id = t.id
                        ORDER BY r2.recorded_at DESC, r2.id DESC
                        LIMIT 1
                    )
                WHERE t.is_active = 1
                ORDER BY t.id DESC
            ";

            $stmt = $pdo->query($sql);

        } elseif ($role === 'user') {

            $sql = "
                SELECT
                    t.id,
                    t.tank_code,
                    t.tank_name,
                    t.capacity_liters,
                    t.location,
                    r.water_level_percent,
                    r.water_volume_liters,
                    r.source,
                    r.recorded_at
                FROM tank_assignments ta
                INNER JOIN tanks t ON t.id = ta.tank_id
                LEFT JOIN tank_readings r
                    ON r.id = (
                        SELECT r2.id
                        FROM tank_readings r2
                        WHERE r2.tank_id = t.id
                        ORDER BY r2.recorded_at DESC, r2.id DESC
                        LIMIT 1
                    )
                WHERE ta.user_id = ?
                  AND t.is_active = 1
                ORDER BY t.id DESC
            ";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([$userId]);

        } else {
            respond(false, 'Access denied.', null, 403);
        }

        respond(true, 'Water readings loaded successfully.', $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    // POST: Save a simulated water reading
    if ($method === 'POST') {

        if ($role !== 'admin') {
            respond(false, 'Only administrators can generate simulated readings.', null, 403);
        }

        $input = json_decode(file_get_contents('php://input'), true);

        $tankId = filter_var($input['tank_id'] ?? null, FILTER_VALIDATE_INT);
        $level = $input['water_level_percent'] ?? null;

        if (!$tankId || !is_numeric($level)) {
            respond(false, 'Please provide a valid tank and water level.', null, 422);
        }

        $level = (float) $level;

        if ($level < 0 || $level > 100) {
            respond(false, 'Water level must be between 0 and 100.', null, 422);
        }

                // Find tank details
        $tankStmt = $pdo->prepare("
            SELECT id, tank_name, capacity_liters
            FROM tanks
            WHERE id = ? AND is_active = 1
        ");

        $tankStmt->execute([$tankId]);
        $tank = $tankStmt->fetch(PDO::FETCH_ASSOC);

        if (!$tank) {
            respond(false, 'Tank not found or inactive.', null, 404);
        }

        
// Calculate water volume
$volume = ((float) $tank['capacity_liters'] * $level) / 100;

// Get the previous water level before saving this reading
$previousStmt = $pdo->prepare("
    SELECT water_level_percent
    FROM tank_readings
    WHERE tank_id = ?
    ORDER BY id DESC
    LIMIT 1
");

$previousStmt->execute([$tankId]);
$previousLevel = $previousStmt->fetchColumn();

// Determine previous and current alert conditions
$previousStatus = 'normal';

if ($previousLevel !== false) {
    if ((float) $previousLevel <= 20) {
        $previousStatus = 'low_water';
    } elseif ((float) $previousLevel >= 90) {
        $previousStatus = 'tank_full';
    }
}

$currentStatus = 'normal';

if ($level <= 20) {
    $currentStatus = 'low_water';
} elseif ($level >= 90) {
    $currentStatus = 'tank_full';
}

// Save the new reading
$insert = $pdo->prepare("
    INSERT INTO tank_readings
        (tank_id, water_level_percent, water_volume_liters, source)
    VALUES (?, ?, ?, 'simulation')
");

$insert->execute([$tankId, $level, $volume]);

$readingId = $pdo->lastInsertId();

// Generate notifications only when entering a warning condition
if ($currentStatus !== 'normal' && $currentStatus !== $previousStatus) {

    if ($currentStatus === 'low_water') {
        $title = 'Low Water Level Alert';
        $message = $tank['tank_name'] .
            ' has only ' . $level . '% water remaining.';
    } else {
        $title = 'Tank Almost Full Alert';
        $message = $tank['tank_name'] .
            ' is almost full at ' . $level . '%.';
    }

    // Notify every user assigned to this tank
    $usersStmt = $pdo->prepare("
        SELECT user_id
        FROM tank_assignments
        WHERE tank_id = ?
    ");

    $usersStmt->execute([$tankId]);
    $assignedUsers = $usersStmt->fetchAll(PDO::FETCH_COLUMN);

    $notificationStmt = $pdo->prepare("
        INSERT INTO notifications
            (user_id, tank_id, reading_id, alert_type, title, message)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    foreach ($assignedUsers as $assignedUserId) {
        $notificationStmt->execute([
            $assignedUserId,
            $tankId,
            $readingId,
            $currentStatus,
            $title,
            $message
        ]);
    }
}


        respond(true, 'Water reading saved successfully.', [
            'tank_id' => $tankId,
            'water_level_percent' => $level,
            'water_volume_liters' => round($volume, 2)
        ]);
    }

    respond(false, 'Method not allowed.', null, 405);

} catch (PDOException $e) {
    error_log($e->getMessage());
    respond(false, 'A database error occurred.', null, 500);
}
