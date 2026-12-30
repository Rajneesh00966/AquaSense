<?php
// POST /api/login.php   body: {"password":"..."}
require __DIR__ . '/common.php';
need_method('POST');

$password = read_json()['password'] ?? '';
if (!is_string($password) || !hash_equals(WEB_PASSWORD, $password)) {
    sleep(1);                       // slows down password guessing
    send(401, ['ok' => false, 'error' => 'Wrong password']);
}
start_session();
session_regenerate_id(true);
$_SESSION['logged_in'] = true;
send(200, ['ok' => true]);
