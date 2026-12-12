<?php require_once __DIR__ . '/../../includes/auth_check.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script src="../js/fitlife-appearance.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>FitLife | Let's Get Started</title>

    <link rel="stylesheet" href="../css/welcome.css">
    <link rel="stylesheet" href="../css/layout.css">
    <link rel="stylesheet" href="../css/sidebar.css?v=1">
    <script src="../js/welcome.js" defer></script>
    <link rel="stylesheet" href="../css/fitlife-appearance.css">
</head>

<body>

<div class="app">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <a class="logo" href="index.php">
            ✦ Fit<span>Life</span>
        </a>

        <div class="small-label">MAIN MENU</div>

        <nav>
            <a class="nav-item" href="index.php">
                ◫ &nbsp; Dashboard
            </a>

            <a class="nav-item active"
               href="welcome.php"
               aria-current="page">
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

        <div class="small-label second">
            ACCOUNT
        </div>

        <nav>
            <a class="nav-item" href="profile.php">
                ♙ &nbsp; Profile
            </a>

            <a class="nav-item" href="settings.php">
                ⚙ &nbsp; Settings
            </a>
        </nav>

        <?php require __DIR__ . '/../../includes/sidebar_identity.php'; ?>

    </aside>

    <!-- WELCOME CONTENT -->
    <main class="welcome-main">

        <div class="welcome-page">

            <a class="brand" href="welcome.html">
                Fit<span>Life</span>
            </a>

            <div class="progress">
                <span id="stepOne"
                      class="progress-step active"></span>
                <span id="stepTwo"
                      class="progress-step"></span>
            </div>

            <!-- STEP 1 -->
            <section id="locationStep"
                     class="welcome-card">

                <div class="welcome-icon">📍</div>

                <p class="eyebrow">
                    LET'S PERSONALIZE YOUR FITNESS
                </p>

                <h1>Where do you want to train?</h1>

                <p class="subtitle">
                    Choose your preferred workout location.
                </p>

                <div class="choice-grid">

                    <button class="choice-card"
                            data-location="Gym"
                            type="button">
                        <span class="choice-icon">🏋️</span>
                        <strong>Gym</strong>
                        <small>Train with gym equipment</small>
                    </button>

                    <button class="choice-card"
                            data-location="In Home"
                            type="button">
                        <span class="choice-icon">🏠</span>
                        <strong>In Home</strong>
                        <small>Work out from home</small>
                    </button>

                </div>

                <button id="locationNext"
                        class="continue-btn"
                        type="button"
                        disabled>
                    Continue →
                </button>

            </section>

            <!-- STEP 2 -->
            <section id="genderStep"
                     class="welcome-card"
                     hidden>

                <div class="welcome-icon">💜</div>

                <p class="eyebrow">STEP 2 OF 2</p>

                <h1>Choose your gender</h1>

                <p class="subtitle">
                    This helps us personalize your
                    FitLife experience.
                </p>

                <div class="choice-grid">

                    <button class="choice-card"
                            data-gender="Female"
                            type="button">
                        <span class="choice-icon">♀️</span>
                        <strong>Female</strong>
                        <small>Personalize my experience</small>
                    </button>

                    <button class="choice-card"
                            data-gender="Male"
                            type="button">
                        <span class="choice-icon">♂️</span>
                        <strong>Male</strong>
                        <small>Personalize my experience</small>
                    </button>

                </div>

                <div class="bottom-actions">

                    <button id="backButton"
                            class="back-btn"
                            type="button">
                        ← Back
                    </button>

                    <button id="finishButton"
                            class="continue-btn"
                            type="button"
                            disabled>
                        View Workouts →
                    </button>

                </div>

            </section>

            <p class="footer-text">
                YOUR FITNESS JOURNEY STARTS HERE ✨
            </p>

        </div>

    </main>

</div>

</body>
</html>
