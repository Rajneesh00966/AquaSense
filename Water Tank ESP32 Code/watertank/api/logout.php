<?php
// POST /api/logout.php
require __DIR__ . '/common.php';
need_method('POST');
start_session();
$_SESSION = [];
session_destroy();
send(200, ['ok' => true]);
