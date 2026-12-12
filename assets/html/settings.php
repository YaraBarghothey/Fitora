<?php
require_once __DIR__ . '/../../includes/auth_check.php';

const FITLIFE_SETTINGS = [
        'privateProfile' => ['private_profile', true],
        'showAchievements' => ['show_achievements', true],
        'workoutReminders' => ['workout_reminders', false],
        'progressUpdates' => ['progress_updates', true],
];

$settingsUserId = (int) $_SESSION['user_id'];
$_SESSION['settings_csrf'] = $_SESSION['settings_csrf'] ?? bin2hex(random_bytes(32));
$settingsCsrf = $_SESSION['settings_csrf'];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($method === 'POST') {
        header('Content-Type: application/json; charset=utf-8');
        if (!hash_equals($settingsCsrf, $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
            throw new DomainException('Reload the page and try again.', 403);
        }
        $raw = file_get_contents('php://input', false, null, 0, 8193);
        $input = $raw === false || strlen($raw) > 8192 ? null : json_decode($raw, true);
        if (!is_array($input)) {
            throw new DomainException('Invalid settings request.', 400);
        }
        if (($input['action'] ?? null) === 'logout') {
            logoutSettingsSession();
            echo json_encode(['redirect' => 'login.php']);
            exit;
        }
    } elseif ($method !== 'GET') {
        header('Allow: GET, POST');
        throw new DomainException('Method not allowed.', 405);
    }

    $db = require __DIR__ . '/../../includes/db.php';
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($method === 'POST') {
        if (($input['action'] ?? null) === 'preference') {
            $key = $input['key'] ?? null;
            if (!is_string($key) || !isset(FITLIFE_SETTINGS[$key]) || !is_bool($input['value'] ?? null)) {
                throw new DomainException('Invalid settings preference.', 422);
            }
            $column = FITLIFE_SETTINGS[$key][0];
            $value = (int) $input['value'];
            $write = $db->prepare(
                    "INSERT INTO settings (user_id, $column) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE $column = ?"
            );
            $write->execute([$settingsUserId, $value, $value]);
            echo json_encode(['value' => (bool) $value]);
        } elseif (($input['action'] ?? null) === 'password') {
            changeSettingsPassword($db, $settingsUserId, $input);
            echo json_encode(['saved' => true]);
        } else {
            throw new DomainException('Unknown settings request.', 400);
        }
        exit;
    }

    $query = $db->prepare(
            'SELECT u.full_name, u.avatar, s.private_profile, s.show_achievements,
                s.workout_reminders, s.progress_updates
         FROM users u LEFT JOIN settings s ON s.user_id = u.user_id WHERE u.user_id = ?'
    );
    $query->execute([$settingsUserId]);
    $account = $query->fetch(PDO::FETCH_ASSOC);
    if (!$account) {
        throw new DomainException('Sign in again to continue.', 401);
    }
    $displayName = trim((string) $account['full_name']);
    if ($displayName === '') {
        $displayName = trim((string) ($_SESSION['full_name'] ?? '')) ?: 'FitLife Member';
    }
    $_SESSION['full_name'] = $displayName;
    $nameWords = preg_split('/\s+/u', $displayName, -1, PREG_SPLIT_NO_EMPTY) ?: ['FitLife'];
    $initialsSource = count($nameWords) > 1
            ? preg_replace('/\A(.).*\z/us', '$1', $nameWords[0]) . preg_replace('/\A(.).*\z/us', '$1', $nameWords[count($nameWords) - 1])
            : preg_replace('/\A(.{1,2}).*\z/us', '$1', $nameWords[0]);
    $initials = strtoupper($initialsSource);
    $preferences = [];
    foreach (FITLIFE_SETTINGS as $key => [$column, $default]) {
        $preferences[$key] = isset($account[$column]) ? (bool) $account[$column] : $default;
    }
    $avatarUrl = preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|gif|webp)\z/', (string) $account['avatar'])
            ? 'profile.php?profile_avatar=1&v=' . rawurlencode($account['avatar'])
            : '';
} catch (Throwable $error) {
    if ($error instanceof DomainException) {
        http_response_code($error->getCode());
        $message = $error->getMessage();
    } else {
        error_log($error->getMessage());
        http_response_code(503);
        $message = 'Settings are temporarily unavailable. Please try again.';
    }
    if ($method === 'POST') {
        echo json_encode(['error' => $message]);
    } else {
        echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    }
    exit;
}

