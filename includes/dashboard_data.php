<?php

require_once __DIR__ . '/auth_check.php';

$userId = (int) $_SESSION['user_id'];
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
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    http_response_code(503);
    exit('Dashboard data is temporarily unavailable. Please try again.');
}
