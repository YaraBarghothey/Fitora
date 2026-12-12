<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/fitlife_mail.php';

try {
    $config = fitlifeMailConfig();
    $zone = new DateTimeZone(($config['workout_timezone'] ?? '') ?: date_default_timezone_get());
    $db = require __DIR__ . '/../includes/db.php';
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $lock = 'fitlife:reminders:' . sha1((string) $db->query('SELECT DATABASE()')->fetchColumn());
    $acquire = $db->prepare('SELECT GET_LOCK(?, 0)');
    $acquire->execute([$lock]);
    if ((int) $acquire->fetchColumn() !== 1) {
        exit;
    }

    $hadFailure = false;
    try {
        $now = new DateTimeImmutable('now', $zone);
        $limit = $now->modify('+15 minutes');
        $due = $db->prepare('SELECT s.schedule_id, TIMESTAMP(s.workout_date, s.workout_time) AS scheduled_for
            FROM schedule s
            JOIN settings p ON p.user_id = s.user_id AND p.workout_reminders = 1
            LEFT JOIN fitlife_workout_reminder_log sent ON sent.schedule_id = s.schedule_id
                AND sent.scheduled_for = TIMESTAMP(s.workout_date, s.workout_time)
            WHERE s.completed = 0 AND sent.schedule_id IS NULL
              AND s.workout_date BETWEEN ? AND ?
              AND TIMESTAMP(s.workout_date, s.workout_time) > ?
              AND TIMESTAMP(s.workout_date, s.workout_time) <= ?
            ORDER BY scheduled_for, s.schedule_id LIMIT 100');
        $due->execute([$now->format('Y-m-d'), $limit->format('Y-m-d'),
            $now->format('Y-m-d H:i:s'), $limit->format('Y-m-d H:i:s')]);
        $candidates = $due->fetchAll(PDO::FETCH_ASSOC);

        $current = $db->prepare('SELECT s.workout_type, u.email
            FROM schedule s JOIN users u ON u.user_id = s.user_id
            JOIN settings p ON p.user_id = s.user_id AND p.workout_reminders = 1
            WHERE s.schedule_id = ? AND s.completed = 0
                AND TIMESTAMP(s.workout_date, s.workout_time) = ?');
        $record = $db->prepare('INSERT INTO fitlife_workout_reminder_log (schedule_id, scheduled_for) VALUES (?, ?)');

        foreach ($candidates as $candidate) {
            $scheduled = new DateTimeImmutable($candidate['scheduled_for'], $zone);
            if ($scheduled <= new DateTimeImmutable('now', $zone)) {
                continue;
            }
            $current->execute([$candidate['schedule_id'], $candidate['scheduled_for']]);
            $workout = $current->fetch(PDO::FETCH_ASSOC);
            $current->closeCursor();
            if (!$workout || !filter_var($workout['email'], FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            try {
                $date = $scheduled->format('D, j M Y \a\t g:i A T');
                fitlifeSendMail($workout['email'], 'Upcoming FitLife workout',
                    "Your scheduled FitLife workout is coming up.\n\nWorkout: {$workout['workout_type']}\nTime: $date\n\nOpen FitLife → Schedule to see your plan.");
                $record->execute([$candidate['schedule_id'], $candidate['scheduled_for']]);
            } catch (Throwable $error) {
                $hadFailure = true;
                fwrite(STDERR, 'FitLife reminder for schedule #' . (int) $candidate['schedule_id'] . ': ' . $error->getMessage() . PHP_EOL);
            }
        }
    } finally {
        $release = $db->prepare('SELECT RELEASE_LOCK(?)');
        $release->execute([$lock]);
    }
    exit($hadFailure ? 1 : 0);
} catch (Throwable $error) {
    fwrite(STDERR, 'FitLife reminder worker: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
