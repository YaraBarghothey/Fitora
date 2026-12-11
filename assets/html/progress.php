
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitLife | Progress</title>
    <link rel="stylesheet" href="../css/progress.css">
    <link rel="stylesheet" href="../css/layout.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js" defer></script>
    <script src="../js/progress.js" defer></script>
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <a class="logo" href="index.php">✦ Fit<span>Life</span></a>
        <p class="menu-label">MAIN MENU</p>
        <nav>
            <a class="nav-item" href="index.php">◫ &nbsp; Dashboard</a>
            <a class="nav-item" href="workouts.php">◈ &nbsp; Workouts</a>
            <a class="nav-item" href="schedule.php">▦ &nbsp; Schedule</a>
            <a class="nav-item" href="nutrition.php">♡ &nbsp; Nutrition</a>
            <a class="nav-item active" href="progress.php">▥ &nbsp; Progress</a>
        </nav>
        <p class="menu-label account-label">ACCOUNT</p>
        <nav>
            <a class="nav-item" href="profile.php">♙ &nbsp; Profile</a>
            <a class="nav-item" href="settings.php">⚙ &nbsp; Settings</a>
        </nav>
        <div class="sidebar-bottom">
            <div class="avatar">FL</div>
            <div><strong>FitLife Member</strong><small>Your progress matters</small></div>
        </div>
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
            <article class="stat-card"><span>◎</span><p>Completion Rate</p><h2 id="rateStat">0%</h2><small>Completed / scheduled</small></article>
            <article class="stat-card"><span>★</span><p>Longest Streak</p><h2 id="longestStat">0</h2><small>Consecutive active days</small></article>
            <article class="stat-card"><span>♡</span><p>Favorite Workout</p><h2 id="favoriteStat" class="small-stat">—</h2><small>Most completed type</small></article>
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
                <input type="search" id="historySearch" placeholder="Search workout name...">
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
        <div class="toast" id="toast" role="status"></div>
    </main>
</div>
</body>
</html>
