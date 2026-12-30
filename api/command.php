<?php
declare(strict_types=1);

/* Queue a pump command from a logged-in AquaSense user.
   POST api/command.php   body: {"action":"on"} or "off" or "auto"
   Optional body field: {"tank_id":2} to target the device connected to that tank. */

require __DIR__ . '/common.php';

need_method('POST');
need_login();

$input = read_json();
$action = $input['action'] ?? '';
if (!in_array($action, ['on', 'off', 'auto'], true)) {
    send(422, ['ok' => false, 'error' => 'Action must be on, off or auto']);
}

$role = $_SESSION['role'] ?? '';
$userId = (int) ($_SESSION['user_id'] ?? 0);

$hasTankId = isset($input['tank_id']) && $input['tank_id'] !== '' && $input['tank_id'] !== 0;
if (!$hasTankId && $role === 'user') {
    send(422, ['ok' => false, 'error' => 'Choose one of your assigned tanks']);
}

$tankId = null;
if ($hasTankId) {
    $tankId = filter_var($input['tank_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$tankId) {
        send(422, ['ok' => false, 'error' => 'Invalid tank ID']);
    }

    $tank = tank_by_id($tankId);
    if (!$tank || (int) $tank['is_active'] !== 1) {
        send(404, ['ok' => false, 'error' => 'Tank not found or inactive']);
    }

    $deviceStmt = db()->prepare('SELECT id FROM iot_devices WHERE tank_id = ? LIMIT 1');
    $deviceStmt->execute([$tankId]);
    if (!$deviceStmt->fetch()) {
        send(422, ['ok' => false, 'error' => 'No IoT device is connected to this tank']);
    }
} else {
    $tankId = latest_status_tank_id();
}

if ($tankId === null) {
    send(422, ['ok' => false, 'error' => 'No tank is connected to an IoT device']);
}

if ($role === 'user') {
    $assignedStmt = db()->prepare('SELECT 1 FROM tank_assignments WHERE tank_id = ? AND user_id = ? LIMIT 1');
    $assignedStmt->execute([$tankId, $userId]);
    if (!$assignedStmt->fetchColumn()) {
        send(403, ['ok' => false, 'error' => 'You can only control tanks assigned to you']);
    }
}

if (!tank_status($tankId)['online']) {
    send(409, ['ok' => false, 'error' => 'The tank is offline. Command not sent.']);
}

// Only the newest command for this tank counts.
db()->prepare("UPDATE commands SET status = 'expired' WHERE status = 'pending' AND tank_id = ?")
    ->execute([$tankId]);
db()->prepare('INSERT INTO commands (tank_id, action) VALUES (?, ?)')
    ->execute([$tankId, $action]);

send(201, ['ok' => true, 'id' => (int) db()->lastInsertId(), 'tank_id' => $tankId]);
