
"use strict";

const $ = id => document.getElementById(id);

const MEAL_TYPES = [
    "Breakfast",
    "Lunch",
    "Dinner",
    "Snacks"
];

function todayKey() {
    const d = new Date();

    return (
        d.getFullYear() + "-" +
        String(d.getMonth() + 1).padStart(2, "0") + "-" +
        String(d.getDate()).padStart(2, "0")
    );
}

function round(value) {
    return Math.round(value * 10) / 10;
}

let entries = [];
let foods = [];
let nutritionReady = false;
let saving = false;
let selectedFood = null;
let editingId = null;
let toastTimer;

async function nutritionRequest(change) {
    const options = { cache: "no-store", headers: { Accept: "application/json" } };
    let url = "nutrition.php?nutrition_data=1";
    if (change) {
        url = "nutrition.php";
        options.method = "POST";
        options.headers["Content-Type"] = "application/json";
        options.headers["X-CSRF-Token"] = document.querySelector('meta[name="nutrition-csrf"]').content;
        options.body = JSON.stringify(change);
    }

    const response = await fetch(url, options);
    if (response.redirected) {
        window.location.assign(response.url);
        throw new Error("Sign in again to continue.");
    }
    const data = await response.json();
    if (!response.ok) {
        throw new Error(data.error || "The meal could not be saved.");
    }
    return data;
}

async function loadNutrition() {
    try {
        const data = await nutritionRequest();
        entries = data.entries;
        foods = data.foods;
        nutritionReady = true;
        render();
        showSuggestions();
    } catch {
        showToast("Could not load nutrition data. Reload the page to try again.");
    }
}

async function saveNutrition(change, button) {
    if (saving) return false;
    if (!nutritionReady) {
        showToast("Wait for nutrition data to load, or reload the page.");
        return false;
    }

    saving = true;
    button.disabled = true;
    try {
        const data = await nutritionRequest(change);
        entries = data.entries;
        return true;
    } catch (error) {
        showToast(error instanceof SyntaxError ? "Nutrition data is temporarily unavailable." : error.message);
        return false;
    } finally {
        saving = false;
        button.disabled = false;
    }
}

function showToast(message) {
    const toast = $("toast");

    toast.textContent = message;
    toast.classList.add("show");

    clearTimeout(toastTimer);

    toastTimer = setTimeout(() => {
        toast.classList.remove("show");
    }, 3000);
}

// SEARCH HELPERS

function normalized(value) {
    return String(value || "")
        .toLocaleLowerCase()
        .normalize("NFKC")
        .trim();
}

function matches(food, query) {
    const q = normalized(query);

    return [
        food.name,
        food.ar,
        ...food.aliases
    ].some(word => normalized(word).includes(q));
}

function findExact(query) {
    return foods.find(food =>
        [
            food.name,
            food.ar,
            ...food.aliases
        ].some(word =>
            normalized(word) === normalized(query)
        )
    );
}

// HIDE SUGGESTIONS

function clearSuggestions() {
    const box = $("suggestions");

    box.innerHTML = "";
    box.classList.add("hidden");

    $("foodSearch").setAttribute(
        "aria-expanded",
        "false"
    );
}

// SELECT FOOD

function selectFood(food) {
    selectedFood = food;

    $("foodSearch").value = food.name;

    clearSuggestions();
    updatePreview();
}

// SHOW AUTOCOMPLETE SUGGESTIONS

function showSuggestions() {
    const query = $("foodSearch").value.trim();

    selectedFood = null;

    updatePreview();
    clearSuggestions();

    if (!query) return;

    const results = foods
        .filter(food => matches(food, query))
        .slice(0, 8);

    const box = $("suggestions");

    if (results.length === 0) {
        const message = document.createElement("div");

        message.className = "empty-message";
        message.textContent =
            "No match found. Try another name.";

        box.append(message);
    }

    results.forEach(food => {
        const button = document.createElement("button");

        button.type = "button";
        button.className = "suggestion";
        button.setAttribute("role", "option");

        button.textContent = food.name;

        const details = document.createElement("small");

        details.textContent =
            `${food.ar} · ${food.kcal} kcal / 100 g`;

        button.append(details);

        button.addEventListener("click", () => {
            selectFood(food);
        });

        box.append(button);
    });

    box.classList.remove("hidden");

    $("foodSearch").setAttribute(
        "aria-expanded",
        "true"
    );
}

