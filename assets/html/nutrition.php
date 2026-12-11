
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitLife | Nutrition</title>

    <link rel="stylesheet" href="../css/nutrition.css">
    <link rel="stylesheet" href="../css/layout.css">

    <script src="../js/food-data.js" defer></script>
    <script src="../js/nutrition.js" defer></script>
</head>
<body>

<div class="app">

    <aside class="sidebar">
        <a href="index.php" class="logo">✦ Fit<span>Life</span></a>

        <p class="menu-label">MAIN MENU</p>

        <nav>
            <a href="index.php" class="nav-item">◫ &nbsp; Dashboard</a>
            <a href="workouts.php" class="nav-item">◈ &nbsp; Workouts</a>
            <a href="schedule.php" class="nav-item">▦ &nbsp; Schedule</a>
            <a href="nutrition.html" class="nav-item active">♡ &nbsp; Nutrition</a>
            <a href="progress.php" class="nav-item">▥ &nbsp; Progress</a>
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

    <main class="main-content">

        <header class="page-header">
            <div>
                <p class="eyebrow">YOUR FITNESS JOURNEY ✦</p>
                <h1>My <span>Nutrition</span></h1>
                <p class="subtitle">
                    Explore food, log meals, and build balanced habits.
                </p>
            </div>
            <div class="header-date" id="todayDate"></div>
        </header>

        <section class="hero">
            <div>
                <div class="pill">✦ FOOD & WELLNESS</div>
                <h2>Eat Well.<br><span>Feel Good.</span></h2>
                <p>
                    Find foods by name, choose a portion,
                    and keep your meals organized.
                </p>
            </div>
            <div class="hero-decoration">♡</div>
        </section>

        <section class="stats-grid">
            <div class="stat-card">
                <p>Energy</p>
                <h2 id="totalCalories">0</h2>
                <small>kcal logged for selected date</small>
            </div>

            <div class="stat-card">
                <p>Protein</p>
                <h2 id="totalProtein">0</h2>
                <small>grams logged</small>
            </div>

            <div class="stat-card">
                <p>Carbohydrates</p>
                <h2 id="totalCarbs">0</h2>
                <small>grams logged</small>
            </div>

            <div class="stat-card">
                <p>Fats</p>
                <h2 id="totalFat">0</h2>
                <small>grams logged</small>
            </div>
        </section>

        <section class="panel">
            <div class="panel-heading">
                <div>
                    <h2>✦ Add Food to a Meal</h2>
                    <p>
                        Search in English or Arabic.
                        Suggestions appear as you type.
                    </p>
                </div>
            </div>

            <form id="foodForm" autocomplete="off">
                <div class="form-grid">

                    <div class="field search-field">
                        <label for="foodSearch">Food name *</label>

                        <input
                                id="foodSearch"
                                type="text"
                                placeholder="Try ch, rice, حمص, رز..."
                                aria-autocomplete="list"
                                aria-controls="suggestions"
                                aria-expanded="false"
                                required
                        >

                        <div
                                class="suggestions hidden"
                                id="suggestions"
                                role="listbox">
                        </div>

                        <small>Choose a suggestion to calculate nutrition.</small>
                    </div>

                    <div class="field">
                        <label for="mealType">Meal *</label>
                        <select id="mealType">
                            <option>Breakfast</option>
                            <option>Lunch</option>
                            <option>Dinner</option>
                            <option>Snacks</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="foodAmount">Quantity in grams *</label>
                        <input
                                id="foodAmount"
                                type="number"
                                min="1"
                                max="10000"
                                step="1"
                                value="100"
                                required
                        >
                    </div>

                    <div class="field">
                        <label for="mealDate">Meal date *</label>
                        <input id="mealDate" type="date" required>
                    </div>

                </div>

                <div class="food-preview" id="foodPreview">
                    Select a food to see its estimated nutrition per portion.
                </div>

                <div class="form-actions">
                    <button type="button" class="secondary-btn" id="clearForm">
                        Clear
                    </button>

                    <button type="submit" class="primary-btn" id="addFoodBtn">
                        Add Food
                    </button>
                </div>
            </form>
        </section>

        <section class="panel">
            <div class="panel-heading">
                <div>
                    <h2>My Meals</h2>
                    <p>Review your foods. Edit or delete any entry.</p>
                </div>

                <div class="date-filter">
                    <label for="viewDate">View date</label>
                    <input type="date" id="viewDate">
                </div>
            </div>

            <div class="meal-grid" id="mealGrid"></div>
        </section>

        <section class="panel">
            <h2>How the calculation works</h2>
            <p class="explain">
                Food values are approximate and based on 100 grams.
                Prepared dishes and brands can vary.
                Unknown foods are not guessed.
                Your entries are saved in this browser.
            </p>
        </section>

        <div class="toast" id="toast" role="status"></div>

    </main>
</div>

</body>
</html>
