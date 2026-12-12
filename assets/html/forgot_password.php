<?php
require_once __DIR__ . '/../../includes/auth_init.php';
require_once __DIR__ . '/../../includes/fitlife_mail.php';
require_once __DIR__ . '/../../includes/fitlife_password_reset.php';

header('Cache-Control: private, no-store');
if (!empty($_SESSION['user_id'])) {
    header('Location: index.php', true, 303);
    exit;
}

$error = '';
$pending = $_SESSION['fitlife_reset_flow'] ?? [];
$resetStep = isset($pending['identifier'], $pending['expires_at']) && $pending['expires_at'] > time();
$identifier = $resetStep ? $pending['identifier'] : '';
$notice = $resetStep
        ? 'If your username or email matches an account, check its registered inbox and spam folder for the code.'
        : '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = post_value('action');
    if ($action === 'send' && !$resetStep) {
        $identifier = trim(post_value('identifier'));
    }
    $lookup = fitlifeAccountIdentity($identifier);
    $code = fitlifeNormalizeResetCode(post_value('code'));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirmation = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

    if (!verify_csrf()) {
        $error = 'Reload this page and try again.';
    } elseif ($action === 'restart') {
        unset($_SESSION['fitlife_reset_flow']);
        header('Location: forgot_password.php', true, 303);
        exit;
    } elseif (($resetStep && $action !== 'reset') || (!$resetStep && $action !== 'send')) {
        $error = 'Start by requesting a new reset code.';
    } elseif ($lookup === null) {
        $error = 'Enter your username or registered email.';
    } elseif ($resetStep && $code === null) {
        $error = 'Enter the 8-digit code from the email.';
    } elseif ($resetStep && (!preg_match('/\A.{8,}\z/us', $password) || strlen($password) > 72 || str_contains($password, "\0"))) {
        $error = 'Use at least 8 characters and at most 72 UTF-8 bytes.';
    } elseif ($resetStep && $password !== $confirmation) {
        $error = 'The passwords do not match.';
    } else {
        $db = null;
        try {
            $db = (static function (): PDO {
                return require __DIR__ . '/../../includes/db.php';
            })();
            $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $secret = fitlifeResetSecret();
            if ($resetStep) {
                if (fitlifeApplyPasswordReset($db, $lookup, $code, $password, $secret)) {
                    session_regenerate_id(true);
                    unset($_SESSION['csrf_token'], $_SESSION['fitlife_reset_flow']);
                    $_SESSION['success_message'] = 'Password updated. Log in with your new password.';
                    header('Location: login.php', true, 303);
                    exit;
                }
                $error = 'The code is invalid or has expired. You can request a new one.';
            } else {
                fitlifeMailClient(); // Check local configuration before accepting a reset request.
                fitlifeRequestReset($db, $lookup, $secret);
                $_SESSION['fitlife_reset_flow'] = ['identifier' => $identifier, 'expires_at' => time() + 600];
                header('Location: forgot_password.php', true, 303);
                exit;
            }
        } catch (Throwable $exception) {
            if ($db instanceof PDO && $db->inTransaction()) {
                $db->rollBack();
            }
            error_log('FitLife password reset: ' . $exception->getMessage());
            $error = 'Password reset is temporarily unavailable. Try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset password | FitLife</title>
    <script src="../js/fitlife-appearance.js"></script>
    <link rel="stylesheet" href="../css/auth.css">
    <link rel="stylesheet" href="../css/fitlife-appearance.css">
</head>
<body>
<header class="auth-header">
    <a class="logo" href="login.php">Fit<span>ora.</span></a>
    <a class="outline-btn" href="login.php">Back to login</a>
</header>
<main class="auth-container" style="width:min(calc(100% - 32px), 38rem);grid-template-columns:minmax(0,1fr)">
    <section class="form-side">
        <div class="form-content">
            <h1><?= $resetStep ? 'Enter your reset code' : 'Forgot password?' ?></h1>
            <?php if ($error !== ''): ?><p class="message error" role="alert"><?= e($error) ?></p><?php endif; ?>
            <?php if ($notice !== ''): ?><p class="message info" role="status"><?= e($notice) ?></p><?php endif; ?>
            <form method="post" action="forgot_password.php">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="<?= $resetStep ? 'reset' : 'send' ?>">
                <?php if (!$resetStep): ?>
                    <div class="field">
                        <label for="identifier">Username or email</label>
                        <input type="text" id="identifier" name="identifier" autocomplete="username" autocapitalize="none"
                               spellcheck="false" maxlength="150" value="<?= e($identifier) ?>" required>
                    </div>
                <?php endif; ?>
                <?php if ($resetStep): ?>
                    <div class="field">
                        <label for="code">8-digit code</label>
                        <input type="text" id="code" name="code" autocomplete="one-time-code" inputmode="numeric"
                               spellcheck="false" maxlength="24" required>
                    </div>
                    <div class="field">
                        <label for="password">New password</label>
                        <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>
                    </div>
                    <div class="field">
                        <label for="confirm_password">Confirm new password</label>
                        <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" minlength="8" required>
                    </div>
                <?php endif; ?>
                <button class="primary-btn" type="submit"><?= $resetStep ? 'Reset password' : 'Send reset code' ?></button>
            </form>
            <?php if ($resetStep): ?>
                <form class="switch-page" method="post" action="forgot_password.php">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="restart">
                    <button class="outline-btn" type="submit">Request a new code</button>
                </form>
            <?php endif; ?>
        </div>
    </section>
</main>
</body>
</html>