// CALCULATE NUTRITION

function calculate(food, amount) {
    const factor = amount / 100;

    return {
        kcal: round(food.kcal * factor),
        protein: round(food.protein * factor),
        carbs: round(food.carbs * factor),
        fat: round(food.fat * factor)
    };
}

// UPDATE PREVIEW

function updatePreview() {
    const box = $("foodPreview");
    const amount = Number($("foodAmount").value);

    if (
        !selectedFood ||
        !Number.isFinite(amount) ||
        amount <= 0 ||
        amount > 10000
    ) {
        box.textContent =
            "Select a food and enter a valid quantity to see estimated nutrition.";
        return;
    }

    const data = calculate(selectedFood, amount);

    box.innerHTML = "";

    const title = document.createElement("div");

    title.className = "preview-title";
    title.textContent =
        `${selectedFood.name} · ${amount} g`;

    const values = document.createElement("div");
    values.className = "nutrition-values";

    const nutrients = [
        ["Energy", `${data.kcal} kcal`],
        ["Protein", `${data.protein} g`],
        ["Carbs", `${data.carbs} g`],
        ["Fat", `${data.fat} g`]
    ];

    nutrients.forEach(([name, value]) => {
        const span = document.createElement("span");

        span.textContent = `${name}: ${value}`;

        values.append(span);
    });

    box.append(title, values);
}

// RESET FORM

function resetForm() {
    editingId = null;
    selectedFood = null;

    $("foodForm").reset();

    $("foodAmount").value = "100";

    $("mealDate").value =
        $("viewDate").value || todayKey();

    $("addFoodBtn").textContent = "Add Food";

    clearSuggestions();
    updatePreview();
}

// RENDER STATISTICS AND MEALS

function render() {
    const date = $("viewDate").value;

    const dayEntries = entries.filter(
        item => item.date === date
    );

    const totals = {
        kcal: 0,
        protein: 0,
        carbs: 0,
        fat: 0
    };

    dayEntries.forEach(item => {
        const food = foods.find(
            f => f.id === item.foodId
        );

        if (!food) return;

        const values = calculate(food, item.amount);

        totals.kcal += values.kcal;
        totals.protein += values.protein;
        totals.carbs += values.carbs;
        totals.fat += values.fat;
    });

    $("totalCalories").textContent = round(totals.kcal);
    $("totalProtein").textContent = round(totals.protein);
    $("totalCarbs").textContent = round(totals.carbs);
    $("totalFat").textContent = round(totals.fat);

    const grid = $("mealGrid");

    grid.innerHTML = "";

    MEAL_TYPES.forEach(meal => {
        const card = document.createElement("section");
        card.className = "meal-card";

        const heading = document.createElement("div");
        heading.className = "meal-heading";

        const title = document.createElement("h3");
        title.textContent = meal;

        const mealItems = dayEntries.filter(
            item => item.meal === meal
        );

        const totalCalories = mealItems.reduce(
            (sum, item) => {
                const food = foods.find(
                    f => f.id === item.foodId
                );

                return sum + (
                    food ? calculate(food, item.amount).kcal : 0
                );
            },
            0
        );

        const totalLabel = document.createElement("span");

        totalLabel.textContent =
            `${round(totalCalories)} kcal`;

        heading.append(title, totalLabel);
        card.append(heading);

        if (mealItems.length === 0) {
            const empty = document.createElement("div");

            empty.className = "empty-message";
            empty.textContent = "No foods added yet.";

            card.append(empty);
        }

        mealItems.forEach(item => {
            const food = foods.find(
                f => f.id === item.foodId
            );

            if (!food) return;

            const values = calculate(food, item.amount);

            const row = document.createElement("div");
            row.className = "meal-entry";

            const info = document.createElement("div");

            const name = document.createElement("strong");
            name.textContent = food.name;

            const details = document.createElement("small");

            details.textContent =
                `${item.amount} g · ${values.kcal} kcal`;

            info.append(name, details);

            const actions = document.createElement("div");
            actions.className = "entry-actions";

            // EDIT BUTTON

            const editButton = document.createElement("button");

            editButton.type = "button";
            editButton.textContent = "Edit";

            editButton.addEventListener("click", () => {
                if (saving) return;
                editingId = item.id;
                selectedFood = food;

                $("foodSearch").value = food.name;
                $("foodAmount").value = item.amount;
                $("mealType").value = item.meal;
                $("mealDate").value = item.date;

                $("addFoodBtn").textContent = "Save Changes";

                clearSuggestions();
                updatePreview();

                $("foodForm").scrollIntoView({
                    behavior: "smooth",
                    block: "center"
                });
            });

            // DELETE BUTTON

            const deleteButton = document.createElement("button");

            deleteButton.type = "button";
            deleteButton.textContent = "Delete";

            deleteButton.addEventListener("click", async () => {
                if (!await saveNutrition({ action: "delete", id: item.id }, deleteButton)) return;

                if (editingId === item.id) {
                    resetForm();
                }
                render();
                showToast("Food removed.");
            });

            actions.append(editButton, deleteButton);
            row.append(info, actions);
            card.append(row);
        });

        grid.append(card);
    });
}

