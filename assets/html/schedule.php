<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$scheduleUserId = (int) $_SESSION['user_id'];
$_SESSION['schedule_csrf'] = $_SESSION['schedule_csrf'] ?? bin2hex(random_bytes(32));
$scheduleCsrf = $_SESSION['schedule_csrf'];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method !== 'GET' || ($_GET['schedule_data'] ?? null) === '1') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');

    $pdo = null;
    try {
        if ($method !== 'GET' && $method !== 'POST') {
            header('Allow: GET, POST');
            throw new DomainException('Method not allowed.', 405);
        }

        if ($method === 'POST') {
            $submittedToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            if (!hash_equals($scheduleCsrf, $submittedToken)) {
                throw new DomainException('Reload the page and try again.', 403);
            }
            $body = file_get_contents('php://input', false, null, 0, 16385);
            if ($body === false || strlen($body) > 16384) {
                throw new DomainException('Request is too large.', 413);
            }
            $input = json_decode($body, true);
            if (!is_array($input)) {
                throw new DomainException('Invalid request.', 400);
            }
        }

        $pdo = require __DIR__ . '/../../includes/db.php';
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        if ($method === 'POST') {
            $pdo->beginTransaction();
            // Serialize schedule writes for this account, including checks for occupied slots.
            $lock = $pdo->prepare('SELECT user_id FROM users WHERE user_id = ? FOR UPDATE');
            $lock->execute([$scheduleUserId]);
            if ($lock->fetchColumn() === false) {
                throw new DomainException('Sign in again to continue.', 401);
            }
            $lock->closeCursor();
            applyScheduleChange($pdo, $scheduleUserId, $input);
        }

        $query = $pdo->prepare(
                'SELECT schedule_id AS id, workout_type AS type, workout_date AS date,
                    workout_time AS time, duration, completed
             FROM schedule WHERE user_id = ?
             ORDER BY workout_date, workout_time, schedule_id'
        );
        $query->execute([$scheduleUserId]);
        $workouts = $query->fetchAll(PDO::FETCH_ASSOC);
        foreach ($workouts as &$workout) {
            $workout['id'] = (int) $workout['id'];
            $workout['duration'] = (int) $workout['duration'];
            $workout['completed'] = (bool) $workout['completed'];
            $workout['time'] = substr($workout['time'], 0, 5);
        }
        unset($workout);
        $response = json_encode(['workouts' => $workouts], JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
        if ($pdo->inTransaction()) {
            $pdo->commit();
        }
        echo $response;
    } catch (Throwable $error) {
        if ($pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $status = 503;
        $message = 'The schedule is temporarily unavailable. Please try again.';
        if ($error instanceof DomainException) {
            $status = $error->getCode();
            $message = $error->getMessage();
        } else {
            error_log($error->getMessage());
        }
        http_response_code($status);
        echo json_encode(['error' => $message]);
    }
    exit;
}

function scheduleWorkoutFields($workout): array
{
    if (!is_array($workout)) {
        throw new DomainException('Invalid workout.', 422);
    }
    $type = $workout['type'] ?? null;
    $date = $workout['date'] ?? null;
    $time = $workout['time'] ?? null;
    $duration = $workout['duration'] ?? null;

    if (!is_string($type) || !preg_match('/\A.{1,50}\z/us', trim($type))
            || !is_string($date) || !preg_match('/\A[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}\z/', $date)
            || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))
            || !is_string($time) || !preg_match('/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]\z/', $time)
            || !is_int($duration) || $duration < 1 || $duration > 1440) {
        throw new DomainException('Choose a valid workout type, date, time and duration.', 422);
    }
    if ($date <= (new DateTimeImmutable('today'))->format('Y-m-d')) {
        throw new DomainException('Choose a workout date from tomorrow onward.', 422);
    }
    return [trim($type), $date, $time . ':00', $duration];
}

