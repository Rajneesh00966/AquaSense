
<?php
session_start();

header('Content-Type: application/json');

require_once __DIR__ . '/../config/db.php';

function respond($success, $message, $data = null, $status = 200)
{
    http_response_code($status);

    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);

    exit;
}

if (!isset($_SESSION['user_id'])) {
    respond(false, 'Please log in first.', null, 401);
}

$userId = (int) $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

try {

    // GET: Load notifications
    if ($method === 'GET') {

        if ($role === 'admin') {
            $stmt = $pdo->query("
                SELECT
                    n.id,
                    n.user_id,
                    u.full_name,
                    t.tank_name,
                    t.tank_code,
                    n.alert_type,
                    n.title,
                    n.message,
                    n.is_read,
                    n.created_at
                FROM notifications n
                INNER JOIN users u ON u.id = n.user_id
                INNER JOIN tanks t ON t.id = n.tank_id
                ORDER BY n.created_at DESC
            ");
        } elseif ($role === 'user') {
            $stmt = $pdo->prepare("
                SELECT
                    n.id,
                    t.tank_name,
                    t.tank_code,
                    n.alert_type,
                    n.title,
                    n.message,
                    n.is_read,
                    n.created_at
                FROM notifications n
                INNER JOIN tanks t ON t.id = n.tank_id
                WHERE n.user_id = ?
                ORDER BY n.created_at DESC
            ");

            $stmt->execute([$userId]);
        } else {
            respond(false, 'Access denied.', null, 403);
        }

        respond(true, 'Notifications loaded successfully.', $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    // PUT: Mark one notification or all notifications as read
    if ($method === 'PUT') {

        if (!in_array($role, ['user', 'admin'], true)) {
            respond(false, 'Access denied.', null, 403);
        }

        $input = json_decode(file_get_contents('php://input'), true);

        // Mark all as read. Admin marks all system notifications; user marks only their own.
        if (!empty($input['mark_all'])) {
            if ($role === 'admin') {
                $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE is_read = 0");
                $stmt->execute();
            } else {
                $stmt = $pdo->prepare("
                    UPDATE notifications
                    SET is_read = 1
                    WHERE user_id = ? AND is_read = 0
                ");
                $stmt->execute([$userId]);
            }
            respond(true, 'All notifications marked as read.', ['updated' => $stmt->rowCount()]);
        }

        $notificationId = filter_var(
            $input['notification_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$notificationId) {
            respond(false, 'Invalid notification ID.', null, 422);
        }

        if ($role === 'admin') {
            $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?");
            $stmt->execute([$notificationId]);
        } else {
            $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
            $stmt->execute([$notificationId, $userId]);
        }

        if ($stmt->rowCount() === 0) {
            if ($role === 'admin') {
                $check = $pdo->prepare("SELECT id FROM notifications WHERE id = ?");
                $check->execute([$notificationId]);
            } else {
                $check = $pdo->prepare("SELECT id FROM notifications WHERE id = ? AND user_id = ?");
                $check->execute([$notificationId, $userId]);
            }

            if (!$check->fetch()) {
                respond(false, 'Notification not found.', null, 404);
            }
        }

        respond(true, 'Notification marked as read.');
    }

    respond(false, 'Method not allowed.', null, 405);

} catch (PDOException $e) {
    error_log($e->getMessage());
    respond(false, 'A database error occurred.', null, 500);
}
