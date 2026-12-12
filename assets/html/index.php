<?php
$dashboard = [
        'monthWorkouts' => 0,
        'weekMinutes' => 0,
        'weekWorkouts' => 0,
        'weeklyTarget' => 3,
        'dailyMinutes' => array_fill(0, 7, 0),
        'workoutSaved' => false,
];
$upcomingWorkouts = [];
$workoutToken = '';

require_once __DIR__ . '/../../includes/dashboard_data.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <script src="../js/fitlife-appearance.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>FitLife Dashboard</title>

    <!-- CSS -->
    <link rel="stylesheet" href="../css/style.css">

    <!-- JavaScript -->
    <?php if (is_file(__DIR__ . '/../css/layout.css')): ?>
        <link rel="stylesheet" href="../css/layout.css">
    <?php endif; ?>
    <link rel="stylesheet" href="../css/sidebar.css?v=1">

    <script id="dashboardData" type="application/json"><?= json_encode($dashboard) ?></script>
    <script src="../js/script.js" defer></script>
    <script src="../js/dashboard-notifications.js" defer></script>
    <style>
        .dashboard-notification-widget { position: relative; }
        .dashboard-notification-widget [hidden] { display: none; }
        #dashboardNotificationCount {
            margin-inline-start: .3rem;
            padding: .1rem .4rem;
            border-radius: 999px;
            background: var(--fl-primary);
            color: var(--fl-on-primary);
        }
        #dashboardNotifications {
            position: absolute;
            z-index: 5;
            inset-inline-end: 0;
            top: calc(100% + .5rem);
            width: min(18rem, calc(100vw - 2rem));
            max-height: 18rem;
            overflow: auto;
            padding: .85rem;
            border: 1px solid var(--fl-border);
            border-radius: .75rem;
            background: var(--fl-card);
            color: var(--fl-text);
            box-shadow: var(--fl-shadow);
        }
        #dashboardNotifications a { display: block; margin-top: .45rem; color: var(--fl-primary); overflow-wrap: anywhere; }
        #dashboardNotificationEntries { margin: .45rem 0; }
    </style>
    <link rel="stylesheet" href="../css/fitlife-appearance.css">
</head>

<body>

