
<?php
session_start();

header('Content-Type: application/json');

require_once __DIR__ . '/../config/db.php';

// Send JSON response
function respond($success, $message, $data = null, $status = 200) {
    http_response_code($status);

    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);

    exit;
}

// Check admin login
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    respond(false, 'Unauthorized access. Admin login required.', null, 401);
}

$method = $_SERVER['REQUEST_METHOD'];

// Read JSON input
$input = json_decode(file_get_contents('php://input'), true) ?? [];

try {

    // GET: Fetch all tanks
    if ($method === 'GET') {

        $stmt = $pdo->query("
            SELECT *
            FROM tanks
            ORDER BY created_at DESC
        ");

        $tanks = $stmt->fetchAll(PDO::FETCH_ASSOC);

        respond(true, 'Tanks fetched successfully.', $tanks);
    }

    // POST: Add a new tank
    if ($method === 'POST') {

        $tank_code = trim($input['tank_code'] ?? '');
        $tank_name = trim($input['tank_name'] ?? '');
        $capacity = $input['capacity_liters'] ?? '';
        $location = trim($input['location'] ?? '');
        $description = trim($input['description'] ?? '');

        if (
            $tank_code === '' ||
            $tank_name === '' ||
            $location === '' ||
            !is_numeric($capacity) ||
            $capacity <= 0
        ) {
            respond(false, 'Please provide valid tank details.', null, 422);
        }

        $stmt = $pdo->prepare("
            INSERT INTO tanks
            (tank_code, tank_name, capacity_liters, location, description)
            VALUES (?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $tank_code,
            $tank_name,
            $capacity,
            $location,
            $description
        ]);

        respond(true, 'Tank added successfully.', [
            'id' => $pdo->lastInsertId()
        ], 201);
    }

    // PUT: Update an existing tank
    if ($method === 'PUT') {

        $id = $input['id'] ?? 0;
        $tank_code = trim($input['tank_code'] ?? '');
        $tank_name = trim($input['tank_name'] ?? '');
        $capacity = $input['capacity_liters'] ?? '';
        $location = trim($input['location'] ?? '');
        $description = trim($input['description'] ?? '');

        if (
            !filter_var($id, FILTER_VALIDATE_INT) ||
            $id <= 0 ||
            $tank_code === '' ||
            $tank_name === '' ||
            $location === '' ||
            !is_numeric($capacity) ||
            $capacity <= 0
        ) {
            respond(false, 'Please provide valid tank details.', null, 422);
        }

        $stmt = $pdo->prepare("
            UPDATE tanks
            SET tank_code = ?,
                tank_name = ?,
                capacity_liters = ?,
                location = ?,
                description = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $tank_code,
            $tank_name,
            $capacity,
            $location,
            $description,
            $id
        ]);

        if ($stmt->rowCount() === 0) {
            $check = $pdo->prepare("SELECT id FROM tanks WHERE id = ?");
            $check->execute([$id]);

            if (!$check->fetch()) {
                respond(false, 'Tank not found.', null, 404);
            }
        }

        respond(true, 'Tank updated successfully.');
    }

    // DELETE: Delete a tank
    if ($method === 'DELETE') {

        $id = $input['id'] ?? 0;

        if (!filter_var($id, FILTER_VALIDATE_INT) || $id <= 0) {
            respond(false, 'Invalid tank ID.', null, 422);
        }

        $stmt = $pdo->prepare("DELETE FROM tanks WHERE id = ?");
        $stmt->execute([$id]);

        if ($stmt->rowCount() === 0) {
            respond(false, 'Tank not found.', null, 404);
        }

        respond(true, 'Tank deleted successfully.');
    }

    respond(false, 'Method not allowed.', null, 405);

} catch (PDOException $e) {

    if ($e->getCode() === '23000') {
        respond(false, 'This tank code already exists.', null, 409);
    }

    error_log($e->getMessage());

    respond(false, 'A database error occurred.', null, 500);
}
