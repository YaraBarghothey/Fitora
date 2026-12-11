<?php

require_once __DIR__ . '/auth_check.php';

$userId = (int) $_SESSION['user_id'];
header('Cache-Control: no-store');

$workoutTypes = [
    'Workout' => 'Other',
    'Strength Training' => 'Strength',
    'Cardio Session' => 'Cardio',
    'Yoga & Mobility' => 'Yoga',
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf()) {
        http_response_code(403);
        exit('Invalid request. Open the dashboard and try again.');
    }

    $token = post_value('workout_token');
    $name = post_value('workout_name');
    $duration = filter_var(post_value('duration'), FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 1440],
    ]);

    if ($duration === false || !isset($workoutTypes[$name])) {
        http_response_code(422);
        exit('Invalid workout. Go back and try again.');
    }

    if (!isset($_SESSION['dashboard_workout_tokens'][$token])) {
        header('Location: index.php', true, 303);
        exit;
    }

    try {
        $pdo = require __DIR__ . '/db.php';
        $insert = $pdo->prepare(
            'INSERT INTO workout_history
                (user_id, workout_name, workout_type, duration, completed_at)
             VALUES (?, ?, ?, ?, ?)'
        );
        $insert->execute([
            $userId,
            $name,
            $workoutTypes[$name],
            $duration,
            (new DateTimeImmutable())->format('Y-m-d H:i:s'),
        ]);
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        http_response_code(503);
        exit('The workout could not be saved. Go back and try again.');
    }

    unset($_SESSION['dashboard_workout_tokens'][$token]);
    $_SESSION['dashboard_workout_saved'] = true;
    header('Location: index.php', true, 303);
    exit;
}

$today = new DateTimeImmutable('today');
$monthStart = $today->modify('first day of this month');
$nextMonth = $monthStart->modify('+1 month');
$weekStart = $today->modify('monday this week');
$nextWeek = $weekStart->modify('+7 days');

$dashboard = [
    'monthWorkouts' => 0,
    'weekMinutes' => 0,
    'weekWorkouts' => 0,
    'weeklyTarget' => 3,
    'dailyMinutes' => array_fill(0, 7, 0),
];

try {
    $pdo = require __DIR__ . '/db.php';

    $month = $pdo->prepare(
        'SELECT COUNT(*)
         FROM workout_history
         WHERE user_id = ? AND completed_at >= ? AND completed_at < ?'
    );
    $month->execute([
        $userId,
        $monthStart->format('Y-m-d'),
        $nextMonth->format('Y-m-d'),
    ]);
    $dashboard['monthWorkouts'] = (int) $month->fetchColumn();

    $activity = $pdo->prepare(
        'SELECT DATE(completed_at) AS workout_day,
                COUNT(*) AS workout_count,
                SUM(duration) AS total_minutes
         FROM workout_history
         WHERE user_id = ? AND completed_at >= ? AND completed_at < ?
         GROUP BY DATE(completed_at)'
    );
    $activity->execute([
        $userId,
        $weekStart->format('Y-m-d'),
        $nextWeek->format('Y-m-d'),
    ]);

    foreach ($activity as $row) {
        $day = new DateTimeImmutable($row['workout_day']);
        $index = (int) $day->format('N') - 1;
        $minutes = (int) $row['total_minutes'];
        $dashboard['dailyMinutes'][$index] = $minutes;
        $dashboard['weekMinutes'] += $minutes;
        $dashboard['weekWorkouts'] += (int) $row['workout_count'];
    }

    $goal = $pdo->prepare(
        'SELECT target_workouts
         FROM weekly_goals
         WHERE user_id = ? AND week_start = ?
         ORDER BY goal_id DESC
         LIMIT 1'
    );
    $goal->execute([$userId, $weekStart->format('Y-m-d')]);

    $target = (int) $goal->fetchColumn();

    if ($target > 0) {
        $dashboard['weeklyTarget'] = $target;
    }

    $schedule = $pdo->prepare(
        'SELECT workout_type, workout_date, workout_time, duration
         FROM schedule
         WHERE user_id = ?
           AND completed = 0
           AND (workout_date > ? OR (workout_date = ? AND workout_time >= ?))
         ORDER BY workout_date, workout_time, schedule_id
         LIMIT 3'
    );
    $now = new DateTimeImmutable();
    $date = $now->format('Y-m-d');
    $schedule->execute([$userId, $date, $date, $now->format('H:i:s')]);
    $upcomingWorkouts = $schedule->fetchAll();
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    http_response_code(503);
    exit('Dashboard data is temporarily unavailable. Please try again.');
}

$dashboard['workoutSaved'] = !empty($_SESSION['dashboard_workout_saved']);
unset($_SESSION['dashboard_workout_saved']);

$workoutToken = bin2hex(random_bytes(32));
$tokens = $_SESSION['dashboard_workout_tokens'] ?? [];
$tokens[$workoutToken] = true;
$_SESSION['dashboard_workout_tokens'] = array_slice($tokens, -20, null, true);