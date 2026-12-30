<?php
// GET /api/status.php            latest state and last command
// GET /api/status.php?hours=6    the same, with the history
require __DIR__ . '/common.php';
need_method('GET');
need_login();
expire_old_commands();

$now = tank_status();
$last = db()->query('SELECT id, action, status FROM commands ORDER BY id DESC LIMIT 1')->fetch();
$out = [
    'ok'          => true,
    'online'      => (bool)$now['online'],
    'seconds_ago' => $now['seconds_ago'],
    'level'       => $now['level'],
    'distance_cm' => $now['distance_mm'] / 10,
    'pump'        => (bool)$now['pump'],
    'mode'        => $now['mode'],
    'fault'       => $now['fault'],
    'command'     => $last ?: null,
];

if (isset($_GET['hours'])) {
    $hours = max(1, min(24, (int)$_GET['hours']));
    $q = db()->prepare('SELECT UNIX_TIMESTAMP(recorded_at) AS time, level, pump
                        FROM readings WHERE recorded_at > NOW() - INTERVAL ? HOUR
                        ORDER BY recorded_at, id');
    $q->execute([$hours]);
    $out['history'] = $q->fetchAll();
}
send(200, $out);
