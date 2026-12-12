<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$_SESSION['favorite_workout_csrf'] ??= bin2hex(random_bytes(32));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script src="../js/fitlife-appearance.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitLife - Workouts</title>

    <link rel="stylesheet" href="../css/layout.css">
    <link rel="stylesheet" href="../css/workouts.css?v=sidebar">
    <link rel="stylesheet" href="../css/sidebar.css?v=1">

    <script>
        // This is for workout setup. PHP handles authentication.
        if (localStorage.getItem("fitlifeSetupComplete") !== "true") {
            window.location.replace("welcome.php");
        }
    </script>
    <link rel="stylesheet" href="../css/fitlife-appearance.css">
    <meta name="favorite-workout-csrf" content="<?= htmlspecialchars($_SESSION['favorite_workout_csrf'], ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="../css/favorite-workout.css">
    <script src="../js/favorite-workout.js" defer></script>
</head>

<body>
<div class="app workouts-app">
    <aside class="sidebar workouts-sidebar">
        <a class="logo" href="index.php">✦ Fit<span>Life</span></a>

        <div class="small-label">MAIN MENU</div>
        <nav aria-label="Main menu">
            <a class="nav-item" href="index.php">◫ &nbsp; Dashboard</a>
            <a class="nav-item active" href="workouts.php" aria-current="page">◈ &nbsp; Workouts</a>
            <a class="nav-item" href="schedule.php">▦ &nbsp; Schedule</a>
            <a class="nav-item" href="nutrition.php">♡ &nbsp; Nutrition</a>
            <a class="nav-item" href="progress.php">▥ &nbsp; Progress</a>
            <a class="nav-item" href="community.php">✦ &nbsp; Community</a>
        </nav>

        <div class="small-label second">ACCOUNT</div>
        <nav aria-label="Account">
            <a class="nav-item" href="profile.php">♙ &nbsp; Profile</a>
            <a class="nav-item" href="settings.php">⚙ &nbsp; Settings</a>
        </nav>

        <?php require __DIR__ . '/../../includes/sidebar_identity.php'; ?>
    </aside>

    <div class="workouts-content">
        <header class="page-header">
            <a class="back-link" href="index.php">← Dashboard</a>
            <h1>Choose Your Workout</h1>
            <p>Find a workout that fits your training plan.</p>
        </header>

        <main class="workouts-container">
            <div class="workout-tools">
                <input type="search" id="searchInput" placeholder="Search workouts..." aria-label="Search workouts">

                <div class="filters">
                    <button type="button" class="filter-btn active" data-filter="All">All</button>
                    <button type="button" class="filter-btn" data-filter="Strength">Strength</button>
                    <button type="button" class="filter-btn" data-filter="Cardio">Cardio</button>
                    <button type="button" class="filter-btn" data-filter="Yoga">Yoga</button>
                    <button type="button" class="filter-btn" data-filter="Mobility">Mobility</button>
                </div>
            </div>

            <p id="resultCount">0 workouts</p>
            <p id="favoriteWorkoutStatus" class="favorite-workout-status" role="status"></p>
            <section id="workoutGrid" class="workout-grid"></section>
            <p id="emptyMessage" class="empty-message" style="display:none;">No workouts found.</p>
        </main>
    </div>
</div>

<script src="../js/workouts-data.js"></script>
<script src="../js/workouts.js"></script>
</body>
</html>
