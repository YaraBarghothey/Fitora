<?php
require_once __DIR__ . '/../../includes/auth_check.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');

$userId = (int) $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    http_response_code(405);
    exit(json_encode(['error' => 'Method not allowed.']));
}

if ($method === 'POST') {
    $token = $_SERVER['HTTP_X_FAVORITE_CSRF'] ?? '';
    $expected = $_SESSION['favorite_workout_csrf'] ?? '';
    if ($expected === '' || !hash_equals($expected, $token)) {
        http_response_code(403);
        exit(json_encode(['error' => 'Reload the page and try again.']));
    }

    $raw = file_get_contents('php://input', false, null, 0, 4097);
    $input = is_string($raw) && strlen($raw) <= 4096 ? json_decode($raw, true) : null;
    $action = is_array($input) ? ($input['action'] ?? null) : null;
    $name = is_array($input) && is_string($input['name'] ?? null) ? trim($input['name']) : null;
    if (!in_array($action, ['add', 'remove'], true) || $name === null || !preg_match('/\A[^\p{Cc}]{1,100}\z/u', $name)) {
        http_response_code(422);
        exit(json_encode(['error' => 'Enter a workout name of up to 100 characters.']));
    }
}

try {
    $db = require __DIR__ . '/../../includes/db.php';
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($method === 'POST') {
        $db->beginTransaction();
        $account = $db->prepare('SELECT user_id FROM users WHERE user_id = ? FOR UPDATE');
        $account->execute([$userId]);
        $account->closeCursor();

        if ($action === 'remove') {
            $write = $db->prepare('DELETE FROM user_favorites WHERE user_id = ? AND activity_name = ?');
            $write->execute([$userId, $name]);
        } else {
            $write = $db->prepare('INSERT INTO user_favorites (user_id, activity_name)
                SELECT ?, ? WHERE NOT EXISTS (
                    SELECT 1 FROM user_favorites WHERE user_id = ? AND activity_name = ?
                )');
            $write->execute([$userId, $name, $userId, $name]);
        }
    }

    $query = $db->prepare('SELECT DISTINCT activity_name FROM user_favorites WHERE user_id = ? ORDER BY activity_name');
    $query->execute([$userId]);
    $result = ['favorites' => $query->fetchAll(PDO::FETCH_COLUMN)];
    if ($method === 'POST') {
        $db->commit();
    }
    if (($_GET['history'] ?? '') === '1') {
        $history = $db->prepare("SELECT workout_name FROM workout_history
            WHERE user_id = ? AND TRIM(workout_name) <> ''
            GROUP BY workout_name ORDER BY MAX(completed_at) DESC LIMIT 100");
        $history->execute([$userId]);
        $result['suggestions'] = $history->fetchAll(PDO::FETCH_COLUMN);
    }
    echo json_encode($result, JSON_UNESCAPED_UNICODE);
} catch (PDOException $error) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log($error->getMessage());
    http_response_code(503);
    echo json_encode(['error' => 'Favorite Workout is temporarily unavailable.']);
}
