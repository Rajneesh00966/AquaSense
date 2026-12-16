<?php
declare(strict_types=1);

/* Signup API stores a validated account with a hashed password */

header('Content-Type: application/json; charset=utf-8');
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

$fullName = trim((string)($data['fullname'] ?? ''));
$email    = strtolower(trim((string)($data['email'] ?? '')));
$password = (string)($data['password'] ?? '');
$confirm  = (string)($data['confirmPassword'] ?? '');

/* Basic validation */
if ($fullName === '' || strlen($fullName) > 100) {
    respond(400, ['ok' => false, 'message' => 'Enter a valid full name.']);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(400, ['ok' => false, 'message' => 'Enter a valid email address.']);
}

/* Every account created through this form is a regular user.
   Admin accounts are not created by the signup page. */
$role = 'user';

if (strlen($password) < 8) {
    respond(400, ['ok' => false, 'message' => 'Password must be at least 8 characters.']);
}

if ($password !== $confirm) {
    respond(400, ['ok' => false, 'message' => 'Passwords do not match.']);
}

/* Hash the password before storing it. Never store plain text passwords. */
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

try {
    $statement = $pdo->prepare(
        'INSERT INTO users (full_name, email, role, password_hash) VALUES (?, ?, ?, ?)'
    );
    $statement->execute([$fullName, $email, $role, $passwordHash]);

    respond(201, [
        'ok' => true,
        'message' => 'Account created successfully.',
        'user' => [
            'id' => (int)$pdo->lastInsertId(),
            'full_name' => $fullName,
            'email' => $email,
            'role' => $role
        ]
    ]);
} catch (PDOException $error) {
    /* 23000 = duplicate email (UNIQUE constraint) */
    if ($error->getCode() === '23000') {
        respond(409, ['ok' => false, 'message' => 'An account with this email already exists.']);
    }

    respond(500, ['ok' => false, 'message' => 'Could not create the account right now.']);
}