function ensureScheduleSlotIsFree(PDO $pdo, int $userId, array $fields, int $excludedId = 0): void
{
    $check = $pdo->prepare(
            'SELECT schedule_id FROM schedule
         WHERE user_id = ? AND workout_date = ? AND workout_time >= ?
           AND workout_time < ADDTIME(?, \'00:01:00\') AND schedule_id <> ? LIMIT 1'
    );
    $check->execute([$userId, $fields[1], $fields[2], $fields[2], $excludedId]);
    if ($check->fetchColumn() !== false) {
        throw new DomainException('Another workout is scheduled at this time.', 409);
    }
}

function applyScheduleChange(PDO $pdo, int $userId, array $input): void
{
    $action = $input['action'] ?? null;
    if ($action === 'add') {
        $items = $input['workouts'] ?? null;
        if (!is_array($items) || count($items) < 1 || count($items) > 5) {
            throw new DomainException('Choose between one and five workouts.', 422);
        }
        $insert = $pdo->prepare(
                'INSERT INTO schedule (user_id, workout_type, workout_date, workout_time, duration)
             VALUES (?, ?, ?, ?, ?)'
        );
        foreach ($items as $item) {
            $fields = scheduleWorkoutFields($item);
            ensureScheduleSlotIsFree($pdo, $userId, $fields);
            $insert->execute(array_merge([$userId], $fields));
        }
        return;
    }

    if (!in_array($action, ['edit', 'complete', 'delete'], true)) {
        throw new DomainException('Unknown schedule action.', 400);
    }
    $id = $input['id'] ?? null;
    if (!is_int($id) || $id < 1 || $id > 2147483647) {
        throw new DomainException('Invalid workout ID.', 422);
    }

    $select = $pdo->prepare(
            'SELECT workout_type, duration FROM schedule WHERE user_id = ? AND schedule_id = ? FOR UPDATE'
    );
    $select->execute([$userId, $id]);
    $current = $select->fetch(PDO::FETCH_ASSOC);
    if ($current === false) {
        throw new DomainException('Workout not found. Reload your schedule.', 404);
    }
    $select->closeCursor();

    if ($action === 'edit') {
        $fields = scheduleWorkoutFields($input['workout'] ?? null);
        ensureScheduleSlotIsFree($pdo, $userId, $fields, $id);
        $update = $pdo->prepare(
                'UPDATE schedule SET workout_type = ?, workout_date = ?, workout_time = ?, duration = ?
             WHERE user_id = ? AND schedule_id = ?'
        );
        $update->execute(array_merge($fields, [$userId, $id]));
        $history = $pdo->prepare(
                'UPDATE workout_history SET workout_name = ?, workout_type = ?, duration = ?
             WHERE user_id = ? AND schedule_id = ?'
        );
        $history->execute([$fields[0], $fields[0], $fields[3], $userId, $id]);
        return;
    }

    if ($action === 'delete') {
        // Keep completed workouts in the dashboard history after deleting the appointment.
        $detach = $pdo->prepare('UPDATE workout_history SET schedule_id = NULL WHERE user_id = ? AND schedule_id = ?');
        $detach->execute([$userId, $id]);
        $delete = $pdo->prepare('DELETE FROM schedule WHERE user_id = ? AND schedule_id = ?');
        $delete->execute([$userId, $id]);
        return;
    }

    $completed = $input['completed'] ?? null;
    if (!is_bool($completed)) {
        throw new DomainException('Invalid completion status.', 422);
    }

    if ($completed) {
        $history = $pdo->prepare('SELECT history_id FROM workout_history WHERE user_id = ? AND schedule_id = ? LIMIT 1');
        $history->execute([$userId, $id]);
        $hasHistory = $history->fetchColumn() !== false;
        $history->closeCursor();
        if (!$hasHistory) {
            $insertHistory = $pdo->prepare(
                    'INSERT INTO workout_history
                 (user_id, schedule_id, workout_name, workout_type, duration, completed_at)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $insertHistory->execute([
                    $userId, $id, $current['workout_type'], $current['workout_type'],
                    $current['duration'], (new DateTimeImmutable())->format('Y-m-d H:i:s'),
            ]);
        }
    } else {
        $undo = $pdo->prepare('DELETE FROM workout_history WHERE user_id = ? AND schedule_id = ?');
        $undo->execute([$userId, $id]);
    }

    $update = $pdo->prepare('UPDATE schedule SET completed = ? WHERE user_id = ? AND schedule_id = ?');
    $update->execute([(int) $completed, $userId, $id]);
}

//require __DIR__ . '/../../includes/sidebar_account.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script src="../js/fitlife-appearance.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="schedule-csrf" content="<?= htmlspecialchars($scheduleCsrf, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="schedule-time-zone" content="<?= htmlspecialchars(date_default_timezone_get(), ENT_QUOTES, 'UTF-8') ?>">
    <title>FitLife | Schedule</title>
    <link rel="stylesheet" href="../css/schedule.css">
    <link rel="stylesheet" href="../css/layout.css">
    <link rel="stylesheet" href="../css/sidebar.css?v=1">
    <script src="../js/schedule.js?v=generated-times" defer></script>
    <link rel="stylesheet" href="../css/fitlife-appearance.css">
</head>
<body>

<div class="app">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <a href="index.php" class="logo">✦ Fit<span>Life</span></a>

        <div class="small-label">MAIN MENU</div>


        <nav>
            <a class="nav-item" href="index.php">◫ &nbsp; Dashboard</a>
            <a class="nav-item" href="welcome.php">◈ &nbsp; Workouts</a>
            <a class="nav-item active" href="schedule.php" aria-current="page">▦ &nbsp; Schedule</a>
            <a class="nav-item" href="nutrition.php">♡ &nbsp; Nutrition</a>
            <a class="nav-item" href="progress.php">▥ &nbsp; Progress</a>
            <a class="nav-item" href="community.php">✦ &nbsp; Community</a>
        </nav>


        <div class="small-label second">ACCOUNT</div>

        <nav>
            <a href="profile.php" class="nav-item">♙ &nbsp; Profile</a>
            <a href="settings.php" class="nav-item">⚙ &nbsp; Settings</a>
        </nav>

        <?php require __DIR__ . '/../../includes/sidebar_identity.php'; ?>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <header class="page-header">
            <div>
                <p class="eyebrow">YOUR FITNESS JOURNEY ✦</p>
                <h1>My <span>Schedule</span></h1>
                <p class="subtitle">
                    Plan your workouts. Own your week.
                </p>
            </div>

            <div class="header-date" id="todayDate"></div>
        </header>

        <!-- HERO -->
        <section class="hero">
            <div class="hero-text">
                <div class="pill">✦ WORKOUT PLANNER</div>

                <h2>
                    Plan Your Week.<br>
                    <span>Reach Your Goals.</span>
                </h2>

                <p>
                    Build your own workout routine or let FitLife
                    suggest a personalized weekly plan.
                </p>
            </div>

            <div class="hero-decoration">✦</div>
        </section>

        <!-- STATISTICS -->
        <section class="stats-grid">

            <div class="stat-card">
                <p>Scheduled Workouts</p>
                <h2 id="scheduledCount">0</h2>
                <small>Total planned sessions</small>
            </div>

            <div class="stat-card">
                <p>Completed Workouts</p>
                <h2 id="completedCount">0</h2>
                <small>Sessions completed</small>
            </div>

            <div class="stat-card">
                <p>Upcoming Workouts</p>
                <h2 id="upcomingCount">0</h2>
                <small>Sessions still planned</small>
            </div>

        </section>

        <!-- CHOOSE PLAN -->
        <section class="section">

            <div class="section-heading">
                <h2>Create Your Workout Schedule</h2>
                <p>Choose how you want to plan your fitness journey.</p>
            </div>

            <div class="mode-grid">

                <div class="mode-card">
                    <div class="mode-icon">▦</div>
                    <h3>Create My Own Plan</h3>

                    <p>
                        Choose your workouts, dates, times and duration.
                        Build your schedule your way.
                    </p>

                    <button type="button" class="primary-btn" id="manualModeBtn">
                        Create Plan →
                    </button>
                </div>

                <div class="mode-card">
                    <div class="mode-icon">✦</div>
                    <h3>Generate My Plan</h3>

                    <p>
                        Get a suggested workout schedule based
                        on your fitness goals and preferences.
                    </p>

                    <button type="button" class="primary-btn" id="generateModeBtn">
                        Generate Plan →
                    </button>
                </div>

            </div>
        </section>

        <!-- MANUAL SCHEDULING -->
        <section class="section panel hidden" id="manualPanel">

            <div class="panel-heading">
                <div>
                    <h2 id="manualTitle">Add New Workout</h2>
                    <p>Choose your workout details.</p>
                </div>

                <button type="button" class="close-btn"
                        data-close="manualPanel" aria-label="Close">
                    ✕
                </button>
            </div>

            <form id="workoutForm">

                <div class="form-grid">

                    <div class="field">
                        <label for="workoutType">Workout Type *</label>

                        <select id="workoutType" required>
                            <option value="">Select Workout</option>
                            <option>Strength Training</option>
                            <option>Cardio</option>
                            <option>Yoga Flow</option>
                            <option>Indoor Cycling</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="workoutDate">Workout Date *</label>
                        <input type="date" id="workoutDate" required>
                    </div>

                    <div class="field">
                        <label for="workoutTime">Workout Time *</label>
                        <input type="time" id="workoutTime" required>
                    </div>

                    <div class="field">
                        <label for="workoutDuration">Duration *</label>

                        <select id="workoutDuration" required>
                            <option value="20">20 Minutes</option>
                            <option value="30">30 Minutes</option>
                            <option value="45">45 Minutes</option>
                            <option value="60">60 Minutes</option>
                        </select>
                    </div>

                </div>

                <div class="form-actions">
                    <button type="button" class="secondary-btn" id="cancelManual">
                        Cancel
                    </button>

                    <button type="submit" class="primary-btn" id="saveWorkoutBtn">
                        Add Workout
                    </button>
                </div>

            </form>
        </section>

        <!-- SMART GENERATOR -->
        <section class="section panel hidden" id="generatorPanel">

            <div class="panel-heading">
                <div>
                    <h2>✦ Smart Schedule Generator</h2>
                    <p>Tell us your preferences to create a suggested plan.</p>
                </div>

                <button type="button" class="close-btn"
                        data-close="generatorPanel" aria-label="Close">
                    ✕
                </button>
            </div>

            <div class="form-grid">

                <div class="field">
                    <label for="fitnessGoal">Fitness Goal</label>

                    <select id="fitnessGoal">
                        <option value="general">General Fitness</option>
                        <option value="strength">Build Strength</option>
                        <option value="cardio">Cardio Fitness</option>
                        <option value="flexibility">Improve Flexibility</option>
                    </select>
                </div>

                <div class="field">
                    <label for="fitnessLevel">Fitness Level</label>

                    <select id="fitnessLevel">
                        <option value="beginner">Beginner</option>
                        <option value="intermediate">Intermediate</option>
                        <option value="advanced">Advanced</option>
                    </select>
                </div>

                <div class="field">
                    <label for="weeklyDays">Workout Days Per Week</label>

                    <select id="weeklyDays">
                        <option value="2">2 Days</option>
                        <option value="3" selected>3 Days</option>
                        <option value="4">4 Days</option>
                        <option value="5">5 Days</option>
                    </select>
                </div>

                <div class="field">
                    <label for="preferredDuration">Workout Duration</label>

                    <select id="preferredDuration">
                        <option value="20">20 Minutes</option>
                        <option value="30" selected>30 Minutes</option>
                        <option value="45">45 Minutes</option>
                        <option value="60">60 Minutes</option>
                    </select>
                </div>

            </div>

            <button type="button" class="primary-btn" id="generateScheduleBtn">
                ✦ Generate My Schedule
            </button>

            <!-- GENERATED PREVIEW -->
            <div class="preview hidden" id="generatedPreview">

                <div class="panel-heading">
                    <div>
                        <h3>Your Suggested Plan</h3>
                        <p>Review your schedule before saving.</p>
                    </div>
                </div>

                <div id="previewWorkouts"></div>

                <div class="form-actions">
                    <button type="button" class="secondary-btn" id="regenerateBtn">
                        Regenerate
                    </button>

                    <button type="button" class="primary-btn" id="saveGeneratedBtn">
                        Save Schedule
                    </button>
                </div>

            </div>

        </section>

        <!-- WEEKLY CALENDAR -->
        <section class="section panel">

            <div class="panel-heading">
                <div>
                    <h2>Weekly Calendar</h2>
                    <p id="weekRange">Your weekly workout plan</p>
                </div>

                <div class="calendar-controls">
                    <button type="button" class="icon-btn"
                            id="prevWeek" aria-label="Previous week">‹</button>
                    <button type="button" class="secondary-btn"
                            id="currentWeek">Current Week</button>
                    <button type="button" class="icon-btn"
                            id="nextWeek" aria-label="Next week">›</button>
                </div>
            </div>

            <div class="calendar-grid" id="calendarGrid"></div>

        </section>

        <!-- SCHEDULED WORKOUTS -->
        <section class="section panel">

            <div class="panel-heading">
                <div>
                    <h2>My Scheduled Workouts</h2>
                    <p>Manage and track your workout sessions.</p>
                </div>
            </div>

            <div class="workout-list" id="workoutList"></div>

        </section>

        <div id="toast" class="toast" role="status" aria-live="polite"></div>

    </main>
</div>

<!-- PURPLE DELETE CONFIRMATION -->
<div id="deleteModal" class="delete-modal hidden"
     role="dialog" aria-modal="true"
     aria-labelledby="deleteModalTitle"
     aria-describedby="deleteModalDescription">

    <div class="delete-modal-box">

        <div class="delete-modal-icon">🗑</div>

        <h2 id="deleteModalTitle">Delete Workout?</h2>

        <p id="deleteModalDescription">
            Are you sure you want to delete this workout?
            <br>
            This action cannot be undone.
        </p>

        <div class="delete-modal-actions">
            <button type="button" id="cancelDeleteBtn"
                    class="delete-cancel-btn">
                Cancel
            </button>

            <button type="button" id="confirmDeleteBtn"
                    class="delete-confirm-btn">
                Yes, Delete
            </button>
        </div>

    </div>
</div>

</body>
</html>
