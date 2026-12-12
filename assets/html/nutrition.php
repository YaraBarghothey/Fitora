<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$nutritionUserId = (int) $_SESSION['user_id'];
$_SESSION['nutrition_csrf'] = $_SESSION['nutrition_csrf'] ?? bin2hex(random_bytes(32));
$nutritionCsrf = $_SESSION['nutrition_csrf'];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method !== 'GET' || ($_GET['nutrition_data'] ?? null) === '1') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');

    $pdo = null;
    try {
        if ($method !== 'GET' && $method !== 'POST') {
            header('Allow: GET, POST');
            throw new DomainException('Method not allowed.', 405);
        }

        if ($method === 'POST') {
            if (!hash_equals($nutritionCsrf, $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
                throw new DomainException('Reload the page and try again.', 403);
            }
            $raw = file_get_contents('php://input', false, null, 0, 4097);
            if ($raw === false || strlen($raw) > 4096) {
                throw new DomainException('Invalid request size.', 413);
            }
            $input = json_decode($raw, true);
            if (!is_array($input)) {
                throw new DomainException('Invalid request.', 400);
            }
        }

        $pdo = require __DIR__ . '/../../includes/db.php';
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        if ($method === 'POST') {
            $pdo->beginTransaction();
            changeNutritionMeal($pdo, $nutritionUserId, $input);
        }

        $response = ['entries' => nutritionEntries($pdo, $nutritionUserId)];
        if ($method === 'GET') {
            $response['foods'] = nutritionFoods($pdo);
        }
        $json = json_encode($response, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
        if ($pdo->inTransaction()) {
            $pdo->commit();
        }
        echo $json;
    } catch (Throwable $error) {
        if ($pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($error instanceof DomainException) {
            http_response_code($error->getCode());
            echo json_encode(['error' => $error->getMessage()]);
        } else {
            error_log($error->getMessage());
            http_response_code(503);
            echo json_encode(['error' => 'Nutrition data is temporarily unavailable. Please try again.']);
        }
    }
    exit;
}

function nutritionEntries(PDO $pdo, int $userId): array
{
    $query = $pdo->prepare(
            'SELECT meal_id AS id, food_id AS foodId, meal_type AS meal, amount, meal_date AS date
         FROM meals WHERE user_id = ? ORDER BY meal_date, meal_id'
    );
    $query->execute([$userId]);
    $entries = $query->fetchAll(PDO::FETCH_ASSOC);
    foreach ($entries as &$entry) {
        $entry['id'] = (int) $entry['id'];
        $entry['amount'] = (float) $entry['amount'];
    }
    unset($entry);
    return $entries;
}

function nutritionFoods(PDO $pdo): array
{
    $sql = 'SELECT food_id AS id, name, name_ar AS ar, aliases, kcal, protein, carbs, fat FROM foods ORDER BY name';
    $foods = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    if ($foods === []) {
        seedNutritionFoods($pdo);
        $foods = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    foreach ($foods as &$food) {
        $aliases = (string) ($food['aliases'] ?? '');
        $decoded = json_decode($aliases, true);
        $food['aliases'] = is_array($decoded)
                ? array_values(array_filter($decoded, 'is_string'))
                : preg_split('/[,،;|\r\n]+/u', $aliases, -1, PREG_SPLIT_NO_EMPTY);
        $food['aliases'] = $food['aliases'] ?: [];
        foreach (['kcal', 'protein', 'carbs', 'fat'] as $field) {
            $food[$field] = (float) $food[$field];
        }
    }
    unset($food);
    return $foods;
}

function seedNutritionFoods(PDO $pdo): void
{
    // Approximate values per 100 g. Preparation is included where it affects the entry.
    $starter = [
            ['fitlife_apple_raw', 'Apple, raw', 'تفاح', 'apple,تفاحة', 52, 0.26, 13.81, 0.17],
            ['fitlife_banana_raw', 'Banana, raw', 'موز', 'banana,موزة', 89, 1.09, 22.84, 0.33],
            ['fitlife_orange_raw', 'Orange, raw', 'برتقال', 'orange,برتقالة', 47, 0.94, 11.75, 0.12],
            ['fitlife_carrot_raw', 'Carrot, raw', 'جزر', 'carrot,جزرة', 41, 0.93, 9.58, 0.24],
            ['fitlife_cucumber_raw', 'Cucumber, raw', 'خيار', 'cucumber', 15, 0.65, 3.63, 0.11],
            ['fitlife_egg_boiled', 'Egg, hard-boiled', 'بيض مسلوق', 'egg,بيضة', 155, 12.58, 1.12, 10.61],
            ['fitlife_rice_cooked', 'White rice, cooked', 'أرز أبيض مطبوخ', 'rice,رز,أرز', 130, 2.69, 28.17, 0.28],
            ['fitlife_chicken_roasted', 'Chicken breast, roasted', 'صدر دجاج مشوي', 'chicken,دجاج', 165, 31.02, 0, 3.57],
            ['fitlife_lentils_boiled', 'Lentils, cooked', 'عدس مطبوخ', 'lentils,عدس', 116, 9.02, 20.13, 0.38],
            ['fitlife_chickpeas_boiled', 'Chickpeas, cooked', 'حمص مسلوق', 'chickpeas,حمص', 164, 8.86, 27.42, 2.59],
            ['fitlife_whole_milk', 'Whole milk', 'حليب كامل الدسم', 'milk,حليب', 61, 3.15, 4.8, 3.25],
            ['fitlife_yogurt_plain', 'Plain whole-milk yogurt', 'لبن زبادي سادة', 'yogurt,لبن,زبادي', 61, 3.47, 4.66, 3.25],
    ];
    $placeholders = implode(', ', array_fill(0, count($starter), '(?, ?, ?, ?, ?, ?, ?, ?)'));
    $insert = $pdo->prepare(
            'INSERT INTO foods (food_id, name, name_ar, aliases, kcal, protein, carbs, fat) VALUES '
            . $placeholders . ' ON DUPLICATE KEY UPDATE food_id = food_id'
    );
    $insert->execute(array_merge(...$starter));
}

function changeNutritionMeal(PDO $pdo, int $userId, array $input): void
{
    $action = $input['action'] ?? null;
    if (!in_array($action, ['add', 'edit', 'delete'], true)) {
        throw new DomainException('Unknown meal action.', 400);
    }

    $id = $input['id'] ?? null;
    if ($action !== 'add') {
        if (!is_int($id) || $id < 1 || $id > 2147483647) {
            throw new DomainException('Invalid meal ID.', 422);
        }
        $owned = $pdo->prepare('SELECT meal_id FROM meals WHERE user_id = ? AND meal_id = ? FOR UPDATE');
        $owned->execute([$userId, $id]);
        if ($owned->fetchColumn() === false) {
            throw new DomainException('Meal not found. Reload the page and try again.', 404);
        }
        $owned->closeCursor();
    }

    if ($action === 'delete') {
        $delete = $pdo->prepare('DELETE FROM meals WHERE user_id = ? AND meal_id = ?');
        $delete->execute([$userId, $id]);
        return;
    }

    $foodId = $input['foodId'] ?? null;
    $meal = $input['meal'] ?? null;
    $amount = $input['amount'] ?? null;
    $date = $input['date'] ?? null;
    if (!is_string($foodId) || !preg_match('/\A.{1,50}\z/us', $foodId)
            || !in_array($meal, ['Breakfast', 'Lunch', 'Dinner', 'Snacks'], true)
            || (!is_int($amount) && !is_float($amount))
            || !is_finite((float) $amount) || $amount < 1 || $amount > 10000 || round($amount, 2) !== (float) $amount
            || !is_string($date) || !preg_match('/\A[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}\z/', $date)
            || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
        throw new DomainException('Choose a food, a valid meal date and a quantity from 1 to 10000 grams.', 422);
    }

    $food = $pdo->prepare('SELECT food_id FROM foods WHERE food_id = ?');
    $food->execute([$foodId]);
    $catalogId = $food->fetchColumn();
    if ($catalogId === false) {
        throw new DomainException('This food is no longer in the catalog.', 422);
    }
    $food->closeCursor();

    if ($action === 'add') {
        $write = $pdo->prepare('INSERT INTO meals (user_id, food_id, meal_type, amount, meal_date) VALUES (?, ?, ?, ?, ?)');
        $write->execute([$userId, $catalogId, $meal, $amount, $date]);
    } else {
        $write = $pdo->prepare(
                'UPDATE meals SET food_id = ?, meal_type = ?, amount = ?, meal_date = ? WHERE user_id = ? AND meal_id = ?'
        );
        $write->execute([$catalogId, $meal, $amount, $date, $userId, $id]);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script src="../js/fitlife-appearance.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="nutrition-csrf" content="<?= htmlspecialchars($nutritionCsrf, ENT_QUOTES, 'UTF-8') ?>">
    <title>FitLife | Nutrition</title>

    <link rel="stylesheet" href="../css/nutrition.css">
    <link rel="stylesheet" href="../css/layout.css">
    <link rel="stylesheet" href="../css/sidebar.css?v=1">

    <script src="../js/nutrition.js?v=database" defer></script>
    <link rel="stylesheet" href="../css/fitlife-appearance.css">
</head>
<body>

<div class="app">

    <aside class="sidebar">
        <a href="index.php" class="logo">✦ Fit<span>Life</span></a>

        <div class="small-label">MAIN MENU</div>

        <nav>
            <a href="index.php" class="nav-item">◫ &nbsp; Dashboard</a>
            <a href="welcome.php" class="nav-item">◈ &nbsp; Workouts</a>
            <a href="schedule.php" class="nav-item">▦ &nbsp; Schedule</a>
            <a href="nutrition.php" class="nav-item active" aria-current="page">♡ &nbsp; Nutrition</a>
            <a href="progress.php" class="nav-item">▥ &nbsp; Progress</a>
            <a class="nav-item" href="community.php">✦ &nbsp; Community</a>
        </nav>

        <div class="small-label second">ACCOUNT</div>

        <nav>
            <a href="profile.php" class="nav-item">♙ &nbsp; Profile</a>
            <a href="settings.php" class="nav-item">⚙ &nbsp; Settings</a>
        </nav>

        <?php require __DIR__ . '/../../includes/sidebar_identity.php'; ?>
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
                                step="0.01"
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
