<?php
declare(strict_types=1);

/* Profile API lets the signed-in account view and update its own details */

header('Content-Type: application/json; charset=utf-8');
session_start();
require_once __DIR__ . '/../config/db.php';

function respond(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    respond(401, ['ok' => false, 'message' => 'Please log in first.']);
}

$userId = (int) $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

/* Fetch the current profile */
if ($method === 'GET') {
    try {
        $statement = $pdo->prepare(
            'SELECT id, full_name, email, role, created_at FROM users WHERE id = ? LIMIT 1'
        );
        $statement->execute([$userId]);
        $user = $statement->fetch();

        if (!$user) {
            respond(404, ['ok' => false, 'message' => 'Account not found.']);
        }

        respond(200, [
            'ok' => true,
            'user' => [
                'id' => (int) $user['id'],
                'full_name' => $user['full_name'],
                'email' => $user['email'],
                'role' => $user['role'],
                'created_at' => $user['created_at']
            ]
        ]);
    } catch (PDOException $error) {
        respond(500, ['ok' => false, 'message' => 'Could not load your profile right now.']);
    }
}

/* Update full name, email, and optionally the password */
if ($method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) {
        respond(400, ['ok' => false, 'message' => 'Invalid request body.']);
    }

    $fullName = trim((string) ($data['full_name'] ?? ''));
    $email = strtolower(trim((string) ($data['email'] ?? '')));
    $currentPassword = (string) ($data['current_password'] ?? '');
    $newPassword = (string) ($data['new_password'] ?? '');
    $confirmPassword = (string) ($data['confirm_password'] ?? '');

    if ($fullName === '' || strlen($fullName) > 100) {
        respond(400, ['ok' => false, 'message' => 'Enter a valid full name.']);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
        respond(400, ['ok' => false, 'message' => 'Enter a valid email address.']);
    }

    $changingPassword = $currentPassword !== '' || $newPassword !== '' || $confirmPassword !== '';
    $passwordHash = null;

    try {
        $statement = $pdo->prepare('SELECT id, password_hash FROM users WHERE id = ? LIMIT 1');
        $statement->execute([$userId]);
        $account = $statement->fetch();

        if (!$account) {
            respond(404, ['ok' => false, 'message' => 'Account not found.']);
        }

        if ($changingPassword) {
            if (!password_verify($currentPassword, $account['password_hash'])) {
                respond(400, ['ok' => false, 'message' => 'Current password is incorrect.']);
            }

            if (strlen($newPassword) < 8) {
                respond(400, ['ok' => false, 'message' => 'New password must be at least 8 characters.']);
            }

            if ($newPassword !== $confirmPassword) {
                respond(400, ['ok' => false, 'message' => 'New passwords do not match.']);
            }

            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        $duplicate = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
        $duplicate->execute([$email, $userId]);
        if ($duplicate->fetch()) {
            respond(409, ['ok' => false, 'message' => 'An account with this email already exists.']);
        }

        if ($passwordHash !== null) {
            $update = $pdo->prepare('UPDATE users SET full_name = ?, email = ?, password_hash = ? WHERE id = ?');
            $update->execute([$fullName, $email, $passwordHash, $userId]);
        } else {
            $update = $pdo->prepare('UPDATE users SET full_name = ?, email = ? WHERE id = ?');
            $update->execute([$fullName, $email, $userId]);
        }

        $_SESSION['full_name'] = $fullName;
        $_SESSION['email'] = $email;

        $profile = $pdo->prepare('SELECT id, full_name, email, role, created_at FROM users WHERE id = ? LIMIT 1');
        $profile->execute([$userId]);
        $user = $profile->fetch();

        respond(200, [
            'ok' => true,
            'message' => 'Profile updated successfully.',
            'user' => [
                'id' => (int) $user['id'],
                'full_name' => $user['full_name'],
                'email' => $user['email'],
                'role' => $user['role'],
                'created_at' => $user['created_at']
            ]
        ]);
    } catch (PDOException $error) {
        if ($error->getCode() === '23000') {
            respond(409, ['ok' => false, 'message' => 'An account with this email already exists.']);
        }

        respond(500, ['ok' => false, 'message' => 'Could not update your profile right now.']);
    }
}

respond(405, ['ok' => false, 'message' => 'Method not allowed.']);
