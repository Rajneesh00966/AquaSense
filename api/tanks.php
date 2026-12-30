<?php
session_start();

header('Content-Type: application/json');

require_once __DIR__ . '/../config/db.php';

// Send JSON response
function respond($success, $message, $data = null, $status = 200) {
    http_response_code($status);

    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);

    exit;
}

// Check admin login
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    respond(false, 'Unauthorized access. Admin login required.', null, 401);
}

$method = $_SERVER['REQUEST_METHOD'];

// Read JSON input
$input = json_decode(file_get_contents('php://input'), true) ?? [];

function valid_positive($value) {
    return is_numeric($value) && (float) $value > 0;
}

function tank_payload($input) {
    $tank_code = trim((string) ($input['tank_code'] ?? ''));
    $tank_name = trim((string) ($input['tank_name'] ?? ''));
    $height = $input['height_cm'] ?? null;
    $breadth = $input['breadth_cm'] ?? null;
    $width = $input['width_cm'] ?? null;
    $pumpOn = array_key_exists('pump_on_level', $input) && $input['pump_on_level'] !== ''
        ? filter_var($input['pump_on_level'], FILTER_VALIDATE_INT)
        : 20;
    $pumpOff = array_key_exists('pump_off_level', $input) && $input['pump_off_level'] !== ''
        ? filter_var($input['pump_off_level'], FILTER_VALIDATE_INT)
        : 90;
    $location = trim((string) ($input['location'] ?? ''));
    $description = trim((string) ($input['description'] ?? ''));
    $capacity = $input['capacity_liters'] ?? null;

    if (
        $tank_code === '' ||
        $tank_name === '' ||
        $location === '' ||
        !valid_positive($height) ||
        !valid_positive($breadth) ||
        !valid_positive($width) ||
        $pumpOn === false ||
        $pumpOff === false ||
        $pumpOn < 0 ||
        $pumpOff > 100 ||
        $pumpOn >= $pumpOff
    ) {
        return null;
    }

    if ($capacity === null || $capacity === '') {
        $capacity = ((float) $height * (float) $breadth * (float) $width) / 1000;
    }

    if (!valid_positive($capacity)) {
        return null;
    }

    return [
        'tank_code' => $tank_code,
        'tank_name' => $tank_name,
        'capacity_liters' => (float) $capacity,
        'height_cm' => (float) $height,
        'breadth_cm' => (float) $breadth,
        'width_cm' => (float) $width,
        'pump_on_level' => (int) $pumpOn,
        'pump_off_level' => (int) $pumpOff,
        'location' => $location,
        'description' => $description,
        'device_key' => trim((string) ($input['device_key'] ?? '')),
        'device_name' => trim((string) ($input['device_name'] ?? '')),
        'device_key_provided' => array_key_exists('device_key', $input),
    ];
}

