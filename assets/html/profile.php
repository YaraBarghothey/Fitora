<?php
require_once __DIR__ . '/../../includes/auth_check.php';

const PROFILE_IMAGE_HEADER = '<?php http_response_code(404); exit; __halt_compiler();';

$profileUserId = (int) $_SESSION['user_id'];
$_SESSION['profile_csrf'] = $_SESSION['profile_csrf'] ?? bin2hex(random_bytes(32));
$profileCsrf = $_SESSION['profile_csrf'];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$avatarRequest = ($_GET['profile_avatar'] ?? '') === '1';
$profileDb = null;
$newAvatar = null;

try {
    $profileDb = require __DIR__ . '/../../includes/db.php';
    $profileDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($method === 'POST') {
        header('Content-Type: application/json; charset=utf-8');
        if (!hash_equals($profileCsrf, $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
            throw new DomainException('Reload the page and try again.', 403);
        }

        $isUpload = ($_SERVER['HTTP_X_PROFILE_ACTION'] ?? '') === 'avatar';
        if ($isUpload) {
            $input = ['action' => 'avatar'];
        } else {
            $raw = file_get_contents('php://input', false, null, 0, 8193);
            $input = $raw === false || strlen($raw) > 8192 ? null : json_decode($raw, true);
            if (!is_array($input)) {
                throw new DomainException('Invalid profile request.', 400);
            }
        }

        $profileDb->beginTransaction();
        $account = readProfileUser($profileDb, $profileUserId, true);
        if ($isUpload) {
            $newAvatar = storeProfileImage($_FILES['avatar'] ?? []);
            $update = $profileDb->prepare('UPDATE users SET avatar = ? WHERE user_id = ?');
            $update->execute([$newAvatar, $profileUserId]);
        } else {
            saveProfileChanges($profileDb, $profileUserId, $account, $input);
        }

        $profileData = loadProfileData($profileDb, $profileUserId);
        $response = json_encode(['profile' => $profileData], JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
        $profileDb->commit();
        $_SESSION['full_name'] = $profileData['fullName'];
        if ($newAvatar !== null && ($oldPath = profileImagePath($account['avatar'])) && is_file($oldPath)) {
            @unlink($oldPath);
        }
        echo $response;
        exit;
    }

    if ($method !== 'GET') {
        header('Allow: GET, POST');
        throw new DomainException('Method not allowed.', 405);
    }

    if ($avatarRequest) {
        sendProfileImage(readProfileUser($profileDb, $profileUserId)['avatar']);
        exit;
    }

    $profileData = loadProfileData($profileDb, $profileUserId);
    $_SESSION['full_name'] = $profileData['fullName'];
    $visibility = $profileDb->prepare('SELECT show_achievements FROM settings WHERE user_id = ?');
    $visibility->execute([$profileUserId]);
    $showAchievements = $visibility->fetchColumn();
} catch (Throwable $error) {
    if ($profileDb instanceof PDO && $profileDb->inTransaction()) {
        $profileDb->rollBack();
    }
    if ($newAvatar !== null && ($path = profileImagePath($newAvatar)) && is_file($path)) {
        @unlink($path);
    }
    $message = 'Unable to load or save your profile. Please try again.';
    $status = 503;
    if ($error instanceof DomainException) {
        $message = $error->getMessage();
        $status = $error->getCode();
    } elseif ($error instanceof PDOException && (int) ($error->errorInfo[1] ?? 0) === 1062) {
        $message = 'That email is already in use.';
        $status = 409;
    } else {
        error_log($error->getMessage());
    }
    http_response_code($status);
    if ($method === 'POST') {
        echo json_encode(['error' => $message]);
    } else {
        echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    }
    exit;
}

function readProfileUser(PDO $db, int $userId, bool $lock = false): array
{
    $query = $db->prepare(
            'SELECT full_name, email, age, fitness_level, training_location, fitness_goal, favorite_activity, avatar, password_hash
         FROM users WHERE user_id = ?' . ($lock ? ' FOR UPDATE' : '')
    );
    $query->execute([$userId]);
    $user = $query->fetch(PDO::FETCH_ASSOC);
    $query->closeCursor();
    if ($user === false) {
        throw new DomainException('Sign in again to continue.', 401);
    }
    return $user;
}

function loadProfileData(PDO $db, int $userId): array
{
    $user = readProfileUser($db, $userId);
    $favorites = $db->prepare('SELECT DISTINCT activity_name FROM user_favorites WHERE user_id = ? ORDER BY activity_name');
    $favorites->execute([$userId]);

    return [
            'fullName' => $user['full_name'],
            'email' => $user['email'],
            'age' => $user['age'] ?? '',
            'fitnessLevel' => $user['fitness_level'] ?? 'Beginner',
            'trainingLocation' => $user['training_location'] ?? '',
            'fitnessGoal' => $user['fitness_goal'] ?? '',
            'favoriteActivity' => $user['favorite_activity'] ?? '',
            'favorites' => $favorites->fetchAll(PDO::FETCH_COLUMN),
            'avatar' => profileImagePath($user['avatar']) ? 'profile.php?profile_avatar=1&v=' . rawurlencode($user['avatar']) : '',
    ];
}

function profileText($value, int $max): string
{
    if (!is_string($value) || !preg_match('/\A.{0,' . $max . '}\z/u', trim($value))) {
        throw new DomainException('Check the length of your profile information.', 422);
    }
    return trim($value);
}

function profileChoice($value, array $choices, string $previous = ''): string
{
    if ($value === $previous || in_array($value, $choices, true)) {
        return $value;
    }
    throw new DomainException('Choose one of the options shown.', 422);
}

function saveProfileChanges(PDO $db, int $userId, array $account, array $input): void
{
    $activities = ['Strength Training', 'Cardio', 'Yoga Flow', 'Indoor Cycling'];
    switch ($input['action'] ?? null) {
        case 'personal':
            $name = profileText($input['fullName'] ?? null, 100);
            $email = profileText($input['email'] ?? null, 150);
            $age = $input['age'] ?? null;
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new DomainException('Enter your name and a valid email address.', 422);
            }
            if ($age !== null && (!is_int($age) || $age < 1 || $age > 120)) {
                throw new DomainException('Enter a valid age or leave it blank.', 422);
            }
            $level = profileChoice(
                    $input['fitnessLevel'] ?? null, ['Beginner', 'Intermediate', 'Advanced'], $account['fitness_level'] ?? ''
            );
            if (strcasecmp($email, $account['email']) !== 0) {
                $currentPassword = $input['currentPassword'] ?? null;
                if (!is_string($currentPassword) || $currentPassword === ''
                        || !is_string($account['password_hash'])
                        || !password_verify($currentPassword, $account['password_hash'])) {
                    throw new DomainException('Enter your current password to change your email address.', 403);
                }
            }
            $emailCheck = $db->prepare('SELECT user_id FROM users WHERE email = ? AND user_id <> ? LIMIT 1');
            $emailCheck->execute([$email, $userId]);
            if ($emailCheck->fetchColumn() !== false) {
                throw new DomainException('That email is already in use.', 409);
            }
            $emailCheck->closeCursor();
            $save = $db->prepare('UPDATE users SET full_name = ?, email = ?, age = ?, fitness_level = ? WHERE user_id = ?');
            $save->execute([$name, $email, $age, $level, $userId]);
            return;

        case 'preferences':
            $location = profileChoice($input['trainingLocation'] ?? null, ['', 'Gym', 'In Home'], $account['training_location'] ?? '');
            $goal = profileChoice(
                    $input['fitnessGoal'] ?? null,
                    ['', 'Build Strength', 'Improve Endurance', 'Stay Active', 'Improve Flexibility', 'General Wellness'],
                    $account['fitness_goal'] ?? ''
            );
            $favorite = profileChoice(
                    $input['favoriteActivity'] ?? null, array_merge([''], $activities), $account['favorite_activity'] ?? ''
            );
            $save = $db->prepare('UPDATE users SET training_location = ?, fitness_goal = ?, favorite_activity = ? WHERE user_id = ?');
            $save->execute([$location === '' ? null : $location, $goal === '' ? null : $goal, $favorite === '' ? null : $favorite, $userId]);
            return;

        case 'favorites':
            $favorites = $input['favorites'] ?? null;
            if (!is_array($favorites)) {
                throw new DomainException('Choose valid favorite workouts.', 422);
            }
            $current = loadProfileData($db, $userId)['favorites'];
            $previous = $input['previousFavorites'] ?? $current;
            if (!is_array($previous)) {
                throw new DomainException('Choose valid favorite workouts.', 422);
            }
            foreach (array_merge($previous, $favorites) as $activity) {
                if (!is_string($activity) || !preg_match('/\A[^\p{Cc}]{1,100}\z/u', $activity)) {
                    throw new DomainException('Choose valid favorite workouts.', 422);
                }
            }

            $selected = array_unique($favorites);
            $add = array_diff($selected, $previous, $current);
            foreach ($add as $activity) {
                if (!in_array($activity, $activities, true)) {
                    throw new DomainException('Choose valid favorite workouts.', 422);
                }
            }
            $delete = $db->prepare('DELETE FROM user_favorites WHERE user_id = ? AND activity_name = ?');
            foreach (array_diff($previous, $selected) as $activity) {
                $delete->execute([$userId, $activity]);
            }
            $insert = $db->prepare('INSERT INTO user_favorites (user_id, activity_name)
                SELECT ?, ? WHERE NOT EXISTS (
                    SELECT 1 FROM user_favorites WHERE user_id = ? AND activity_name = ?
                )');
            foreach ($add as $activity) {
                $insert->execute([$userId, $activity, $userId, $activity]);
            }
            return;
    }
    throw new DomainException('Unknown profile action.', 400);
}

function profileImagePath(?string $key): ?string
{
    return $key !== null && preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|gif|webp)\z/', $key)
            ? __DIR__ . '/../../includes/profile_avatars/' . $key . '.php'
            : null;
}

function storeProfileImage(array $file): string
{
    $tmp = $file['tmp_name'] ?? '';
    if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($tmp) || !is_uploaded_file($tmp)
            || ($file['size'] ?? 0) < 1 || $file['size'] > 2 * 1024 * 1024) {
        throw new DomainException('Choose a profile picture under 2 MB.', 422);
    }
    $image = @getimagesize($tmp);
    $extensions = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
    $extension = $extensions[$image[2] ?? 0] ?? null;
    if (!$extension || $image[0] > 8192 || $image[1] > 8192) {
        throw new DomainException('Choose a JPEG, PNG, GIF or WebP image up to 8192 pixels per side.', 422);
    }
    $key = bin2hex(random_bytes(16)) . '.' . $extension;
    $path = profileImagePath($key);
    $directory = dirname($path);
    if (!is_dir($directory) && !@mkdir($directory, 0700) && !is_dir($directory)) {
        throw new RuntimeException('Could not create the avatar storage directory.');
    }
    $bytes = file_get_contents($tmp);
    if ($bytes === false) {
        throw new RuntimeException('Could not read the uploaded avatar.');
    }

    // PHP returns a 404 on direct requests. The authenticated endpoint streams only the image bytes.
    $content = PROFILE_IMAGE_HEADER . $bytes;
    if (@file_put_contents($path, $content, LOCK_EX) !== strlen($content)) {
        if (is_file($path)) @unlink($path);
        throw new RuntimeException('Could not write the profile image.');
    }
    @chmod($path, 0600);
    return $key;
}

