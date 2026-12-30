<?php
declare(strict_types=1);

/* Ends the current PHP login session. The frontend redirects to login.html after calling this. */

require __DIR__ . '/common.php';

need_method('POST');

start_session();
$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $params['path'],
        'domain' => $params['domain'],
        'secure' => $params['secure'],
        'httponly' => $params['httponly'],
        'samesite' => 'Lax',
    ]);
}

session_destroy();
send(200, ['ok' => true]);