// SEARCH EVENTS

$("foodSearch").addEventListener(
    "input",
    showSuggestions
);

$("foodSearch").addEventListener(
    "keydown",
    event => {
        if (event.key === "Escape") {
            clearSuggestions();
        }

        if (
            event.key === "Enter" &&
            !selectedFood &&
            $("foodSearch").value.trim()
        ) {
            const firstMatch = foods.find(
                food => matches(
                    food,
                    $("foodSearch").value
                )
            );

            if (firstMatch) {
                event.preventDefault();
                selectFood(firstMatch);
            }
        }
    }
);

// UPDATE CALCULATIONS WHEN QUANTITY CHANGES

$("foodAmount").addEventListener(
    "input",
    updatePreview
);

// CLOSE SUGGESTIONS ON OUTSIDE CLICK

document.addEventListener("click", event => {
    if (!event.target.closest(".search-field")) {
        clearSuggestions();
    }
});

// CLEAR BUTTON

$("clearForm").addEventListener(
    "click",
    () => {
        if (!saving) resetForm();
    }
);

// CHANGE VIEW DATE

$("viewDate").addEventListener("change", () => {
    render();

    if (!editingId) {
        $("mealDate").value = $("viewDate").value;
    }
});

// ADD OR UPDATE FOOD

$("foodForm").addEventListener(
    "submit",
    async event => {
        event.preventDefault();

        const food =
            selectedFood || findExact($("foodSearch").value);

        const amount = Number($("foodAmount").value);
        const date = $("mealDate").value;
        const meal = $("mealType").value;

        if (!food) {
            showToast("Choose a food from the suggestions.");
            return;
        }

        if (
            !Number.isFinite(amount) ||
            amount < 1 ||
            amount > 10000
        ) {
            showToast("Enter a valid quantity.");
            return;
        }

        if (!date || !MEAL_TYPES.includes(meal)) {
            showToast("Choose a date and meal.");
            return;
        }

        const wasEditing = editingId !== null;
        const change = {
            action: wasEditing ? "edit" : "add",
            id: editingId,
            foodId: food.id,
            amount,
            date,
            meal
        };

        if (!await saveNutrition(change, $("addFoodBtn"))) return;

        $("viewDate").value = date;

        resetForm();
        render();

        showToast(
            wasEditing
                ? "Food updated successfully!"
                : "Food added successfully!"
        );
    }
);

// INITIALIZE PAGE

$("todayDate").textContent =
    new Date().toLocaleDateString("en-US", {
        month: "short",
        day: "numeric",
        year: "numeric"
    });

$("viewDate").value = todayKey();

resetForm();
render();
loadNutrition();
