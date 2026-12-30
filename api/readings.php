<?php
// ESP32 firmware sends X-Device-Key instead of a PHP login session.
// Response matches the sample: {"ok":true,"command":{"id":7,"action":"on"} or null}.
if (isset($_SERVER['HTTP_X_DEVICE_KEY'])) {
    require __DIR__ . '/common.php';

    $device = device_by_key((string) $_SERVER['HTTP_X_DEVICE_KEY']);

    if (!$device || (int) $device['is_active'] !== 1) {
        send(401, ['ok' => false, 'error' => 'Device key is not linked to an active tank']);
    }

    // GET /api/readings.php with X-Device-Key returns the linked tank settings.
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        send(200, [
            'ok' => true,
            'tank' => tank_settings_payload($device),
        ]);
    }

    need_method('POST');

    $in = read_json();
    $number = fn($name, $max) => filter_var($in[$name] ?? null, FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 0, 'max_range' => $max]]);
    $level = $number('level', 100);
    $distance = $number('distance_mm', 7000);
    $pump = $number('pump', 1);
    $fault = $number('fault', 2);
    $mode = $in['mode'] ?? '';

    if (in_array(false, [$level, $distance, $pump, $fault], true)
        || !in_array($mode, ['auto', 'on', 'off'], true)) {
        send(422, ['ok' => false, 'error' => 'Invalid reading']);
    }

    // The device key selects its one linked tank and that tank's dimensions.
    $tankId = (int) $device['tank_id'];
    $tank = $device;

    // Recalculate from the DB tank height when a real distance reading is present.
    $computedLevel = $distance > 0 ? tank_level_from_distance($tank, $distance) : null;
    if ($computedLevel !== null) {
        $level = $computedLevel;
    }

    // 1. Save the latest state for this tank.
    $pdo->prepare('INSERT INTO tank_status (tank_id) VALUES (?)
                   ON DUPLICATE KEY UPDATE tank_id = VALUES(tank_id)')
        ->execute([$tankId]);
    $old = tank_status($tankId);
    $pdo->prepare('UPDATE tank_status SET level = ?, distance_mm = ?, pump = ?,
                   mode = ?, fault = ?, last_seen = NOW() WHERE tank_id = ?')
        ->execute([$level, $distance, $pump, $mode, $fault, $tankId]);
    $pdo->prepare('UPDATE iot_devices SET last_seen = NOW() WHERE id = ?')
        ->execute([(int) $device['device_id']]);

    // 2. Add to the device history once a minute, or when pump or fault changes.
    $recentStmt = $pdo->prepare('SELECT 1 FROM readings
                                 WHERE tank_id = ? AND recorded_at > NOW() - INTERVAL 60 SECOND LIMIT 1');
    $recentStmt->execute([$tankId]);
    $recent = $recentStmt->fetch();
    $saveHistory = !$recent || (int) $old['pump'] !== $pump || (int) $old['fault'] !== $fault;
    if ($saveHistory) {
        $pdo->prepare('INSERT INTO readings (tank_id, level, distance_mm, pump, mode, fault)
                       VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$tankId, $level, $distance, $pump, $mode, $fault]);
    }

    // 3. Mirror real ESP32 levels into AquaSense tank_readings so dashboards,
    //    reports and alerts work with physical sensor data too.
    $previousStmt = $pdo->prepare('SELECT water_level_percent FROM tank_readings
                                   WHERE tank_id = ? ORDER BY id DESC LIMIT 1');
    $previousStmt->execute([$tankId]);
    $previousLevel = $previousStmt->fetchColumn();
    $lowLevel = (int) $tank['pump_on_level'];
    $highLevel = (int) $tank['pump_off_level'];
    $previousBand = $previousLevel !== false ? water_alert_band((float) $previousLevel, $lowLevel, $highLevel) : 'normal';
    $currentBand = water_alert_band((float) $level, $lowLevel, $highLevel);

    if ($saveHistory || $currentBand !== $previousBand) {
        $volume = tank_volume_liters($tank, (float) $level);
        $insert = $pdo->prepare('INSERT INTO tank_readings
            (tank_id, water_level_percent, water_volume_liters, source)
            VALUES (?, ?, ?, \'esp32\')');
        $insert->execute([$tankId, $level, $volume]);
        $readingId = (int) $pdo->lastInsertId();

        if ($currentBand !== 'normal' && $currentBand !== $previousBand) {
            $title = $currentBand === 'low_water' ? 'Low Water Level Alert' : 'Tank Almost Full Alert';
            $message = $currentBand === 'low_water'
                ? $tank['tank_name'] . ' has only ' . $level . '% water remaining.'
                : $tank['tank_name'] . ' is almost full at ' . $level . '%.';

            $usersStmt = $pdo->prepare('SELECT user_id FROM tank_assignments WHERE tank_id = ?');
            $usersStmt->execute([$tankId]);
            $notify = $pdo->prepare('INSERT INTO notifications
                (user_id, tank_id, reading_id, alert_type, title, message)
                VALUES (?, ?, ?, ?, ?, ?)');

            foreach ($usersStmt->fetchAll(PDO::FETCH_COLUMN) as $assignedUserId) {
                $notify->execute([$assignedUserId, $tankId, $readingId, $currentBand, $title, $message]);
            }
        }
    }

    // 4. Confirm the command the ESP32 acknowledged, then return the newest pending
    //    command for this tank plus the tank settings the device should use.
    $pdo->prepare("UPDATE commands SET status = 'done' WHERE id = ? AND tank_id = ? AND status = 'pending'")
        ->execute([(int) ($in['ack'] ?? 0), $tankId]);

    expire_old_commands($tankId);
    $pendingStmt = $pdo->prepare("SELECT id, action FROM commands
                                  WHERE tank_id = ? AND status = 'pending'
                                  ORDER BY id DESC LIMIT 1");
    $pendingStmt->execute([$tankId]);
    $pending = $pendingStmt->fetch();

    $command = $pending ? ['id' => (int) $pending['id'], 'action' => $pending['action']] : null;
    send(200, [
        'ok' => true,
        'command' => $command,
        'tank' => tank_settings_payload($tank),
    ]);
}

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
                    t.height_cm,
                    t.breadth_cm,
                    t.width_cm,
                    t.pump_on_level,
                    t.pump_off_level,
                    t.location,
                    r.water_level_percent,
                    r.water_volume_liters,
                    r.source,
                    r.recorded_at,
                    ts.level AS live_level,
                    ts.distance_mm AS live_distance_mm,
                    ts.pump AS pump,
                    ts.mode AS mode,
                    ts.fault AS fault,
                    ts.last_seen AS live_last_seen,
                    COALESCE(ts.last_seen >= NOW() - INTERVAL 10 SECOND, 0) AS online,
                    d.device_key AS device_key,
                    d.device_name AS device_name
                FROM tanks t
                LEFT JOIN tank_status ts ON ts.tank_id = t.id
                LEFT JOIN iot_devices d ON d.tank_id = t.id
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
                    t.height_cm,
                    t.breadth_cm,
                    t.width_cm,
                    t.pump_on_level,
                    t.pump_off_level,
                    t.location,
                    r.water_level_percent,
                    r.water_volume_liters,
                    r.source,
                    r.recorded_at,
                    ts.level AS live_level,
                    ts.distance_mm AS live_distance_mm,
                    ts.pump AS pump,
                    ts.mode AS mode,
                    ts.fault AS fault,
                    ts.last_seen AS live_last_seen,
                    COALESCE(ts.last_seen >= NOW() - INTERVAL 10 SECOND, 0) AS online,
                    d.device_key AS device_key,
                    d.device_name AS device_name
                FROM tank_assignments ta
                INNER JOIN tanks t ON t.id = ta.tank_id
                LEFT JOIN tank_status ts ON ts.tank_id = t.id
                LEFT JOIN iot_devices d ON d.tank_id = t.id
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
            SELECT id, tank_name, capacity_liters, height_cm, breadth_cm, width_cm,
                   pump_on_level, pump_off_level
            FROM tanks
            WHERE id = ? AND is_active = 1
        ");

        $tankStmt->execute([$tankId]);
        $tank = $tankStmt->fetch(PDO::FETCH_ASSOC);

        if (!$tank) {
            respond(false, 'Tank not found or inactive.', null, 404);
        }

        
// Calculate water volume from capacity, or from tank dimensions when capacity is not set
$capacity = (float) $tank['capacity_liters'];
if ($capacity <= 0) {
    $height = (float) $tank['height_cm'];
    $breadth = (float) $tank['breadth_cm'];
    $width = (float) $tank['width_cm'];
    if ($height > 0 && $breadth > 0 && $width > 0) {
        $capacity = ($height * $breadth * $width) / 1000;
    }
}
$volume = ($capacity * $level) / 100;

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
$lowLevel = (int) $tank['pump_on_level'];
$highLevel = (int) $tank['pump_off_level'];
$previousStatus = 'normal';

if ($previousLevel !== false) {
    if ((float) $previousLevel <= $lowLevel) {
        $previousStatus = 'low_water';
    } elseif ((float) $previousLevel >= $highLevel) {
        $previousStatus = 'tank_full';
    }
}

$currentStatus = 'normal';

if ($level <= $lowLevel) {
    $currentStatus = 'low_water';
} elseif ($level >= $highLevel) {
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
