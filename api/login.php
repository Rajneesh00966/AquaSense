<?php
declare(strict_types=1);

/* Login API verifies credentials and returns the account role */

header('Content-Type: application/json; charset=utf-8');
session_start();
require_once __DIR__ . '/../config/db.php';

function respond(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['ok' => false, 'message' => 'Only POST requests are allowed.']);
}

$data = json_decode(file_get_contents('php://input'), true);

if (!is_array($data)) {
    respond(400, ['ok' => false, 'message' => 'Invalid request body.']);
}

$email    = strtolower(trim((string)($data['email'] ?? '')));
$password = (string)($data['password'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    respond(400, ['ok' => false, 'message' => 'Enter a valid email and password.']);
}

/* Find the account by email */
$statement = $pdo->prepare(
    'SELECT id, full_name, email, role, password_hash FROM users WHERE email = ? LIMIT 1'
);
$statement->execute([$email]);
$user = $statement->fetch();

/* password_verify compares the typed password with the stored hash */
if (!$user || !password_verify($password, $user['password_hash'])) {
    respond(401, ['ok' => false, 'message' => 'Email or password is incorrect.']);
}

/* Store a PHP session for the signed-in account */
session_regenerate_id(true);
$_SESSION['user_id']   = (int)$user['id'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['email']     = $user['email'];
$_SESSION['role']      = $user['role'];

$role = $user['role'];

respond(200, [
    'ok' => true,
    'message' => $role === 'admin'
        ? 'Admin login successful. Opening the admin page…'
        : 'User login successful. Opening your landing page…',
    'user' => [
        'id' => (int)$user['id'],
        'full_name' => $user['full_name'],
        'email' => $user['email'],
        'role' => $role
    ],
    'redirect' => $role === 'admin' ? 'admin-landing.html' : 'user-landing.html'
]);
