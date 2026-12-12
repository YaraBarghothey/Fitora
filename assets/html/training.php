<?php require_once __DIR__ . '/../../includes/auth_check.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script src="../js/fitlife-appearance.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">


    <title>FitLife | Training</title>

    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/training.css">
    <link rel="stylesheet" href="../css/sidebar.css?v=1">

    <script>
        if (localStorage.getItem("fitlifeSetupComplete") !== "true") {
            window.location.replace("welcome.php");
        }
    </script>
    <link rel="stylesheet" href="../css/fitlife-appearance.css">
</head>

<body>

<div class="app training-layout">

    <!-- Sidebar -->
    <aside class="sidebar training-sidebar">

        <a class="logo training-brand" href="index.php">
            ✦ Fit<span>Life</span>
        </a>

        <div class="small-label">MAIN MENU</div>

        <nav>
            <a class="nav-item" href="index.php">
                ◫ &nbsp; Dashboard
            </a>

            <a class="nav-item active" href="workouts.php">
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
            <a class="nav-item" href="profile.php">
                ♙ &nbsp; Profile
            </a>

            <a class="nav-item" href="settings.php">
                ⚙ &nbsp; Settings
            </a>
        </nav>

        <?php require __DIR__ . '/../../includes/sidebar_identity.php'; ?>

        <div class="sidebar-note">
            <span>💜</span>
            <p>Small steps every day lead to big results.</p>
        </div>

    </aside>

    <!-- Main Training Content -->
    <main class="training-main">

        <header class="training-header">

            <div>
                <p class="eyebrow">YOUR TRAINING SESSION</p>
                <h1 id="trainingTitle">Loading workout...</h1>
                <p id="trainingSubtitle">Get ready to move.</p>
            </div>

            <div class="header-actions">
                <button
                        id="beginTrain"
                        class="training-btn begin-btn"
                        type="button">
                    ▶ Begin Train
                </button>

                <button
                        id="completeTrain"
                        class="training-btn complete-btn"
                        type="button"
                        disabled>
                    ✓ Complete Train
                </button>
                <button id="undoCompleteBtn" type="button" style="display: none;">
                    Undo Complete Training
                </button>
            </div>

        </header>

        <!-- Training Video -->
        <section class="training-video-card">

            <div class="section-heading">
                <div>
                    <h2>View Training</h2>
                    <p>Follow the video while you exercise.</p>
                </div>

                <span id="videoBadge" class="video-badge">
                    TRAINING VIDEO
                </span>
            </div>

            <div id="videoArea" class="video-area">
                <p>Loading video...</p>
            </div>

        </section>

        <!-- Timer -->
        <section class="timer-card">
            <div id="timer">00:00</div>
            <div class="timer-top">
                <div>
                    <p class="eyebrow">TIME REMAINING</p>
                    <h2 id="timerDisplay">20:00</h2>
                </div>

                <div class="timer-status" id="timerStatus">
                    Ready when you are
                </div>
            </div>

            <div class="timer-track">
                <div id="timerProgress" class="timer-progress"></div>
            </div>

            <div class="timer-bottom">
                <span>
                    Goal:
                    <strong id="goalDuration">20 minutes</strong>
                </span>

                <span id="elapsedDisplay">Elapsed: 00:00</span>
            </div>

        </section>

        <!-- Workout Information -->
        <section class="training-info">

            <div class="info-card">
                <span class="info-icon">⏱️</span>

                <div>
                    <p>Duration</p>
                    <h3 id="infoDuration">20 min</h3>
                </div>
            </div>

            <div class="info-card">
                <span class="info-icon">⚡</span>

                <div>
                    <p>Difficulty</p>
                    <h3 id="infoLevel">Beginner</h3>
                </div>
            </div>

            <div class="info-card">
                <span class="info-icon">💪</span>

                <div>
                    <p>Category</p>
                    <h3 id="infoType">Cardio</h3>
                </div>
            </div>

        </section>

        <a href="workouts.php" class="back-link">
            ← Back to Workouts
        </a>

        <footer class="training-footer">
            FITLIFE © 2026 · Progress at your own pace.
        </footer>

    </main>

</div>

<!-- Training Notification -->
<div
        id="trainingToast"
        class="training-toast"
        role="status"
        aria-live="polite">
</div>

<!-- Scripts -->
<script src="../js/workouts-data.js"></script>
<script src="../js/training.js"></script>

</body>
</html>
