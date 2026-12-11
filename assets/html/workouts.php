
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitLife - Workouts</title>
    <link rel="stylesheet" href="../css/workouts.css">
    <link rel="stylesheet" href="../css/layout.css">

    <script>
        if (localStorage.getItem("fitlifeSetupComplete") !== "true") {
            window.location.replace("welcome.html");
        }
    </script>
</head>

<body>
<header class="page-header">
    <a class="back-link" href="index.php">← Dashboard</a>
    <h1>Choose Your Workout</h1>
    <p>Find a workout that fits your training plan.</p>
</header>

<main class="workouts-container">
    <div class="workout-tools">
        <input
                type="search"
                id="searchInput"
                placeholder="Search workouts..."
                aria-label="Search workouts"
        >

        <div class="filters">
            <button class="filter-btn active" data-filter="All">All</button>
            <button class="filter-btn" data-filter="Strength">Strength</button>
            <button class="filter-btn" data-filter="Cardio">Cardio</button>
            <button class="filter-btn" data-filter="Yoga">Yoga</button>
            <button class="filter-btn" data-filter="Mobility">Mobility</button>
        </div>
    </div>

    <p id="resultCount">0 workouts</p>

    <section id="workoutGrid" class="workout-grid"></section>

    <p id="emptyMessage" class="empty-message" style="display:none;">
        No workouts found.
    </p>
</main>

<script src="../js/workouts-data.js"></script>
<script src="../js/workouts.js"></script>
</body>
</html>
