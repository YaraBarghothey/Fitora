<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$progressUserId = (int) $_SESSION['user_id'];
$_SESSION['progress_csrf'] = $_SESSION['progress_csrf'] ?? bin2hex(random_bytes(32));
$progressCsrf = $_SESSION['progress_csrf'];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method !== 'GET' || ($_GET['progress_data'] ?? null) === '1') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');

    $pdo = null;
    try {
        if ($method !== 'GET' && $method !== 'POST') {
            header('Allow: GET, POST');
            throw new DomainException('Method not allowed.', 405);
        }
        $today = new DateTimeImmutable('today');
        $weekStart = $today->modify('monday this week')->format('Y-m-d');

        if ($method === 'POST') {
            if (!hash_equals($progressCsrf, $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
                throw new DomainException('Reload the page and try again.', 403);
            }
            $raw = file_get_contents('php://input', false, null, 0, 1025);
            $input = $raw === false || strlen($raw) > 1024 ? null : json_decode($raw, true);
            $target = $input['target'] ?? null;
            if (!is_int($target) || $target < 1 || $target > 14) {
                throw new DomainException('Choose a goal between 1 and 14.', 422);
            }
            if (($input['weekStart'] ?? null) !== $weekStart) {
                throw new DomainException('The week has changed. Refresh progress and try again.', 409);
            }
        }

        $pdo = require __DIR__ . '/../../includes/db.php';
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        if ($method === 'POST') {
            $response = ['weeklyGoal' => saveProgressGoal($pdo, $progressUserId, $weekStart, $target)];
        } else {
            $response = loadProgress($pdo, $progressUserId, $today, $weekStart);
        }

        echo json_encode($response, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    } catch (Throwable $error) {
        if ($pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($error instanceof DomainException) {
            http_response_code($error->getCode());
            echo json_encode(['error' => $error->getMessage()]);
        } else {
            error_log($error->getMessage());
            http_response_code(503);
            echo json_encode(['error' => 'Progress is temporarily unavailable. Please try again.']);
        }
    }
    exit;
}

function progressRows(PDO $pdo, string $sql, array $values): array
{
    $query = $pdo->prepare($sql);
    $query->execute($values);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

function progressGoal(PDO $pdo, int $userId, string $weekStart): ?array
{
    $rows = progressRows(
            $pdo,
            'SELECT goal_id, target_workouts FROM weekly_goals WHERE user_id = ? AND week_start = ?
         ORDER BY goal_id DESC LIMIT 1',
            [$userId, $weekStart]
    );
    return $rows[0] ?? null;
}

function saveProgressGoal(PDO $pdo, int $userId, string $weekStart, int $target): int
{
    $pdo->beginTransaction();
    $account = progressRows($pdo, 'SELECT user_id FROM users WHERE user_id = ? FOR UPDATE', [$userId]);
    if ($account === []) {
        throw new DomainException('Sign in again to continue.', 401);
    }
    $goal = progressGoal($pdo, $userId, $weekStart);
    if ($goal) {
        $save = $pdo->prepare('UPDATE weekly_goals SET target_workouts = ? WHERE user_id = ? AND goal_id = ?');
        $save->execute([$target, $userId, $goal['goal_id']]);
    } else {
        $save = $pdo->prepare('INSERT INTO weekly_goals (user_id, week_start, target_workouts) VALUES (?, ?, ?)');
        $save->execute([$userId, $weekStart, $target]);
    }
    $pdo->commit();
    return $target;
}

function progressWorkoutType(string $type): string
{
    return [
            'strength' => 'Strength Training',
            'strength training' => 'Strength Training',
            'cardio' => 'Cardio',
            'cardio session' => 'Cardio',
            'yoga' => 'Yoga Flow',
            'yoga flow' => 'Yoga Flow',
            'yoga & mobility' => 'Yoga Flow',
            'indoor cycling' => 'Indoor Cycling',
    ][strtolower(trim($type))] ?? $type;
}

function loadProgress(PDO $pdo, int $userId, DateTimeImmutable $today, string $weekStart): array
{
    $goal = progressGoal($pdo, $userId, $weekStart);
    $history = progressRows(
            $pdo,
            'SELECT workout_name AS name, workout_type AS type, duration, DATE(completed_at) AS date,
                TIME(completed_at) AS time
         FROM workout_history WHERE user_id = ? AND completed_at IS NOT NULL ORDER BY completed_at',
            [$userId]
    );
    $appointments = progressRows(
            $pdo,
            'SELECT s.workout_type AS name, s.workout_type AS type, s.duration, s.workout_date AS date,
                s.workout_time AS time, s.completed,
                EXISTS (
                    SELECT 1 FROM workout_history h
                    WHERE h.user_id = s.user_id AND h.schedule_id = s.schedule_id AND h.completed_at IS NOT NULL
                ) AS has_history
         FROM schedule s WHERE s.user_id = ?',
            [$userId]
    );
    $meals = progressRows(
            $pdo,
            'SELECT m.meal_date AS date, m.food_id AS foodId, f.name AS foodName
         FROM meals m JOIN foods f ON f.food_id = m.food_id WHERE m.user_id = ?',
            [$userId]
    );

    $workouts = [];
    foreach ($history as &$row) {
        $row['type'] = progressWorkoutType($row['type']);
        $row['time'] = substr($row['time'], 0, 5);
        $row['duration'] = (int) $row['duration'];
        $row['completed'] = true;
        $row['logged'] = true;
        $workouts[] = $row;
    }
    unset($row);
    $scheduledCompleted = 0;
    foreach ($appointments as $row) {
        $row['completed'] = (bool) $row['completed'];
        $scheduledCompleted += (int) $row['completed'];
        if ($row['has_history']) {
            continue;
        }
        unset($row['has_history']);
        $row['type'] = progressWorkoutType($row['type']);
        $row['time'] = substr($row['time'], 0, 5);
        $row['duration'] = (int) $row['duration'];
        $row['logged'] = false;
        $workouts[] = $row;
    }

    return [
            'today' => $today->format('Y-m-d'),
            'weekStart' => $weekStart,
            'weeklyGoal' => max(0, (int) ($goal['target_workouts'] ?? 0)) ?: 3,
            'workouts' => $workouts,
            'scheduledTotal' => count($appointments),
            'scheduledCompleted' => $scheduledCompleted,
            'meals' => $meals,
            'achievements' => progressAchievements($pdo, $userId, $history, $meals),
    ];
}

function progressAchievements(PDO $pdo, int $userId, array $history, array $meals): array
{
    $types = array_column($history, 'type');
    $dates = array_unique(array_column($history, 'date'));
    $previous = null;
    $streak = 0;
    $longest = 0;
    foreach ($dates as $date) {
        $streak = $date === $previous ? $streak + 1 : 1;
        $longest = max($longest, $streak);
        $previous = (new DateTimeImmutable($date))->modify('+1 day')->format('Y-m-d');
    }

    $rules = [
            'First Workout' => ['Complete your first workout', '✦', count($history) >= 1],
            '5 Workouts' => ['Complete five workouts', '★', count($history) >= 5],
            '10 Workouts' => ['Complete ten workouts', '🏆', count($history) >= 10],
            'Workout Explorer' => [
                    'Try strength training, cardio, yoga and indoor cycling', '◆',
                    array_diff(['Strength Training', 'Cardio', 'Yoga Flow', 'Indoor Cycling'], $types) === [],
            ],
            'Consistency Star' => ['Be active three days in a row', '✧', $longest >= 3],
            'Meal Logger' => ['Log your first food', '♡', $meals !== []],
    ];
    ensureProgressAchievements($pdo, $rules);
    $definitions = progressRows(
            $pdo,
            'SELECT a.achievement_id AS id, a.name AS title, a.description AS detail, a.icon,
                ua.earned_at IS NOT NULL AS unlocked
         FROM achievements a LEFT JOIN user_achievements ua
             ON ua.achievement_id = a.achievement_id AND ua.user_id = ?
         ORDER BY a.achievement_id',
            [$userId]
    );
    $award = $pdo->prepare(
            'INSERT INTO user_achievements (user_id, achievement_id) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE earned_at = earned_at'
    );
    $processed = [];
    $cards = [];
    foreach ($definitions as $definition) {
        $title = $definition['title'];
        if (isset($processed[$title])) {
            continue;
        }
        $processed[$title] = true;
        $rule = $rules[$title] ?? null;
        $definition['unlocked'] = (bool) $definition['unlocked'];
        if ($rule) {
            $definition['detail'] = $rule[0];
        }
        if (!$definition['unlocked'] && $rule && $rule[2]) {
            $award->execute([$userId, $definition['id']]);
            $definition['unlocked'] = true;
        }
        $cards[] = $definition;
    }
    return $cards;
}

function ensureProgressAchievements(PDO $pdo, array $rules): void
{
    $names = $pdo->query('SELECT name FROM achievements')->fetchAll(PDO::FETCH_COLUMN);
    if (array_diff(array_keys($rules), $names) === []) {
        return;
    }

    // Serialize the first-time definition inserts even when name has no UNIQUE constraint.
    $lock = (string) $pdo->query("SELECT CONCAT('fitlife_ach_', MD5(DATABASE()))")->fetchColumn();
    $result = progressRows($pdo, 'SELECT GET_LOCK(?, 5) AS acquired', [$lock]);
    if ((int) $result[0]['acquired'] !== 1) {
        throw new DomainException('Achievements are initializing. Refresh and try again.', 503);
    }
    try {
        $names = $pdo->query('SELECT name FROM achievements')->fetchAll(PDO::FETCH_COLUMN);
        $insert = $pdo->prepare('INSERT INTO achievements (name, description, icon) VALUES (?, ?, ?)');
        foreach (array_diff_key($rules, array_fill_keys($names, true)) as $name => $rule) {
            $insert->execute([$name, $rule[0], $rule[1]]);
        }
    } finally {
        progressRows($pdo, 'SELECT RELEASE_LOCK(?)', [$lock]);
    }
}
$favoriteCount = null;
try {
    $favoriteDb = require __DIR__ . '/../../includes/db.php';
    $favoriteDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $favoriteQuery = $favoriteDb->prepare('SELECT COUNT(DISTINCT activity_name) FROM user_favorites WHERE user_id = ?');
    $favoriteQuery->execute([$progressUserId]);
    $favoriteCount = (int) $favoriteQuery->fetchColumn();
} catch (PDOException $error) {
    error_log($error->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script src="../js/fitlife-appearance.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="progress-csrf" content="<?= htmlspecialchars($progressCsrf, ENT_QUOTES, 'UTF-8') ?>">
    <title>FitLife | Progress</title>
    <link rel="stylesheet" href="../css/progress.css">
    <link rel="stylesheet" href="../css/layout.css">
    <link rel="stylesheet" href="../css/sidebar.css?v=1">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js" defer></script>
    <script src="../js/progress.js?v=appearance" defer></script>
    <link rel="stylesheet" href="../css/fitlife-appearance.css">
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <a class="logo" href="index.php">✦ Fit<span>Life</span></a>
        <div class="small-label">MAIN MENU</div>
        <nav>
            <a class="nav-item" href="index.php">◫ &nbsp; Dashboard</a>
            <a class="nav-item" href="welcome.php">◈ &nbsp; Workouts</a>
            <a class="nav-item" href="schedule.php">▦ &nbsp; Schedule</a>
            <a class="nav-item" href="nutrition.php">♡ &nbsp; Nutrition</a>
            <a class="nav-item active" href="progress.php" aria-current="page">▥ &nbsp; Progress</a>
            <a class="nav-item" href="community.php">✦ &nbsp; Community</a>
        </nav>
        <div class="small-label second">ACCOUNT</div>
        <nav>
            <a class="nav-item" href="profile.php">♙ &nbsp; Profile</a>
            <a class="nav-item" href="settings.php">⚙ &nbsp; Settings</a>
        </nav>
        <?php require __DIR__ . '/../../includes/sidebar_identity.php'; ?>
    </aside>

    <main class="main-content">
        <header class="page-header">
            <div>
                <p class="eyebrow">YOUR FITNESS JOURNEY ✦</p>
                <h1>Your <span>Progress</span></h1>
                <p class="subtitle">Every activity counts. Explore your progress over time.</p>
            </div>
            <div class="header-actions">
                <select id="periodSelect" aria-label="Select period">
                    <option value="week">Weekly</option>
                    <option value="month">Monthly</option>
                    <option value="year">Yearly</option>
                </select>
                <button class="outline-btn" id="refreshBtn">↻ Refresh</button>
            </div>
        </header>

        <section class="hero">
            <div>
                <span class="pill">✦ PROGRESS TRACKER</span>
                <h2>Small Steps.<br><span>Big Progress.</span></h2>
                <p>Stay consistent, explore your activities, and celebrate milestones.</p>
                <a href="schedule.php" class="hero-link">View My Schedule →</a>
            </div>
            <div class="hero-symbol">↗</div>
        </section>

        <section class="stats-grid" aria-label="Progress overview">
            <article class="stat-card"><span>✓</span><p>Completed Workouts</p><h2 id="completedStat">0</h2><small>All-time total</small></article>
            <article class="stat-card"><span>◷</span><p>Workout Minutes</p><h2 id="minutesStat">0</h2><small>All-time total</small></article>
            <article class="stat-card"><span>▦</span><p>Active Days</p><h2 id="activeStat">0</h2><small>Unique workout dates</small></article>
            <article class="stat-card"><span>✦</span><p>Current Streak</p><h2 id="streakStat">0</h2><small>Consecutive active days</small></article>
            <article class="stat-card"><span>◫</span><p>Scheduled Workouts</p><h2 id="scheduledStat">0</h2><small>All-time total</small></article>
            <article class="stat-card"><span>◎</span><p>Completion Rate</p><h2 id="rateStat">0%</h2><small>Scheduled sessions marked complete</small></article>
            <article class="stat-card"><span>★</span><p>Longest Streak</p><h2 id="longestStat">0</h2><small>Consecutive active days</small></article>
            <article class="stat-card">
                <span aria-hidden="true">♡</span>
                <p>Favorite Workouts</p>
                <h2 class="small-stat"><?= $favoriteCount ?? '—' ?></h2>
                <a class="text-link" href="profile.php#favorite-workouts">View favorite workouts →</a>
                <small>Most completed type: <strong id="favoriteStat">—</strong></small>
            </article>
        </section>

        <section class="charts-grid">
            <article class="panel chart-panel wide">
                <div class="section-heading"><div><h2>Workout Activity</h2><p>Completed workouts by period</p></div><span class="section-tag" id="activityPeriod">Weekly</span></div>
                <div class="chart-wrap"><canvas id="activityChart"></canvas></div>
            </article>
            <article class="panel chart-panel">
                <div class="section-heading"><div><h2>Workout Distribution</h2><p>Completed workout types</p></div></div>
                <div class="chart-wrap"><canvas id="distributionChart"></canvas></div>
            </article>
            <article class="panel chart-panel">
                <div class="section-heading"><div><h2>Workout Duration Trend</h2><p>Completed workout minutes</p></div></div>
                <div class="chart-wrap"><canvas id="durationChart"></canvas></div>
            </article>
        </section>

        <section class="panel">
            <div class="section-heading">
                <div><h2>Activity Calendar</h2><p>Click a day to see completed workouts</p></div>
                <div class="calendar-controls">
                    <button class="icon-btn" id="prevMonth" aria-label="Previous month">‹</button>
                    <strong id="calendarMonth"></strong>
                    <button class="icon-btn" id="nextMonth" aria-label="Next month">›</button>
                </div>
            </div>
            <div class="calendar-grid" id="activityCalendar"></div>
            <div class="calendar-legend"><span class="legend-box"></span> No completed workouts <span class="legend-box active"></span> Active day</div>
            <div class="selected-day-details" id="selectedDayDetails">Select a date to view details.</div>
        </section>

        <section class="two-column">
            <article class="panel">
                <div class="section-heading"><div><h2>Weekly Goals</h2><p>Set a realistic workout goal</p></div><span class="section-tag">Personal</span></div>
                <form id="goalForm" class="goal-form">
                    <label for="weeklyGoal">Workouts per week</label>
                    <input id="weeklyGoal" type="number" min="1" max="14" value="3" required>
                    <button class="primary-btn" type="submit">Save Goal</button>
                </form>
                <div class="goal-summary"><strong id="goalCount">0 / 3 workouts</strong><span id="goalPercent">0%</span></div>
                <div class="progress-track"><div class="progress-fill" id="goalBar"></div></div>
                <p class="muted-note" id="goalMessage"></p>
            </article>

            <article class="panel">
                <div class="section-heading"><div><h2>Achievements</h2><p>Milestones from completed activities</p></div></div>
                <div class="achievements" id="achievements"></div>
            </article>
        </section>

        <section class="panel">
            <div class="section-heading"><div><h2>Nutrition Progress</h2><p>Meal logging and food variety</p></div><a class="text-link" href="nutrition.php">Open Nutrition →</a></div>
            <div class="nutrition-stats">
                <div><small>Days With Meals</small><strong id="mealDaysStat">0</strong></div>
                <div><small>Meals Logged</small><strong id="mealsStat">0</strong></div>
                <div><small>Different Foods</small><strong id="foodVarietyStat">0</strong></div>
                <div><small>Most Logged Food</small><strong id="topFoodStat">—</strong></div>
            </div>
            <div class="chart-wrap nutrition-chart"><canvas id="nutritionChart"></canvas></div>
            <p class="muted-note">Nutrition statistics reflect recorded entries, not dietary quality or personal health.</p>
        </section>

        <section class="panel">
            <div class="section-heading"><div><h2>Workout History</h2><p>Search and filter completed or scheduled activities</p></div></div>
            <div class="filters">
                <input type="search" id="historySearch" placeholder="Search by name or type…">
                <select id="typeFilter"><option value="all">All Types</option></select>
                <select id="statusFilter">
                    <option value="all">All Statuses</option>
                    <option value="completed">Completed</option>
                    <option value="pending">Not Completed</option>
                </select>
                <input type="date" id="startDate" aria-label="Start date">
                <input type="date" id="endDate" aria-label="End date">
                <button class="outline-btn" id="clearFilters">Clear</button>
            </div>
            <div class="table-scroll">
                <table>
                    <thead><tr><th>Date</th><th>Workout</th><th>Time</th><th>Duration</th><th>Status</th></tr></thead>
                    <tbody id="historyBody"></tbody>
                </table>
            </div>
            <p class="muted-note" id="historyCount"></p>
        </section>

        <section class="two-column">
            <article class="panel">
                <div class="section-heading"><div><h2>Personal Insights</h2><p>Automatic observations from your data</p></div></div>
                <div class="insights" id="insights"></div>
            </article>
            <article class="panel">
                <div class="section-heading"><div><h2>Export Progress</h2><p>Save or print a summary of your activity</p></div></div>
                <p class="export-description">Download a workout history CSV or create a printable progress report.</p>
                <div class="export-actions">
                    <button class="primary-btn" id="exportCsv">↓ Export CSV</button>
                    <button class="outline-btn" id="printReport">▤ Print / Save PDF</button>
                </div>
            </article>
        </section>
        <p class="muted-note" id="progressStatus" role="status">Loading progress…</p>
        <div class="toast" id="toast" role="status"></div>
    </main>
</div>
</body>
</html>