function changeSettingsPassword(PDO $db, int $userId, array $input): void
{
    $current = $input['currentPassword'] ?? null;
    $next = $input['newPassword'] ?? null;
    $confirmation = $input['confirmPassword'] ?? null;
    if (!is_string($current) || $current === '' || str_contains($current, "\0")) {
        throw new DomainException('Enter your current password.', 422);
    }
    if (!is_string($next) || !preg_match('/\A.{8,}\z/us', $next) || strlen($next) > 72 || str_contains($next, "\0")) {
        throw new DomainException('Use at least 8 characters and at most 72 UTF-8 bytes.', 422);
    }
    if ($next !== $confirmation) {
        throw new DomainException('New passwords do not match.', 422);
    }
    $attempts = array_values(array_filter(
            $_SESSION['settings_password_attempts'] ?? [],
            static fn ($timestamp) => $timestamp > time() - 60
    ));
    if (count($attempts) >= 5) {
        throw new DomainException('Too many attempts. Wait one minute and try again.', 429);
    }

    $read = $db->prepare('SELECT password_hash FROM users WHERE user_id = ?');
    $read->execute([$userId]);
    $hash = $read->fetchColumn();
    $read->closeCursor();
    if (!is_string($hash) || !password_verify($current, $hash)) {
        $attempts[] = time();
        $_SESSION['settings_password_attempts'] = $attempts;
        throw new DomainException('The current password is incorrect.', 422);
    }
    if (password_verify($next, $hash)) {
        throw new DomainException('Choose a password different from your current one.', 422);
    }

    $update = $db->prepare('UPDATE users SET password_hash = ? WHERE user_id = ? AND BINARY password_hash = ?');
    $update->execute([password_hash($next, PASSWORD_DEFAULT), $userId, $hash]);
    if ($update->rowCount() !== 1) {
        throw new DomainException('Your password changed in another session. Try again.', 409);
    }
    unset($_SESSION['settings_password_attempts']);
}

