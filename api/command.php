<?php
declare(strict_types=1);

/* Queue a pump command from a logged-in AquaSense user.
   POST api/command.php   body: {"action":"on"} or "off" or "auto" */

require __DIR__ . '/common.php';

need_method('POST');
need_login();

$action = read_json()['action'] ?? '';
if (!in_array($action, ['on', 'off', 'auto'], true)) {
    send(422, ['ok' => false, 'error' => 'Action must be on, off or auto']);
}

if (!tank_status()['online']) {
    send(409, ['ok' => false, 'error' => 'The tank is offline. Command not sent.']);
}

// Only the newest command counts.
db()->exec("UPDATE commands SET status = 'expired' WHERE status = 'pending'");
db()->prepare('INSERT INTO commands (action) VALUES (?)')->execute([$action]);

send(201, ['ok' => true, 'id' => (int) db()->lastInsertId()]);
