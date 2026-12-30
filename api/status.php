<?php
declare(strict_types=1);

/* Latest device state and last pump command.
   GET api/status.php            latest state and last command
   GET api/status.php?hours=6    same, plus history from the sample readings table */

require __DIR__ . '/common.php';

need_method('GET');
need_login();
expire_old_commands();

$now = tank_status();
$lastStmt = db()->query('SELECT id, action, status FROM commands ORDER BY id DESC LIMIT 1');
$last = $lastStmt->fetch();

$command = null;
if ($last) {
    $command = [
        'id' => (int) $last['id'],
        'action' => $last['action'],
        'status' => $last['status'],
    ];
}

$out = [
    'ok' => true,
    'online' => (bool) $now['online'],
    'seconds_ago' => $now['seconds_ago'] !== null ? (int) $now['seconds_ago'] : null,
    'level' => (int) $now['level'],
    'distance_cm' => round(((int) $now['distance_mm']) / 10, 1),
    'pump' => (bool) $now['pump'],
    'mode' => $now['mode'],
    'fault' => (int) $now['fault'],
    'command' => $command,
];

if (isset($_GET['hours'])) {
    $hours = max(1, min(24, (int) $_GET['hours']));
    // Native PDO prepares cannot bind a placeholder inside INTERVAL, so use the validated integer.
    $q = db()->query("SELECT UNIX_TIMESTAMP(recorded_at) AS time, level, pump
                      FROM readings WHERE recorded_at > NOW() - INTERVAL {$hours} HOUR
                      ORDER BY recorded_at, id");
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
