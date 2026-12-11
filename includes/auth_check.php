<?php

require_once __DIR__ . '/auth_init.php';

header('Cache-Control: no-store');

$userId = (int) ($_SESSION['user_id'] ?? 0);

if ($userId > 0) {
    try {
        $pdo = require __DIR__ . '/db.php';

        $stmt = $pdo->prepare('SELECT 1 FROM users WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);

        if ($stmt->fetchColumn() !== false) {
            return;
        }
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        http_response_code(503);
        exit('Unable to verify your account. Please try again.');
    }
}

$_SESSION = [];
session_destroy();

header('Location: login.php', true, 303);
exit;