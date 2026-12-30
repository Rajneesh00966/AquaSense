<?php
declare(strict_types=1);

/* Latest device state and last pump command.
   GET api/status.php              latest state and last command
   GET api/status.php?tank_id=2    state and command for one tank's device
   GET api/status.php?hours=6      same, plus history from the readings table */

require __DIR__ . '/common.php';

need_method('GET');
need_login();

$tankId = null;
if (isset($_GET['tank_id']) && $_GET['tank_id'] !== '') {
    $tankId = filter_var($_GET['tank_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$tankId) {
        send(422, ['ok' => false, 'error' => 'Invalid tank ID']);
    }
    if (!tank_by_id($tankId)) {
        send(404, ['ok' => false, 'error' => 'Tank not found']);
    }
}

expire_old_commands($tankId);

$now = tank_status($tankId);
$effectiveTankId = $tankId ?? ($now['tank_id'] !== null ? (int) $now['tank_id'] : null);

if ($effectiveTankId !== null) {
    $lastStmt = db()->prepare('SELECT id, action, status FROM commands
                               WHERE tank_id = ? ORDER BY id DESC LIMIT 1');
    $lastStmt->execute([$effectiveTankId]);
} else {
    $lastStmt = db()->query('SELECT id, action, status FROM commands ORDER BY id DESC LIMIT 1');
}
$last = $lastStmt->fetch();

$command = null;
if ($last) {
    $command = [
        'id' => (int) $last['id'],
        'action' => $last['action'],
        'status' => $last['status'],
    ];
}

$tank = $effectiveTankId !== null ? tank_by_id($effectiveTankId) : null;

$out = [
    'ok' => true,
    'tank_id' => $effectiveTankId,
    'online' => (bool) $now['online'],
    'seconds_ago' => $now['seconds_ago'] !== null ? (int) $now['seconds_ago'] : null,
    'level' => (int) $now['level'],
    'distance_cm' => round(((int) $now['distance_mm']) / 10, 1),
    'pump' => (bool) $now['pump'],
    'mode' => $now['mode'],
    'fault' => (int) $now['fault'],
    'command' => $command,
    'tank' => $tank ? tank_settings_payload($tank) : null,
];

if (isset($_GET['hours'])) {
    $hours = max(1, min(24, (int) $_GET['hours']));
    // Native PDO prepares cannot bind a placeholder inside INTERVAL, so use the validated integer.
    if ($effectiveTankId !== null) {
        $stmt = db()->prepare("SELECT UNIX_TIMESTAMP(recorded_at) AS time, level, pump
                               FROM readings
                               WHERE tank_id = ? AND recorded_at > NOW() - INTERVAL {$hours} HOUR
                               ORDER BY recorded_at, id");
        $stmt->execute([$effectiveTankId]);
        $q = $stmt;
    } else {
        $q = db()->query("SELECT UNIX_TIMESTAMP(recorded_at) AS time, level, pump
                          FROM readings WHERE recorded_at > NOW() - INTERVAL {$hours} HOUR
                          ORDER BY recorded_at, id");
    }

    $history = [];
    foreach ($q->fetchAll() as $row) {
        $history[] = [
            'time' => (int) $row['time'],
            'level' => (int) $row['level'],
            'pump' => (int) $row['pump'],
        ];
    }
    $out['history'] = $history;
}

send(200, $out);
