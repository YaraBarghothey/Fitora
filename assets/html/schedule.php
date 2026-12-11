
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitLife | Schedule</title>
    <link rel="stylesheet" href="../css/schedule.css">
    <link rel="stylesheet" href="../css/layout.css">
    <script src="../js/schedule.js" defer></script>
</head>
<body>

<div class="app">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <a href="index.php" class="logo">✦ Fit<span>Life</span></a>

        <p class="menu-label">MAIN MENU</p>


        <nav>
            <a class="nav-item" href="index.php">◫ &nbsp; Dashboard</a>
            <a class="nav-item" href="welcome.php">◈ &nbsp; Workouts</a>
            <a class="nav-item active" href="schedule.html">▦ &nbsp; Schedule</a>
            <a class="nav-item" href="nutrition.php">♡ &nbsp; Nutrition</a>
            <a class="nav-item" href="progress.php">▥ &nbsp; Progress</a>
        </nav>


        <p class="menu-label account-label">ACCOUNT</p>

        <nav>
            <a href="profile.php" class="nav-item">♙ &nbsp; Profile</a>
            <a href="settings.php" class="nav-item">⚙ &nbsp; Settings</a>
        </nav>

        <div class="sidebar-bottom">
            <div class="avatar">FL</div>
            <div>
                <strong>FitLife Member</strong>
                <small>Personal account</small>
            </div>
        </div>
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
