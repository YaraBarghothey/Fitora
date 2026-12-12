<?php

require_once __DIR__ . '/../../includes/auth_init.php';
require_once __DIR__ . '/../../includes/fitlife_account_lookup.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: index.php', true, 303);
    exit;
}

$isSignup = false;
$full_name = '';
$email = '';
$identifier = '';
$error = '';
$success = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    foreach (['identifier', 'username', 'email'] as $field) {
        $identifier = trim(post_value($field));
        if ($identifier !== '') {
            break;
        }
    }
    $identity = fitlifeAccountIdentity($identifier);
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (!verify_csrf()) {
        $error = 'Reload the page and try again.';
    } elseif ($identity === null || $password === '') {
        $error = 'Enter your username or email and password.';
    } else {
        try {
            $pdo = (static function (): PDO {
                return require __DIR__ . '/../../includes/db.php';
            })();
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $user = fitlifeFindAccount($pdo, $identity);

            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                unset($_SESSION['csrf_token']);
                $_SESSION['user_id'] = (int) $user['user_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];
                header('Location: index.php', true, 303);
                exit;
            }
            $error = 'Invalid username, email or password.';
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $error = 'Database connection failed. Please try again.';
        }
    }
}

require __DIR__ . '/../../includes/auth_form.php';