function sendProfileImage(?string $key): void
{
    $path = profileImagePath($key);
    $file = $path && is_file($path) ? @fopen($path, 'rb') : false;
    if (!$file || fread($file, strlen(PROFILE_IMAGE_HEADER)) !== PROFILE_IMAGE_HEADER) {
        if ($file) fclose($file);
        http_response_code(404);
        return;
    }
    $mime = ['jpg' => 'jpeg', 'png' => 'png', 'gif' => 'gif', 'webp' => 'webp'];
    header('Content-Type: image/' . $mime[pathinfo($key, PATHINFO_EXTENSION)]);
    header('X-Content-Type-Options: nosniff');
    fpassthru($file);
    fclose($file);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script src="../js/fitlife-appearance.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="profile-csrf" content="<?= htmlspecialchars($profileCsrf, ENT_QUOTES, 'UTF-8') ?>">
    <title>FitLife | My Profile</title>
    <link rel="stylesheet" href="../css/profile.css">
    <link rel="stylesheet" href="../css/layout.css">
    <link rel="stylesheet" href="../css/sidebar.css?v=1">
    <script id="profileData" type="application/json"><?= json_encode(
                $profileData,
                JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE
        ) ?></script>
    <script src="../js/profile.js?v=protect-email" defer></script>
    <link rel="stylesheet" href="../css/fitlife-appearance.css">
</head>
<body>

<div class="app">

    <!-- SIDEBAR -->
    <aside class="sidebar">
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
            <a class="nav-item active" href="profile.php" aria-current="page">
                ♙ &nbsp; Profile
            </a>
            <a class="nav-item" href="settings.php">⚙ &nbsp; Settings</a>
        </nav>

        <div class="sidebar-bottom">
            <div class="avatar" id="sidebarAvatar" aria-hidden="true">FL</div>
            <div><strong id="sidebarName" dir="auto"><?= htmlspecialchars($profileData['fullName'], ENT_QUOTES, 'UTF-8') ?></strong>
                <small>Personal account</small>
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <header class="page-header">
            <div>
                <p class="eyebrow">YOUR FITNESS JOURNEY ✦</p>
                <h1>My <span>Profile</span></h1>
                <p class="subtitle">Your personal fitness space, all in one place.</p>
            </div>
            <div class="header-icon">✦</div>
        </header>

        <!-- PROFILE HEADER -->
        <section class="profile-banner">
            <div class="profile-identity">
                <div class="profile-avatar" id="profileAvatar">FL</div>
                <div>
                    <span class="member-badge">✦ FITLIFE MEMBER</span>
                    <h2 id="displayName">FitLife Member</h2>
                    <p id="displayEmail">No email added</p>
                    <small>Your fitness journey, your way</small>
                </div>
            </div>

            <div class="banner-actions">
                <a class="primary-btn" href="settings.php">
                    ⚙ Manage Account
                </a>
                <button class="outline-btn" id="changeAvatarBtn" type="button">
                    ◉ Change Avatar
                </button>
            </div>
        </section>

        <!-- PROFILE CARDS -->
        <div class="profile-grid">

            <!-- PERSONAL INFO -->
            <section class="panel">
                <div class="section-heading">
                    <div>
                        <h3>Personal Information</h3>
                        <p>Your account details</p>
                    </div>
                    <span class="panel-icon">♙</span>
                </div>

                <div class="detail-row">
                    <span>Full Name</span>
                    <strong id="infoName">FitLife Member</strong>
                </div>
                <div class="detail-row">
                    <span>Email</span>
                    <strong id="infoEmail">Not provided</strong>
                </div>
                <div class="detail-row">
                    <span>Age</span>
                    <strong id="infoAge">Not provided</strong>
                </div>
                <div class="detail-row">
                    <span>Fitness Level</span>
                    <strong id="infoLevel">Beginner</strong>
                </div>

                <button class="card-action" id="editInfoBtn" type="button">
                    Edit Details →
                </button>
            </section>

            <!-- PREFERENCES -->
            <section class="panel">
                <div class="section-heading">
                    <div>
                        <h3>Fitness Preferences</h3>
                        <p>Make your workouts your own</p>
                    </div>
                    <span class="panel-icon">◈</span>
                </div>

                <div class="detail-row">
                    <span>Training Location</span>
                    <strong id="infoLocation">Not selected</strong>
                </div>
                <div class="detail-row">
                    <span>Fitness Goal</span>
                    <strong id="infoGoal">Not selected</strong>
                </div>
                <div class="detail-row">
                    <span>Favorite Activity</span>
                    <strong id="infoActivity">Not selected</strong>
                </div>

                <button class="card-action" id="editPreferencesBtn" type="button">
                    Customize Preferences →
                </button>
            </section>

            <!-- ACHIEVEMENTS -->
            <section class="panel"<?= $showAchievements === false || (bool) $showAchievements ? '' : ' hidden' ?>>
                <div class="section-heading">
                    <div>
                        <h3>My Achievements</h3>
                        <p>Celebrate your milestones</p>
                    </div>
                    <span class="panel-icon">★</span>
                </div>

                <div class="achievement-list">
                    <div class="achievement">
                        <span class="achievement-icon">✦</span>
                        <div>
                            <strong>First Workout</strong>
                            <small id="firstWorkoutStatus">Loading…</small>
                        </div>
                    </div>

                    <div class="achievement">
                        <span class="achievement-icon">★</span>
                        <div>
                            <strong>Consistency Star</strong>
                            <small id="consistencyStatus">Loading…</small>
                        </div>
                    </div>

                    <div class="achievement">
                        <span class="achievement-icon">◈</span>
                        <div>
                            <strong>Workout Explorer</strong>
                            <small id="explorerStatus">Loading…</small>
                        </div>
                    </div>
                </div>

                <button class="card-action" id="viewBadgesBtn" type="button">
                    View Badges →
                </button>
            </section>

            <!-- WORKOUT STREAK -->
            <section class="panel">
                <div class="section-heading">
                    <div>
                        <h3>Workout Streak</h3>
                        <p>Your weekly activity</p>
                    </div>
                    <span class="panel-icon">⚡</span>
                </div>

                <div class="streak-number">
                    <strong id="streakCount">0</strong>
                    <span>day streak</span>
                </div>

                <p class="streak-message" id="streakMessage">
                    Your next workout is a fresh start!
                </p>

                <div class="streak-days" id="streakDays">
                    <div><span>M</span><b>·</b></div>
                    <div><span>T</span><b>·</b></div>
                    <div><span>W</span><b>·</b></div>
                    <div><span>T</span><b>·</b></div>
                    <div><span>F</span><b>·</b></div>
                    <div><span>S</span><b>·</b></div>
                    <div><span>S</span><b>·</b></div>
                </div>

                <a class="card-action" href="progress.php">
                    View Progress →
                </a>
            </section>

        </div>

        <!-- FAVORITE WORKOUTS -->
        <section class="panel favorites-panel" id="favorite-workouts">
            <div class="section-heading">
                <div>
                    <h3>Favorite Workouts</h3>
                    <p>Your favorite ways to stay active</p>
                </div>
                <span class="panel-icon">♡</span>
            </div>

            <div class="favorite-tags" id="favoriteTags">
                <p class="empty-message">
                    No favorites yet. Choose activities you enjoy!
                </p>
            </div>

            <button class="card-action" id="manageFavoritesBtn" type="button">
                Manage Favorites →
            </button>
        </section>

        <footer>FITLIFE © 2026 · Progress at your own pace.</footer>
    </main>
</div>

<!-- PERSONAL INFORMATION MODAL -->
<div class="modal-overlay" id="personalModal" hidden>
    <div class="modal" role="dialog" aria-modal="true"
         aria-labelledby="personalModalTitle">

        <div class="modal-header">
            <div>
                <p class="eyebrow">PERSONAL DETAILS ✦</p>
                <h2 id="personalModalTitle">Edit Personal Info</h2>
            </div>
            <button class="close-btn" type="button" data-close aria-label="Close">×</button>
        </div>

        <form id="personalForm">
            <div class="form-grid">
                <div class="form-field">
                    <label for="fullName">Full Name *</label>
                    <input id="fullName" type="text" maxlength="100" required>
                </div>
                <div class="form-field">
                    <label for="email">Email Address *</label>
                    <input id="email" type="email" maxlength="150" required>
                </div>
                <div class="form-field">
                    <label for="age">Age (optional)</label>
                    <input id="age" type="number" min="1" max="120">
                </div>
                <div class="form-field">
                    <label for="fitnessLevel">Fitness Level</label>
                    <select id="fitnessLevel">
                        <option value="Beginner">Beginner</option>
                        <option value="Intermediate">Intermediate</option>
                        <option value="Advanced">Advanced</option>
                    </select>
                </div>
            </div>

            <div class="form-field" id="emailPasswordField" hidden>
                <label for="emailCurrentPassword">Current password to change your email</label>
                <input id="emailCurrentPassword" type="password" autocomplete="current-password">
            </div>

            <p class="required-note">Fields with * are required.</p>

            <div class="modal-actions">
                <button class="cancel-btn" type="button" data-close>Cancel</button>
                <button class="primary-btn" type="submit">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- PREFERENCES MODAL -->
<div class="modal-overlay" id="preferencesModal" hidden>
    <div class="modal" role="dialog" aria-modal="true"
         aria-labelledby="preferencesModalTitle">

        <div class="modal-header">
            <div>
                <p class="eyebrow">YOUR WORKOUT STYLE ✦</p>
                <h2 id="preferencesModalTitle">Customize Preferences</h2>
            </div>
            <button class="close-btn" type="button" data-close aria-label="Close">×</button>
        </div>

        <form id="preferencesForm">
            <div class="form-field">
                <label>Where do you prefer to train?</label>
                <div class="choice-grid">
                    <label class="choice-card">
                        <input type="radio" name="trainingLocation" value="Gym">
                        <span class="choice-symbol">◈</span>
                        <strong>Gym</strong>
                        <small>Train at the gym</small>
                    </label>

                    <label class="choice-card">
                        <input type="radio" name="trainingLocation" value="In Home">
                        <span class="choice-symbol">⌂</span>
                        <strong>In Home</strong>
                        <small>Train at home</small>
                    </label>
                </div>
            </div>

            <div class="form-grid preferences-fields">
                <div class="form-field">
                    <label for="fitnessGoal">Fitness Goal</label>
                    <select id="fitnessGoal">
                        <option value="">Not selected</option>
                        <option>Build Strength</option>
                        <option>Improve Endurance</option>
                        <option>Stay Active</option>
                        <option>Improve Flexibility</option>
                        <option>General Wellness</option>
                    </select>
                </div>

                <div class="form-field">
                    <label for="favoriteActivity">Favorite Activity</label>
                    <select id="favoriteActivity">
                        <option value="">Not selected</option>
                        <option>Strength Training</option>
                        <option>Cardio</option>
                        <option>Yoga Flow</option>
                        <option>Indoor Cycling</option>
                    </select>
                </div>
            </div>

            <div class="modal-actions">
                <button class="cancel-btn" type="button" data-close>Cancel</button>
                <button class="primary-btn" type="submit">Save Preferences</button>
            </div>
        </form>
    </div>
</div>

<!-- FAVORITES MODAL -->
<div class="modal-overlay" id="favoritesModal" hidden>
    <div class="modal" role="dialog" aria-modal="true"
         aria-labelledby="favoritesModalTitle">

        <div class="modal-header">
            <div>
                <p class="eyebrow">YOUR FAVORITES ♡</p>
                <h2 id="favoritesModalTitle">Choose Favorite Workouts</h2>
                <p class="modal-description">Tap the heart to save an activity.</p>
            </div>
            <button class="close-btn" type="button" data-close aria-label="Close">×</button>
        </div>

        <div class="favorite-choice-grid" id="favoriteChoiceGrid">
            <button type="button" class="favorite-choice" data-favorite="Strength Training">
                <span class="choice-symbol">✦</span>
                <strong>Strength Training</strong>
                <span class="heart">♡</span>
            </button>

            <button type="button" class="favorite-choice" data-favorite="Cardio">
                <span class="choice-symbol">♥</span>
                <strong>Cardio</strong>
                <span class="heart">♡</span>
            </button>

            <button type="button" class="favorite-choice" data-favorite="Yoga Flow">
                <span class="choice-symbol">☼</span>
                <strong>Yoga Flow</strong>
                <span class="heart">♡</span>
            </button>

            <button type="button" class="favorite-choice" data-favorite="Indoor Cycling">
                <span class="choice-symbol">◉</span>
                <strong>Indoor Cycling</strong>
                <span class="heart">♡</span>
            </button>
        </div>

        <div class="modal-actions">
            <button class="cancel-btn" type="button" data-close>Cancel</button>
            <button class="primary-btn" type="button" id="saveFavoritesBtn">
                Save Favorites
            </button>
        </div>
    </div>
</div>

<!-- ACHIEVEMENTS MODAL -->
<div class="modal-overlay" id="badgesModal" hidden>
    <div class="modal" role="dialog" aria-modal="true"
         aria-labelledby="badgesModalTitle">

        <div class="modal-header">
            <div>
                <p class="eyebrow">YOUR MILESTONES ★</p>
                <h2 id="badgesModalTitle">Achievement Badges</h2>
            </div>
            <button class="close-btn" type="button" data-close aria-label="Close">×</button>
        </div>

        <div class="badge-grid">
            <div class="badge-card">
                <div class="badge-art">✦</div>
                <h3>First Workout</h3>
                <p>Complete your first workout.</p>
                <small id="badgeFirst">Loading…</small>
            </div>

            <div class="badge-card">
                <div class="badge-art">★</div>
                <h3>Consistency Star</h3>
                <p>Be active three days in a row.</p>
                <small id="badgeConsistency">Loading…</small>
            </div>

            <div class="badge-card">
                <div class="badge-art">◈</div>
                <h3>Workout Explorer</h3>
                <p>Try strength training, cardio, yoga and indoor cycling.</p>
                <small id="badgeExplorer">Loading…</small>
            </div>
        </div>

        <div class="modal-actions">
            <button class="primary-btn" type="button" data-close>Done</button>
        </div>
    </div>
</div>

<!-- AVATAR INPUT -->
<input type="file" id="avatarInput" accept="image/jpeg,image/png,image/gif,image/webp" hidden>

<!-- NOTIFICATION -->
<div class="toast" id="toast" role="status" aria-live="polite"></div>

</body>
</html>
