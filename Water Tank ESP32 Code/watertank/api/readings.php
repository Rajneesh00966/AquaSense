<?php
// POST /api/readings.php   called by the ESP32 every 2 seconds
require __DIR__ . '/common.php';
need_method('POST');

if (!hash_equals(DEVICE_KEY, $_SERVER['HTTP_X_DEVICE_KEY'] ?? '')) {
    send(401, ['ok' => false, 'error' => 'Wrong device key']);
}

$in = read_json();
$number = fn($name, $max) => filter_var($in[$name] ?? null, FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 0, 'max_range' => $max]]);
$level    = $number('level', 100);
$distance = $number('distance_mm', 7000);
$pump     = $number('pump', 1);
$fault    = $number('fault', 2);
$mode     = $in['mode'] ?? '';
if (in_array(false, [$level, $distance, $pump, $fault], true)
    || !in_array($mode, ['auto', 'on', 'off'], true)) {
    send(422, ['ok' => false, 'error' => 'Invalid reading']);
}

// 1. Save the latest state
$old = tank_status();
db()->prepare('UPDATE tank_status SET level = ?, distance_mm = ?, pump = ?,
               mode = ?, fault = ?, last_seen = NOW() WHERE id = 1')
    ->execute([$level, $distance, $pump, $mode, $fault]);

// 2. Add to the history once a minute, or when the pump or fault changes
$recent = db()->query('SELECT 1 FROM readings
                       WHERE recorded_at > NOW() - INTERVAL 60 SECOND LIMIT 1')->fetch();
if (!$recent || $old['pump'] != $pump || $old['fault'] != $fault) {
    db()->prepare('INSERT INTO readings (level, distance_mm, pump, mode, fault)
                   VALUES (?, ?, ?, ?, ?)')
        ->execute([$level, $distance, $pump, $mode, $fault]);
}

// 3. The ESP32 confirms the last command it passed on
db()->prepare("UPDATE commands SET status = 'done' WHERE id = ? AND status = 'pending'")
    ->execute([(int)($in['ack'] ?? 0)]);

// 4. Give it the waiting command, if there is one
expire_old_commands();
$command = db()->query("SELECT id, action FROM commands WHERE status = 'pending'
                        ORDER BY id DESC LIMIT 1")->fetch();
send(200, ['ok' => true, 'command' => $command ?: null]);