try {

    // GET: Fetch all tanks with their linked IoT device
    if ($method === 'GET') {

        $stmt = $pdo->query("
            SELECT
                t.*,
                d.id AS device_id,
                d.device_name,
                d.device_key,
                d.last_seen AS device_last_seen
            FROM tanks t
            LEFT JOIN iot_devices d ON d.tank_id = t.id
            ORDER BY t.created_at DESC
        ");

        $tanks = $stmt->fetchAll(PDO::FETCH_ASSOC);

        respond(true, 'Tanks fetched successfully.', $tanks);
    }

    // POST: Add a new tank and optionally link one IoT device to it
    if ($method === 'POST') {

        $tank = tank_payload($input);

        if (!$tank) {
            respond(false, 'Please provide valid tank details, including height, breadth, width and pump levels.', null, 422);
        }

        if ($tank['device_key'] !== '' && strlen($tank['device_key']) > 128) {
            respond(false, 'Device key is too long.', null, 422);
        }

        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare("
                INSERT INTO tanks
                (tank_code, tank_name, capacity_liters, height_cm, breadth_cm, width_cm,
                 pump_on_level, pump_off_level, location, description)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $tank['tank_code'],
                $tank['tank_name'],
                $tank['capacity_liters'],
                $tank['height_cm'],
                $tank['breadth_cm'],
                $tank['width_cm'],
                $tank['pump_on_level'],
                $tank['pump_off_level'],
                $tank['location'],
                $tank['description']
            ]);

            $tankId = (int) $pdo->lastInsertId();

            if ($tank['device_key'] !== '') {
                $deviceName = $tank['device_name'] !== '' ? $tank['device_name'] : $tank['tank_name'] . ' ESP32';
                $deviceStmt = $pdo->prepare("
                    INSERT INTO iot_devices (device_name, device_key, tank_id)
                    VALUES (?, ?, ?)
                ");
                $deviceStmt->execute([$deviceName, $tank['device_key'], $tankId]);
            }

            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        respond(true, 'Tank added successfully.', [
            'id' => $tankId
        ], 201);
    }

    // PUT: Update an existing tank and its linked IoT device
    if ($method === 'PUT') {

        $id = filter_var($input['id'] ?? 0, FILTER_VALIDATE_INT);
        $tank = tank_payload($input);

        if (!$id || $id <= 0 || !$tank) {
            respond(false, 'Please provide valid tank details, including height, breadth, width and pump levels.', null, 422);
        }

        if ($tank['device_key'] !== '' && strlen($tank['device_key']) > 128) {
            respond(false, 'Device key is too long.', null, 422);
        }

        $existsStmt = $pdo->prepare("SELECT id FROM tanks WHERE id = ?");
        $existsStmt->execute([$id]);

        if (!$existsStmt->fetch()) {
            respond(false, 'Tank not found.', null, 404);
        }

        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare("
                UPDATE tanks
                SET tank_code = ?,
                    tank_name = ?,
                    capacity_liters = ?,
                    height_cm = ?,
                    breadth_cm = ?,
                    width_cm = ?,
                    pump_on_level = ?,
                    pump_off_level = ?,
                    location = ?,
                    description = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $tank['tank_code'],
                $tank['tank_name'],
                $tank['capacity_liters'],
                $tank['height_cm'],
                $tank['breadth_cm'],
                $tank['width_cm'],
                $tank['pump_on_level'],
                $tank['pump_off_level'],
                $tank['location'],
                $tank['description'],
                $id
            ]);

            $deviceStmt = $pdo->prepare("SELECT id FROM iot_devices WHERE tank_id = ? LIMIT 1");
            $deviceStmt->execute([$id]);
            $existingDevice = $deviceStmt->fetch();

            // Only change the device link when the client sends the device_key field.
            if ($tank['device_key_provided']) {
                if ($tank['device_key'] !== '') {
                    $deviceName = $tank['device_name'] !== ''
                        ? $tank['device_name']
                        : $tank['tank_name'] . ' ESP32';

                    if ($existingDevice) {
                        $updateDevice = $pdo->prepare("
                            UPDATE iot_devices
                            SET device_name = ?, device_key = ?
                            WHERE id = ?
                        ");
                        $updateDevice->execute([$deviceName, $tank['device_key'], (int) $existingDevice['id']]);
                    } else {
                        $insertDevice = $pdo->prepare("
                            INSERT INTO iot_devices (device_name, device_key, tank_id)
                            VALUES (?, ?, ?)
                        ");
                        $insertDevice->execute([$deviceName, $tank['device_key'], $id]);
                    }
                } elseif ($existingDevice) {
                    $deleteDevice = $pdo->prepare("DELETE FROM iot_devices WHERE id = ?");
                    $deleteDevice->execute([(int) $existingDevice['id']]);
                }
            }

            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        respond(true, 'Tank updated successfully.');
    }

    // DELETE: Delete a tank (its device, readings, assignments and commands cascade)
    if ($method === 'DELETE') {

        $id = $input['id'] ?? 0;

        if (!filter_var($id, FILTER_VALIDATE_INT) || $id <= 0) {
            respond(false, 'Invalid tank ID.', null, 422);
        }

        $stmt = $pdo->prepare("DELETE FROM tanks WHERE id = ?");
        $stmt->execute([$id]);

        if ($stmt->rowCount() === 0) {
            respond(false, 'Tank not found.', null, 404);
        }

        respond(true, 'Tank deleted successfully.');
    }

    respond(false, 'Method not allowed.', null, 405);

} catch (PDOException $e) {

    if ($e->getCode() === '23000') {
        $message = str_contains($e->getMessage(), 'device_key')
            ? 'This IoT device key is already linked to another tank.'
            : 'This tank code already exists.';
        respond(false, $message, null, 409);
    }

    error_log($e->getMessage());

    respond(false, 'A database error occurred.', null, 500);
}