<div class="app">

    <!-- =========================
         SIDEBAR
    ========================= -->

    <aside class="sidebar">

        <a class="logo" href="index.php">
            ✦ Fit<span>Life</span>
        </a>

        <div class="small-label">MAIN MENU</div>

        <nav>

            <a class="nav-item active"
               href="index.php"
               aria-current="page">
                ◫ &nbsp; Dashboard
            </a>

            <a class="nav-item" href="welcome.php">
                ◈ &nbsp; Workouts
            </a>

            <a class="nav-item" href="schedule.php">
                ▦ &nbsp; Schedule
            </a>

            <a class="nav-item" href="nutrition.php">
                ♡ &nbsp; Nutrition
            </a>

            <a class="nav-item" href="progress.php">
                ▥ &nbsp; Progress
            </a>

            <a class="nav-item" href="community.php">✦ &nbsp; Community</a>
        </nav>

        <div class="small-label second">ACCOUNT</div>

        <nav>

            <!-- PROFILE -->
            <a class="nav-item" href="profile.php">
                ♙ &nbsp; Profile
            </a>

            <!-- SETTINGS -->
            <a class="nav-item" href="settings.php">
                ⚙ &nbsp; Settings
            </a>

        </nav>

        <?php require __DIR__ . '/../../includes/sidebar_identity.php'; ?>

    </aside>


    <!-- =========================
         MAIN DASHBOARD
    ========================= -->

    <main>

        <!-- HEADER -->

        <header>

            <div>

                <div class="eyebrow">
                    YOUR FITNESS JOURNEY ✦
                </div>

                <h1 id="pageTitle">
                    Dashboard <span>Overview</span>
                </h1>

                <p>
                    Welcome back! Every little step counts.
                </p>

            </div>

            <div class="header-actions">

                <span id="today"></span>

                <div class="dashboard-notification-widget">
                    <button class="outline" type="button" id="notifyBtn"
                            aria-controls="dashboardNotifications" aria-expanded="false">
                        ♧ Notifications
                        <span id="dashboardNotificationCount" aria-live="polite" hidden></span>
                    </button>
                    <section id="dashboardNotifications" aria-label="Message notifications" hidden>
                        <strong>Messages</strong>
                        <div id="dashboardNotificationEntries">Loading notifications…</div>
                        <a href="community.php?chat=1">Open chats →</a>
                    </section>
                </div>

            </div>

        </header>


        <!-- =========================
             HERO SECTION
        ========================= -->

        <section class="hero">

            <div>

                <div class="pill">
                    ✦ YOUR FITNESS JOURNEY
                </div>

                <h2>
                    Build strength.<br>
                    <em>Feel unstoppable.</em>
                </h2>

                <p>
                    Make every workout count. Keep moving toward
                    your goals, one day at a time.
                </p>

                <button class="primary"
                        type="button"
                        id="startBtn">
                    Start a Workout →
                </button>

            </div>

            <div class="hero-art">

                <div class="orbit o1"></div>

                <div class="orbit o2"></div>

                <div class="hero-symbol">
                    ✦
                </div>

                <div class="floating f1">
                    ⚡ KEEP GOING
                </div>

                <div class="floating f2">
                    ★ YOUR PACE
                </div>

            </div>

        </section>


        <!-- =========================
             STATISTICS CARDS
        ========================= -->

        <section class="stats">

            <!-- WORKOUTS COMPLETED -->

            <div class="stat">

                <div class="stat-head">
                    Workouts completed
                    <span>◈</span>
                </div>

                <div class="value"
                     id="workoutsCount">
                    <?= $dashboard['monthWorkouts'] ?>
                </div>

                <small>This month</small>

            </div>


            <!-- ACTIVE MINUTES -->

            <div class="stat">

                <div class="stat-head">
                    Active minutes
                    <span>◷</span>
                </div>

                <div class="value"
                     id="minutesCount">
                    <?= $dashboard['weekMinutes'] ?> <sup>min</sup>
                </div>

                <small>This week</small>

            </div>


            <!-- WEEKLY GOAL -->

            <div class="stat">

                <div class="stat-head">
                    Weekly goal
                    <span>◎</span>
                </div>

                <div class="value"
                     id="goalCount">
                    <?= $dashboard['weekWorkouts'] ?> <sup>/ <?= $dashboard['weeklyTarget'] ?> workouts</sup>
                </div>

                <small>
                    Keep up your consistency
                </small>

                <div class="progress">
                    <div id="goalBar"></div>
                </div>

            </div>

        </section>


        <!-- =========================
             DASHBOARD CONTENT
        ========================= -->

        <div class="content-grid">


            <!-- ACTIVITY OVERVIEW -->

            <section class="panel activity">

                <div class="section-head">

                    <div>
                        <h3>Activity Overview</h3>
                        <p>Workout minutes this week</p>
                    </div>

                    <span class="tag">
                        This week
                    </span>

                </div>

                <div class="chart"
                     id="activityChart">
                </div>

            </section>


            <!-- WEEKLY GOALS -->

            <section class="panel goals">

                <div class="section-head">

                    <div>
                        <h3>Weekly Goals</h3>
                        <p>Your activity checklist</p>
                    </div>

                    <span class="tag">
                        ● LIVE
                    </span>

                </div>

                <div class="ring"
                     id="goalRing">

                    <div>
                        <strong id="goalPercent">
                            <?= (int) round(100 * $dashboard['weekWorkouts'] / $dashboard['weeklyTarget']) ?>%
                        </strong>

                        <small>Completed</small>
                    </div>

                </div>

                <p class="center">
                    Aim for <?= $dashboard['weeklyTarget'] ?> workouts this week
                </p>

                <button class="secondary"
                        type="button"
                        id="goalBtn">
                    View progress
                </button>

            </section>


            <!-- =========================
                 RECOMMENDED WORKOUTS
            ========================= -->

            <section class="panel workouts">

                <div class="section-head">

                    <div>
                        <h3>Recommended Workouts</h3>
                        <p>Pick something you enjoy</p>
                    </div>

                    <button class="text-button"
                            type="button"
                            id="allBtn">
                        View all →
                    </button>

                </div>


                <div class="workout-list">

                    <!-- STRENGTH TRAINING -->

                    <button class="workout-card"
                            type="button"
                            data-workout="Strength Training">

                        <span class="workout-icon purple">
                            ✦
                        </span>

                        <span>
                            <strong>Strength Training</strong>
                            <small>Full body • 30 min</small>
                        </span>

                        <b>→</b>

                    </button>


                    <!-- CARDIO -->

                    <button class="workout-card"
                            type="button"
                            data-workout="Cardio Session">

                        <span class="workout-icon pink">
                            ♥
                        </span>

                        <span>
                            <strong>Cardio Session</strong>
                            <small>Endurance • 20 min</small>
                        </span>

                        <b>→</b>

                    </button>


                    <!-- YOGA -->

                    <button class="workout-card"
                            type="button"
                            data-workout="Yoga & Mobility">

                        <span class="workout-icon blue">
                            ☼
                        </span>

                        <span>
                            <strong>Yoga & Mobility</strong>
                            <small>Recovery • 25 min</small>
                        </span>

                        <b>→</b>

                    </button>

                </div>

            </section>


            <!-- =========================
                 MY SCHEDULE
            ========================= -->

            <section class="panel schedule">

                <div class="section-head">

                    <div>
                        <h3>My Schedule</h3>
                        <p>Plan your next session</p>
                    </div>

                    <a class="text-button"
                       href="schedule.php">
                        + Add
                    </a>

                </div>


                <div id="scheduleList">
                    <?php if ($upcomingWorkouts === []): ?>
                        <p>No upcoming workouts yet.</p>
                    <?php else: ?>
                        <?php foreach ($upcomingWorkouts as $workout): ?>
                            <?php
                            $scheduledTime = (string) $workout['workout_time'];
                            if (strlen($scheduledTime) === 5) {
                                $scheduledTime .= ':00';
                            }
                            $time = DateTimeImmutable::createFromFormat(
                                    '!Y-m-d H:i:s',
                                    $workout['workout_date'] . ' ' . $scheduledTime
                            );
                            $dateErrors = DateTimeImmutable::getLastErrors();
                            if ($time === false || ($dateErrors && $dateErrors['warning_count'] > 0)) {
                                continue;
                            }
                            ?>
                            <div class="schedule-row">
                                <span><?= e(strtoupper($time->format('D'))) ?></span>
                                <div>
                                    <strong><?= e($workout['workout_type']) ?></strong>
                                    <small>
                                        <?= e($time->format('M j, g:i A')) ?>
                                        · <?= (int) $workout['duration'] ?> minutes
                                    </small>
                                </div>
                                <i>Planned</i>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

            </section>

        </div>





        <!-- FOOTER -->

        <footer>
            Fit<span>Life</span> © 2026 · Progress at your own pace.
        </footer>

    </main>

</div>


<!-- =========================
     NOTIFICATIONS
========================= -->

<div class="toast"
     id="toast"
     role="status"
     aria-live="polite">
</div>


<!-- =========================
     WORKOUT POPUP
========================= -->

<form id="workoutSaveForm" method="post" action="index.php" hidden>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="workout_token" value="<?= e($workoutToken) ?>">
    <input type="hidden" name="workout_name" id="workoutName">
    <input type="hidden" name="duration" id="workoutDuration">
</form>

<dialog id="workoutDialog">

    <form method="dialog">

        <h3 id="dialogTitle">
            Workout
        </h3>

        <p>
            Start the timer before marking the workout complete.
        </p>

        <div class="timer"
             id="timer">
            00:00
        </div>

        <p id="workoutMessage" role="status"></p>

        <div class="dialog-actions">

            <button type="button"
                    class="primary"
                    id="timerBtn">
                Start timer
            </button>

            <button type="button"
                    class="secondary"
                    id="completeBtn">
                Mark complete
            </button>

            <button class="outline"
                    value="cancel">
                Close
            </button>

        </div>

    </form>

</dialog>

</body>
</html>