<?php require_once __DIR__ . '/../../includes/dashboard_data.php'; ?>

<!DOCTYPE html>
<html lang="en">

<head>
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

    <script id="dashboardData" type="application/json"><?= json_encode($dashboard) ?></script>
    <script src="../js/script.js" defer></script>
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

        </nav>

        <div class="small-label second">ACCOUNT</div>

        <nav>

            <!-- PROFILE -->
            <a class="nav-item" href="profile.php">
                ♙ &nbsp; Profile
            </a>

            <!-- SETTINGS -->
            <button class="nav-item"
                    type="button"
                    data-page="Settings">
                ⚙ &nbsp; Settings
            </button>

        </nav>

        <div class="sidebar-bottom">

            <div class="avatar">FL</div>

            <div>
                <strong><?= e($_SESSION['full_name'] ?? 'FitLife Member') ?></strong>
                <small>Personal account</small>
            </div>

        </div>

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

                <button class="outline"
                        type="button"
                        id="notifyBtn">
                    ♧ Notifications
                </button>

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
                            $time = new DateTimeImmutable(
                                    $workout['workout_date'] . ' ' . $workout['workout_time']
                            );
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
            FITLIFE © 2026 · Progress at your own pace.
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