function logoutSettingsSession(): void
{
    $_SESSION = [];
    $params = session_get_cookie_params();
    if (ini_get('session.use_cookies')) {
        setcookie(session_name(), '', [
                'expires' => time() - 3600,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? '',
        ]);
    }
    session_destroy();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script src="../js/fitlife-appearance.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="settings-csrf" content="<?= htmlspecialchars($settingsCsrf, ENT_QUOTES, 'UTF-8') ?>">
    <script type="application/json" id="settingsData"><?= json_encode($preferences) ?></script>
    <title>FitLife | Settings</title>
    <link rel="stylesheet" href="../css/settings.css?v=account-avatar">
    <link rel="stylesheet" href="../css/layout.css">
    <link rel="stylesheet" href="../css/sidebar.css?v=1">
    <script src="../js/settings.js?v=database" defer></script>
    <link rel="stylesheet" href="../css/fitlife-appearance.css">
</head>
<body>

<div class="app">

    <!-- SIDEBAR -->
    <aside class="sidebar settings-sidebar">
        <a class="logo" href="index.php">✦ Fit<span>Life</span></a>

        <div class="small-label">MAIN MENU</div>
        <nav>
            <a class="nav-item" href="index.php">◫ &nbsp; Dashboard</a>
            <a class="nav-item" href="welcome.php">◈ &nbsp; Workouts</a>
            <a class="nav-item" href="schedule.php">▦ &nbsp; Schedule</a>
            <a class="nav-item" href="nutrition.php">♡ &nbsp; Nutrition</a>
            <a class="nav-item" href="progress.php">▥ &nbsp; Progress</a>
            <a class="nav-item" href="community.php">✦ &nbsp; Community</a>
        </nav>

        <div class="small-label second">ACCOUNT</div>
        <nav>
            <a class="nav-item" href="profile.php">♙ &nbsp; Profile</a>
            <a class="nav-item active" href="settings.php" aria-current="page">
                ⚙ &nbsp; Settings
            </a>
        </nav>

        <div class="sidebar-bottom">
            <div class="avatar" id="sidebarAvatar">
                <?php if ($avatarUrl): ?>
                    <img src="<?= htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8') ?>" alt="">
                <?php else: ?>
                    <?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?>
                <?php endif; ?>
            </div>
            <div>
                <strong id="sidebarName" dir="auto"><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></strong>
                <small>Personal account</small>
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <header class="page-header">
            <div>
                <p class="eyebrow">YOUR ACCOUNT ✦</p>
                <h1>Account <span>Settings</span></h1>
                <p class="subtitle">
                    Manage your security, privacy and preferences.
                </p>
            </div>
            <div class="header-icon">⚙</div>
        </header>

        <!-- ACCOUNT BANNER -->
        <section class="settings-banner">
            <div class="banner-icon">
                <?php if ($avatarUrl): ?>
                    <img src="<?= htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Profile picture">
                <?php else: ?>
                    <span aria-hidden="true">✦</span>
                <?php endif; ?>
            </div>
            <div class="banner-text">
                <span class="member-label">FITLIFE ACCOUNT</span>
                <h2>Make FitLife yours.</h2>
                <p>Personalize your experience and manage your account.</p>
            </div>
        </section>

        <div class="settings-grid">

            <!-- SECURITY -->
            <section class="settings-card">
                <div class="card-top">
                    <div class="card-icon">♙</div>
                    <div>
                        <h3>Security</h3>
                        <p>Keep your account secure</p>
                    </div>
                </div>

                <div class="setting-row">
                    <div>
                        <strong>Change Password</strong>
                        <small>Update your account password</small>
                    </div>
                    <button class="arrow-btn" id="changePasswordBtn"
                            type="button" aria-label="Change password">→</button>
                </div>

                <div class="setting-row">
                    <div>
                        <strong>Password Visibility</strong>
                        <small>Show or hide password fields</small>
                    </div>
                    <span class="setting-hint">In password form</span>
                </div>
            </section>

            <!-- PRIVACY -->
            <section class="settings-card">
                <div class="card-top">
                    <div class="card-icon">◇</div>
                    <div>
                        <h3>Privacy</h3>
                        <p>Manage your profile preferences</p>
                    </div>
                </div>

                <div class="setting-row">
                    <div>
                        <strong>Private Profile</strong>
                        <small>Save your visibility preference. Profiles are currently available only to their owners.</small>
                    </div>
                    <label class="switch">
                        <input type="checkbox" id="privateProfile" aria-label="Private profile">
                        <span class="switch-slider"></span>
                    </label>
                </div>

                <div class="setting-row">
                    <div>
                        <strong>Show Achievements</strong>
                        <small>Show the achievement badges on your profile</small>
                    </div>
                    <label class="switch">
                        <input type="checkbox" id="showAchievements" aria-label="Show achievements">
                        <span class="switch-slider"></span>
                    </label>
                </div>
            </section>

            <!-- NOTIFICATIONS -->
            <section class="settings-card">
                <div class="card-top">
                    <div class="card-icon">♧</div>
                    <div>
                        <h3>Notifications</h3>
                        <p>Save your choices for future notifications</p>
                    </div>
                </div>

                <div class="setting-row">
                    <div>
                        <strong>Workout Reminders</strong>
                        <small>Enable workout reminder preferences</small>
                    </div>
                    <label class="switch">
                        <input type="checkbox" id="workoutReminders" aria-label="Workout reminders">
                        <span class="switch-slider"></span>
                    </label>
                </div>

                <div class="setting-row">
                    <div>
                        <strong>Progress Updates</strong>
                        <small>Enable progress update preferences</small>
                    </div>
                    <label class="switch">
                        <input type="checkbox" id="progressUpdates" aria-label="Progress updates">
                        <span class="switch-slider"></span>
                    </label>
                </div>
            </section>

            <!-- ACCOUNT ACTIONS -->
            <section class="settings-card">
                <div class="card-top">
                    <div class="card-icon">⚙</div>
                    <div>
                        <h3>Account Management</h3>
                        <p>Manage your FitLife account</p>
                    </div>
                </div>

                <div class="setting-row">
                    <div>
                        <strong>My Profile</strong>
                        <small>View and edit your personal information</small>
                    </div>
                    <a class="arrow-btn" href="profile.php"
                       aria-label="Go to profile">→</a>
                </div>

                <div class="setting-row">
                    <div>
                        <strong>Log Out</strong>
                        <small>Leave your FitLife session</small>
                    </div>
                    <button class="arrow-btn logout-arrow" id="logoutBtn"
                            type="button" aria-label="Log out">→</button>
                </div>
            </section>

        </div>

        <footer>FITLIFE © 2026 · Your journey, your choices.</footer>

    </main>
</div>

<!-- CHANGE PASSWORD MODAL -->
<div class="modal-overlay" id="passwordModal" hidden>
    <div class="modal" role="dialog" aria-modal="true"
         aria-labelledby="passwordTitle">

        <div class="modal-header">
            <div>
                <p class="eyebrow">ACCOUNT SECURITY ✦</p>
                <h2 id="passwordTitle">Change Password</h2>
                <p>Update your password to keep your account secure.</p>
            </div>
            <button class="close-btn" type="button" data-close
                    aria-label="Close">×</button>
        </div>

        <form id="passwordForm">
            <div class="form-field">
                <label for="currentPassword">Current Password *</label>
                <input type="password" id="currentPassword"
                       autocomplete="current-password" required>
            </div>

            <div class="form-field">
                <label for="newPassword">New Password *</label>
                <input type="password" id="newPassword"
                       autocomplete="new-password" minlength="8" required>
            </div>

            <div class="form-field">
                <label for="confirmPassword">Confirm New Password *</label>
                <input type="password" id="confirmPassword"
                       autocomplete="new-password" minlength="8" required>
            </div>

            <label class="show-password">
                <input type="checkbox" id="showPasswords">
                Show passwords
            </label>

            <p class="form-message" id="passwordMessage" role="status"></p>

            <div class="modal-actions">
                <button type="button" class="cancel-btn" data-close>Cancel</button>
                <button type="submit" class="primary-btn">Update Password</button>
            </div>
        </form>
    </div>
</div>

<!-- LOGOUT MODAL -->
<div class="modal-overlay" id="logoutModal" hidden>
    <div class="modal logout-modal" role="dialog" aria-modal="true"
         aria-labelledby="logoutTitle">

        <div class="logout-symbol">↪</div>
        <h2 id="logoutTitle">Log Out?</h2>
        <p>Are you sure you want to leave your FitLife account?</p>

        <div class="modal-actions centered-actions">
            <button type="button" class="cancel-btn" data-close>
                Stay Here
            </button>
            <button type="button" class="primary-btn" id="confirmLogout">
                Log Out
            </button>
        </div>
    </div>
</div>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

</body>
</html>
