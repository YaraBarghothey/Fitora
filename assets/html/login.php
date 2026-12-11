<?php

require_once __DIR__ . '/../../includes/auth_init.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$isSignup = false;
$full_name = '';
$email = '';
$error = '';
$success = $_SESSION['success_message'] ?? '';

unset($_SESSION['success_message']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim(post_value('email'));
    $password = post_value('password');

    if (!verify_csrf()) {
        $error = 'Reload the page and try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Enter your email and password.';
    } else {
        try {
            $pdo = require __DIR__ . '/../../includes/db.php';

            $stmt = $pdo->prepare(
                'SELECT user_id, full_name, email, password_hash
                 FROM users
                 WHERE email = ?
                 LIMIT 1'
            );
            $stmt->execute([$email]);

            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                unset($_SESSION['csrf_token']);

                $_SESSION['user_id'] = (int) $user['user_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];

                header('Location: index.php', true, 303);
                exit;
            }

            $error = 'Invalid email or password.';
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $error = 'Database connection failed. Please try again.';
        }
    }
}

require __DIR__ . '/../../includes/auth_form.php';