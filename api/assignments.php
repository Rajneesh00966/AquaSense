
<?php
session_start();

header('Content-Type: application/json');

require_once __DIR__ . '/../config/db.php';

function respond($success, $message, $data = null, $status = 200) {
    http_response_code($status);
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

// Admin-only access
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    respond(false, 'Unauthorized access.', null, 401);
}

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true) ?? [];

try {

    // GET: Fetch users, tanks and current assignments
    if ($method === 'GET') {

        $users = $pdo->query("
            SELECT id, full_name, email
            FROM users
            WHERE role = 'user'
            ORDER BY full_name
        ")->fetchAll(PDO::FETCH_ASSOC);

        $tanks = $pdo->query("
            SELECT id, tank_name, tank_code
            FROM tanks
            WHERE is_active = 1
            ORDER BY tank_name
        ")->fetchAll(PDO::FETCH_ASSOC);

        $assignments = $pdo->query("
            SELECT
                ta.id AS assignment_id,
                ta.tank_id,
                ta.user_id,
                t.tank_name,
                t.tank_code,
                u.full_name,
                u.email,
                ta.assigned_at
            FROM tank_assignments ta
            INNER JOIN tanks t ON t.id = ta.tank_id
            INNER JOIN users u ON u.id = ta.user_id
            ORDER BY ta.assigned_at DESC
        ")->fetchAll(PDO::FETCH_ASSOC);

        respond(true, 'Assignment data loaded.', [
            'users' => $users,
            'tanks' => $tanks,
            'assignments' => $assignments
        ]);
    }

    // POST: Assign a tank to a user
    if ($method === 'POST') {

        $tankId = filter_var(
            $input['tank_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $userId = filter_var(
            $input['user_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$tankId || !$userId) {
            respond(false, 'Please select a valid tank and user.', null, 422);
        }

        // Confirm tank exists and is active
        $tankCheck = $pdo->prepare("
            SELECT id FROM tanks
            WHERE id = ? AND is_active = 1
        ");
        $tankCheck->execute([$tankId]);

        if (!$tankCheck->fetch()) {
            respond(false, 'Tank not found or inactive.', null, 404);
        }

        // Confirm selected account is a normal user
        $userCheck = $pdo->prepare("
            SELECT id FROM users
            WHERE id = ? AND role = 'user'
        ");
        $userCheck->execute([$userId]);

        if (!$userCheck->fetch()) {
            respond(false, 'User account not found.', null, 404);
        }

        $stmt = $pdo->prepare("
            INSERT INTO tank_assignments (tank_id, user_id)
            VALUES (?, ?)
        ");

        $stmt->execute([$tankId, $userId]);

        respond(true, 'Tank assigned successfully.', [
            'assignment_id' => $pdo->lastInsertId()
        ], 201);
    }

    // DELETE: Remove an assignment
    if ($method === 'DELETE') {

        $assignmentId = filter_var(
            $input['assignment_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$assignmentId) {
            respond(false, 'Invalid assignment ID.', null, 422);
        }

        $stmt = $pdo->prepare("
            DELETE FROM tank_assignments
            WHERE id = ?
        ");

        $stmt->execute([$assignmentId]);

        if ($stmt->rowCount() === 0) {
            respond(false, 'Assignment not found.', null, 404);
        }

        respond(true, 'Tank assignment removed.');
    }

    respond(false, 'Method not allowed.', null, 405);

} catch (PDOException $e) {

    if ($e->getCode() === '23000') {
        respond(false, 'This tank is already assigned to this user.', null, 409);
    }

    error_log($e->getMessage());
    respond(false, 'A database error occurred.', null, 500);
}
