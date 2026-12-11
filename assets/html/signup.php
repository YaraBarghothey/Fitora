<?php

require_once __DIR__ . '/../../includes/auth_init.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$isSignup = true;
$full_name = '';
$email = '';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim(post_value('full_name'));
    $email = trim(post_value('email'));
    $password = post_value('password');
    $confirmPassword = post_value('confirm_password');

    if (!verify_csrf()) {
        $error = 'Reload the page and try again.';
    } elseif (preg_match('/\A.{1,100}\z/us', $full_name) !== 1) {
        $error = 'Enter a name between 1 and 100 characters.';
    } elseif (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address up to 150 characters.';
    } elseif (strlen($password) < 8 || strlen($password) > 72
        || strpos($password, "\0") !== false) {
        $error = 'Choose a password between 8 and 72 bytes.';
    } elseif (
        !preg_match('/[A-Z]/', $password)
        || !preg_match('/[a-z]/', $password)
        || !preg_match('/[0-9]/', $password)
        || !preg_match('/[!@#$%^&*()_+=?.,:;-]/', $password)
    ) {
        $error = 'Use an uppercase letter, a lowercase letter, a number, and a symbol such as !, @, or #.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $pdo = require __DIR__ . '/../../includes/db.php';

            $check = $pdo->prepare('SELECT 1 FROM users WHERE email = ? LIMIT 1');
            $check->execute([$email]);

            if ($check->fetchColumn() !== false) {
                $error = 'This email is already registered.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO users (full_name, email, password_hash)
                     VALUES (?, ?, ?)'
                );
                $stmt->execute([
                    $full_name,
                    $email,
                    password_hash($password, PASSWORD_DEFAULT),
                ]);

                $_SESSION['success_message'] = 'Account created. You can now log in.';
                $userId = (int) $pdo->lastInsertId();

                session_regenerate_id(true);
                unset($_SESSION['csrf_token'], $_SESSION['success_message']);

                $_SESSION['user_id'] = $userId;
                $_SESSION['full_name'] = $full_name;
                $_SESSION['email'] = $email;

                header('Location: ./index.php', true, 303);
                exit;
            }
        } catch (PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                $error = 'This email is already registered.';
            } else {
                error_log($exception->getMessage());
                $error = 'Unable to create your account. Please try again.';
            }
        }
    }
}

require __DIR__ . '/../../includes/auth_form.php';