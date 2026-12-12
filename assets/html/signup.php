<?php

require_once __DIR__ . '/../../includes/auth_init.php';
require_once __DIR__ . '/../../includes/fitlife_account_lookup.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: index.php', true, 303);
    exit;
}

$isSignup = true;
$full_name = '';
$email = '';
$username = '';
$error = '';
$success = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $full_name = trim(post_value('full_name'));
    $username = fitlifeCleanIdentifier(post_value('username'));
    $email = strtolower(trim(post_value('email')));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirmation = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

    if (!verify_csrf()) {
        $error = 'Reload the page and try again.';
    } elseif (!preg_match('/\A.{1,100}\z/u', $full_name)) {
        $error = 'Enter your name (up to 100 characters).';
    } elseif (!preg_match('/\A[a-zA-Z0-9_]{3,30}\z/', $username)) {
        $error = 'Use 3 to 30 letters, numbers or underscores for the username.';
    } elseif (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif (!preg_match('/\A.{8,}\z/us', $password) || strlen($password) > 72 || str_contains($password, "\0")) {
        $error = 'Use at least 8 characters and at most 72 UTF-8 bytes.';
    } elseif ($password !== $confirmation) {
        $error = 'The passwords do not match.';
    } else {
        $pdo = null;
        try {
            // Keep variables in db.php separate from the submitted form fields.
            $pdo = (static function (): PDO {
                return require __DIR__ . '/../../includes/db.php';
            })();
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $existing = $pdo->prepare(
                'SELECT MAX(LOWER(TRIM(username)) = LOWER(?)) AS username_taken, MAX(email = ?) AS email_taken
                 FROM users WHERE LOWER(TRIM(username)) = LOWER(?) OR email = ?'
            );
            $existing->execute([$username, $email, $username, $email]);
            $taken = $existing->fetch(PDO::FETCH_ASSOC);
            $existing->closeCursor();
            if (!empty($taken['username_taken'])) {
                $error = 'That username is already in use.';
            } elseif (!empty($taken['email_taken'])) {
                $error = 'An account with this email already exists.';
            } else {
                $pdo->beginTransaction();
                $create = $pdo->prepare(
                    'INSERT INTO users (full_name, username, email, password_hash) VALUES (?, ?, ?, ?)'
                );
                $create->execute([$full_name, $username, $email, password_hash($password, PASSWORD_DEFAULT)]);
                $userId = (int) $pdo->lastInsertId();
                $saved = fitlifeFindAccount($pdo, ['type' => 'username', 'value' => $username]);
                if (!$saved || (int) $saved['user_id'] !== $userId || $saved['username'] !== $username) {
                    throw new RuntimeException('The new account username was not stored as submitted or was not unique.');
                }
                $pdo->commit();
                $_SESSION['success_message'] = 'Account created. Log in with your username or email.';
                header('Location: login.php', true, 303);
                exit;
            }
        } catch (Throwable $exception) {
            if ($pdo instanceof PDO && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($exception instanceof PDOException && ($exception->errorInfo[0] ?? null) === '23000' && (int) ($exception->errorInfo[1] ?? 0) === 1062) {
                $error = 'That username or email is already in use.';
            } else {
                error_log($exception->getMessage());
                $error = 'Unable to create your account. Please try again.';
            }
        }
    }
}

require __DIR__ . '/../../includes/auth_form.php';
