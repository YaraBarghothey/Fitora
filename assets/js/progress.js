
"use strict";

const $ = id => document.getElementById(id);

const SCHEDULE_KEY = "fitlife_schedule_v1";
const NUTRITION_KEY = "fitlife_nutrition_v1";
const GOAL_KEY = "fitlife_progress_goal_v1";

const TYPES = [
    "Strength Training",
    "Cardio",
    "Yoga Flow",
    "Indoor Cycling"
];

const COLORS = [
    "#c18aff",
    "#8d6be8",
    "#e3a0e8",
    "#6e92df",
    "#c9a76c",
    "#81c9b3"
];

let workouts = [];
let meals = [];
let weeklyGoal = 3;
let calendarDate = new Date();
let selectedDay = null;
let charts = {};
let toastTimer;

function pad(n) {
    return String(n).padStart(2, "0");
}

function dateKey(d) {
    return (
        d.getFullYear() + "-" +
        pad(d.getMonth() + 1) + "-" +
        pad(d.getDate())
    );
}

function parseDate(value) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value || "")) {
        return null;
    }

    const [y, m, d] = value.split("-").map(Number);
    const result = new Date(y, m - 1, d);

    return dateKey(result) === value ? result : null;
}

function addDays(date, count) {
    const d = new Date(date);
    d.setDate(d.getDate() + count);
    return d;
}

function mondayOf(date) {
    const d = new Date(date);
    d.setHours(0, 0, 0, 0);
    d.setDate(d.getDate() - ((d.getDay() + 6) % 7));
    return d;
}

function readArray(key) {
    try {
        const data = JSON.parse(localStorage.getItem(key) || "[]");
        return Array.isArray(data) ? data : [];
    } catch {
        return [];
    }
}

function loadData() {
    workouts = readArray(SCHEDULE_KEY)
        .filter(w => w && parseDate(w.date))
        .map(w => ({
            id: String(w.id ?? ""),
            type: String(w.type || "Workout"),
            date: w.date,
            time: String(w.time || ""),
            duration: Number(w.duration) || 0,
            completed: w.completed === true
        }));

    meals = readArray(NUTRITION_KEY)
        .filter(m => m && parseDate(m.date))
        .map(m => ({
            date: m.date,
            meal: String(m.meal || ""),
            foodId: String(m.foodId || "")
        }));

    const saved = Number(localStorage.getItem(GOAL_KEY));
    weeklyGoal = Number.isInteger(saved) && saved >= 1 && saved <= 14
        ? saved
        : 3;

    $("weeklyGoal").value = weeklyGoal;
}

function completedWorkouts() {
    return workouts.filter(w => w.completed);
}

function showToast(message) {
    const toast = $("toast");
    toast.textContent = message;
    toast.classList.add("show");

    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toast.classList.remove("show");
    }, 2600);
}

function countBy(items, keyFn) {
    const result = {};

    items.forEach(item => {
        const key = keyFn(item);
        result[key] = (result[key] || 0) + 1;
    });

    return result;
}

function favoriteType(items) {
    const counts = countBy(items, w => w.type);
    const sorted = Object.entries(counts)
        .sort((a, b) => b[1] - a[1]);

    return sorted.length ? sorted[0][0] : "—";
}

function getActiveDates() {
    return [...new Set(completedWorkouts().map(w => w.date))]
        .sort();
}

function streakStats() {
    const dates = getActiveDates();
    const set = new Set(dates);

    let longest = 0;
    let running = 0;
    let previous = null;

    dates.forEach(key => {
        const current = parseDate(key);

        if (
            previous &&
            dateKey(addDays(previous, 1)) === key
        ) {
            running++;
        } else {
            running = 1;
        }

        longest = Math.max(longest, running);
        previous = current;
    });

    let current = 0;
    let cursor = new Date();

    // A streak remains current if the last activity
    // was today or yesterday.
    if (!set.has(dateKey(cursor))) {
        cursor = addDays(cursor, -1);
    }

    while (set.has(dateKey(cursor))) {
        current++;
        cursor = addDays(cursor, -1);
    }

    return { current, longest };
}

function renderStats() {
    const done = completedWorkouts();
    const streak = streakStats();

    const minutes = done.reduce(
        (sum, w) => sum + Math.max(0, w.duration),
        0
    );

    $("completedStat").textContent = done.length;
    $("minutesStat").textContent = Math.round(minutes);
    $("activeStat").textContent = getActiveDates().length;
    $("streakStat").textContent = streak.current;
    $("scheduledStat").textContent = workouts.length;
    $("rateStat").textContent = workouts.length
        ? Math.round(done.length / workouts.length * 100) + "%"
        : "0%";
    $("longestStat").textContent = streak.longest;
    $("favoriteStat").textContent = favoriteType(done);
}

// CHART HELPERS

function chartOptions(maxTicks) {
    return {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                labels: {
                    color: "#e8daf5"
                }
            }
        },
        scales: {
            x: {
                ticks: { color: "#b9a8cf" },
                grid: { color: "#342746" }
            },
            y: {
                beginAtZero: true,
                ticks: {
                    color: "#b9a8cf",
                    precision: 0,
                    maxTicksLimit: maxTicks || 6
                },
                grid: { color: "#342746" }
            }
        }
    };
}

function drawChart(id, config) {
    if (charts[id]) {
        charts[id].destroy();
        delete charts[id];
    }

    const canvas = $(id);
    if (!canvas) return;

    if (typeof Chart === "undefined") {
        canvas.style.display = "none";

        if (!canvas.parentElement.querySelector(".chart-error")) {
            const note = document.createElement("p");
            note.className = "chart-error muted-note";
            note.textContent =
                "Charts need an internet connection to load Chart.js.";
            canvas.parentElement.append(note);
        }
        return;
    }

    charts[id] = new Chart(canvas, config);
}

function periodBuckets() {
    const period = $("periodSelect").value;
    const today = new Date();

    if (period === "week") {
        const start = mondayOf(today);

        return Array.from({ length: 7 }, (_, i) => {
            const day = addDays(start, i);

            return {
                label: day.toLocaleDateString("en-US", {
                    weekday: "short"
                }),
                start: dateKey(day),
                end: dateKey(day)
            };
        });
    }

    if (period === "month") {
        const year = today.getFullYear();
        const month = today.getMonth();

        return Array.from({ length: 5 }, (_, i) => {
            const start = new Date(year, month, 1 + i * 7);
            const end = new Date(year, month, Math.min(
                7 + i * 7,
                new Date(year, month + 1, 0).getDate()
            ));

            return {
                label: "Week " + (i + 1),
                start: dateKey(start),
                end: dateKey(end)
            };
        }).filter(bucket => parseDate(bucket.start).getMonth() === month);
    }

    const year = today.getFullYear();

    return Array.from({ length: 12 }, (_, i) => ({
        label: new Date(year, i, 1)
            .toLocaleDateString("en-US", { month: "short" }),
        start: dateKey(new Date(year, i, 1)),
        end: dateKey(new Date(year, i + 1, 0))
    }));
}

function itemsInBucket(items, bucket) {
    return items.filter(
        item => item.date >= bucket.start &&
            item.date <= bucket.end
    );
}

function renderCharts() {
    const buckets = periodBuckets();
    const done = completedWorkouts();

    const periodText = {
        week: "Weekly",
        month: "Monthly",
        year: "Yearly"
    };

    $("activityPeriod").textContent =
        periodText[$("periodSelect").value];

    drawChart("activityChart", {
        type: "bar",
        data: {
            labels: buckets.map(b => b.label),
            datasets: [{
                label: "Completed Workouts",
                data: buckets.map(b => itemsInBucket(done, b).length),
                backgroundColor: "#a875f2",
                borderRadius: 9,
                maxBarThickness: 58
            }]
        },
        options: chartOptions()
    });

    const types = [...new Set([
        ...TYPES,
        ...done.map(w => w.type)
    ])];

    const counts = types.map(
        type => done.filter(w => w.type === type).length
    );

    const hasData = counts.some(n => n > 0);

    drawChart("distributionChart", {
        type: "doughnut",
        data: {
            labels: hasData ? types : ["No completed workouts"],
            datasets: [{
                data: hasData ? counts : [1],
                backgroundColor: hasData
                    ? types.map((_, i) => COLORS[i % COLORS.length])
                    : ["#49345f"],
                borderColor: "#1e172d",
                borderWidth: 3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: "66%",
            plugins: {
                legend: {
                    position: "bottom",
                    labels: { color: "#e8daf5" }
                },
                tooltip: { enabled: hasData }
            }
        }
    });

    drawChart("durationChart", {
        type: "line",
        data: {
            labels: buckets.map(b => b.label),
            datasets: [{
                label: "Workout Minutes",
                data: buckets.map(b =>
                    itemsInBucket(done, b).reduce(
                        (sum, w) => sum + Math.max(0, w.duration),
                        0
                    )
                ),
                borderColor: "#c18aff",
                backgroundColor: "rgba(193,138,255,.15)",
                fill: true,
                tension: 0.35,
                pointRadius: 5,
                pointBackgroundColor: "#c18aff"
            }]
        },
        options: chartOptions()
    });
}

// ACTIVITY CALENDAR

function renderCalendar() {
    const year = calendarDate.getFullYear();
    const month = calendarDate.getMonth();

    $("calendarMonth").textContent =
        calendarDate.toLocaleDateString("en-US", {
            month: "long",
            year: "numeric"
        });

    const grid = $("activityCalendar");
    grid.innerHTML = "";

    ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"]
        .forEach(day => {
            const label = document.createElement("div");
            label.className = "calendar-label";
            label.textContent = day;
            grid.append(label);
        });

    const firstDay = new Date(year, month, 1);
    const offset = (firstDay.getDay() + 6) % 7;

    for (let i = 0; i < offset; i++) {
        const empty = document.createElement("div");
        empty.className = "calendar-cell empty";
        grid.append(empty);
    }

    const totalDays = new Date(year, month + 1, 0).getDate();
    const done = completedWorkouts();

    for (let day = 1; day <= totalDays; day++) {
        const key = dateKey(new Date(year, month, day));
        const count = done.filter(w => w.date === key).length;

        const button = document.createElement("button");
        button.type = "button";
        button.className = "calendar-cell";

        if (count) button.classList.add("active-day");
        if (selectedDay === key) button.classList.add("selected");

        button.textContent = String(day);

        if (count) {
            const badge = document.createElement("span");
            badge.className = "calendar-count";
            badge.textContent =
                count + (count === 1 ? " workout" : " workouts");
            button.append(badge);
        }

        button.addEventListener("click", () => {
            selectedDay = key;
            renderCalendar();
            renderSelectedDay();
        });

        grid.append(button);
    }
}

function renderSelectedDay() {
    const box = $("selectedDayDetails");

    if (!selectedDay) {
        box.textContent = "Select a date to view details.";
        return;
    }

    const done = completedWorkouts()
        .filter(w => w.date === selectedDay);

    box.replaceChildren();

    const heading = document.createElement("strong");
    heading.textContent = selectedDay;
    box.append(heading);

    if (!done.length) {
        const p = document.createElement("p");
        p.textContent = "No completed workouts on this day.";
        box.append(p);
        return;
    }

    done.forEach(w => {
        const p = document.createElement("p");
        p.textContent =
            `${w.type} · ${w.duration} min` +
            (w.time ? ` · ${w.time}` : "");
        box.append(p);
    });
}

// WEEKLY GOALS

function renderGoal() {
    const start = mondayOf(new Date());
    const end = addDays(start, 6);

    const count = completedWorkouts().filter(w =>
        w.date >= dateKey(start) &&
        w.date <= dateKey(end)
    ).length;

    const percent = Math.round(count / weeklyGoal * 100);

    $("goalCount").textContent =
        `${count} / ${weeklyGoal} workouts`;

    $("goalPercent").textContent = percent + "%";
    $("goalBar").style.width = Math.min(percent, 100) + "%";

    $("goalMessage").textContent = count >= weeklyGoal
        ? "Weekly goal achieved! Great consistency."
        : "Your goal tracks completed workouts from Schedule.";
}

// ACHIEVEMENTS

function renderAchievements() {
    const done = completedWorkouts();
    const streak = streakStats();
    const types = new Set(done.map(w => w.type));

    const achievements = [
        {
            icon: "✦",
            title: "First Workout",
            detail: "Complete your first workout",
            unlocked: done.length >= 1
        },
        {
            icon: "★",
            title: "5 Workouts",
            detail: "Complete five workouts",
            unlocked: done.length >= 5
        },
        {
            icon: "🏆",
            title: "10 Workouts",
            detail: "Complete ten workouts",
            unlocked: done.length >= 10
        },
        {
            icon: "◆",
            title: "Workout Explorer",
            detail: "Try all four workout types",
            unlocked: TYPES.every(t => types.has(t))
        },
        {
            icon: "✧",
            title: "3-Day Streak",
            detail: "Be active three days in a row",
            unlocked: streak.longest >= 3
        },
        {
            icon: "♡",
            title: "Meal Logger",
            detail: "Log your first food",
            unlocked: meals.length >= 1
        }
    ];

    const box = $("achievements");
    box.innerHTML = "";

    achievements.forEach(item => {
        const card = document.createElement("div");
        card.className = "achievement";

        if (item.unlocked) card.classList.add("unlocked");

        const symbol = document.createElement("div");
        symbol.className = "symbol";
        symbol.textContent = item.unlocked ? item.icon : "🔒";

        const title = document.createElement("strong");
        title.textContent = item.title;

        const detail = document.createElement("small");
        detail.textContent = item.detail;

        card.append(symbol, title, detail);
        box.append(card);
    });
}

// NUTRITION PROGRESS

function renderNutrition() {
    const uniqueDates = new Set(meals.map(m => m.date));
    const uniqueFoods = new Set(
        meals.map(m => m.foodId).filter(Boolean)
    );

    const foodCounts = countBy(
        meals.filter(m => m.foodId),
        m => m.foodId
    );

    const mostCommon = Object.entries(foodCounts)
        .sort((a, b) => b[1] - a[1])[0];

    $("mealDaysStat").textContent = uniqueDates.size;
    $("mealsStat").textContent = meals.length;
    $("foodVarietyStat").textContent = uniqueFoods.size;

    const FOOD_NAMES = {
        rice: "Rice",
        chicken: "Chicken",
        egg: "Egg",
        bread: "Bread",
        milk: "Milk",
        banana: "Banana",
        apple: "Apple",
        oats: "Oats",
        yogurt: "Yogurt",
        potato: "Potato",
        salmon: "Salmon",
        tuna: "Tuna",
        cheese: "Cheese",
        chickpeas: "Chickpeas",
        hummus: "Hummus",
        falafel: "Falafel",
        lentils: "Lentils",
        mujaddara: "Mujaddara",
        oliveoil: "Olive Oil",
        cucumber: "Cucumber",
        tomato: "Tomato",
        avocado: "Avocado",
        almonds: "Almonds",
        dates: "Dates",
        pasta: "Pasta",
        beans: "Beans"
    };

    $("topFoodStat").textContent = mostCommon
        ? (FOOD_NAMES[mostCommon[0]] || mostCommon[0])
        : "—";

    const buckets = periodBuckets();

    drawChart("nutritionChart", {
        type: "bar",
        data: {
            labels: buckets.map(b => b.label),
            datasets: [{
                label: "Food Entries Logged",
                data: buckets.map(b =>
                    itemsInBucket(meals, b).length
                ),
                backgroundColor: "#8d6be8",
                borderRadius: 8
            }]
        },
        options: chartOptions()
    });
}

// WORKOUT HISTORY

function renderTypeFilter() {
    const select = $("typeFilter");
    const previous = select.value;

    select.innerHTML = '<option value="all">All Types</option>';

    const types = [...new Set([
        ...TYPES,
        ...workouts.map(w => w.type)
    ])];

    types.forEach(type => {
        const option = document.createElement("option");
        option.value = type;
        option.textContent = type;
        select.append(option);
    });

    select.value = types.includes(previous) ? previous : "all";
}

function filteredHistory() {
    const search = $("historySearch").value
        .trim().toLowerCase();

    const type = $("typeFilter").value;
    const status = $("statusFilter").value;
    const start = $("startDate").value;
    const end = $("endDate").value;

    return workouts.filter(w => {
        if (!w.type.toLowerCase().includes(search)) return false;
        if (type !== "all" && w.type !== type) return false;
        if (status === "completed" && !w.completed) return false;
        if (status === "pending" && w.completed) return false;
        if (start && w.date < start) return false;
        if (end && w.date > end) return false;
        return true;
    }).sort((a, b) =>
        (b.date + b.time).localeCompare(a.date + a.time)
    );
}

function renderHistory() {
    const body = $("historyBody");
    body.innerHTML = "";

    const results = filteredHistory();

    $("historyCount").textContent =
        `Showing ${results.length} of ${workouts.length} workouts.`;

    if (!results.length) {
        const row = document.createElement("tr");
        const cell = document.createElement("td");

        cell.colSpan = 5;
        cell.textContent = "No matching workouts found.";

        row.append(cell);
        body.append(row);
        return;
    }

    results.forEach(w => {
        const row = document.createElement("tr");

        [
            w.date,
            w.type,
            w.time || "—",
            w.duration + " min"
        ].forEach(value => {
            const cell = document.createElement("td");
            cell.textContent = value;
            row.append(cell);
        });

        const statusCell = document.createElement("td");
        const badge = document.createElement("span");

        badge.className =
            "status " + (w.completed ? "completed" : "pending");

        badge.textContent = w.completed
            ? "Completed"
            : "Not Completed";

        statusCell.append(badge);
        row.append(statusCell);
        body.append(row);
    });
}

// PERSONAL INSIGHTS

function renderInsights() {
    const box = $("insights");
    box.innerHTML = "";

    const done = completedWorkouts();
    const streak = streakStats();
    const favorite = favoriteType(done);

    const messages = [];

    if (!workouts.length) {
        messages.push(
            "No workouts scheduled yet. Visit Schedule to add your first workout."
        );
    } else {
        messages.push(
            `You have completed ${done.length} of ${workouts.length} scheduled workouts.`
        );
    }

    if (favorite !== "—") {
        messages.push(
            `${favorite} is your most frequently completed workout.`
        );
    }

    if (streak.longest >= 2) {
        messages.push(
            `Your longest active streak is ${streak.longest} days.`
        );
    }

    const distinctTypes = new Set(done.map(w => w.type));

    if (distinctTypes.size > 1) {
        messages.push(
            `You have completed ${distinctTypes.size} different workout types.`
        );
    }

    if (meals.length) {
        messages.push(
            `You have logged ${meals.length} food entries across ` +
            `${new Set(meals.map(m => m.date)).size} days.`
        );
    } else {
        messages.push(
            "Nutrition entries will appear here after you log foods."
        );
    }

    messages.forEach(message => {
        const div = document.createElement("div");
        div.className = "insight";
        div.textContent = "✦ " + message;
        box.append(div);
    });
}

// EXPORT CSV

function csvCell(value) {
    let text = String(value ?? "");

    // Prevent spreadsheet formula injection.
    if (/^[\s]*[=+\-@]/.test(text)) {
        text = "'" + text;
    }

    return '"' + text.replace(/"/g, '""') + '"';
}

function exportCSV() {
    const rows = [
        ["Date", "Workout", "Time", "Duration Minutes", "Status"],
        ...filteredHistory().map(w => [
            w.date,
            w.type,
            w.time,
            w.duration,
            w.completed ? "Completed" : "Not Completed"
        ])
    ];

    const csv = rows.map(row =>
        row.map(csvCell).join(",")
    ).join("\r\n");

    const blob = new Blob(
        ["\uFEFF", csv],
        { type: "text/csv;charset=utf-8" }
    );

    const url = URL.createObjectURL(blob);
    const link = document.createElement("a");

    link.href = url;
    link.download = "fitlife-progress.csv";

    document.body.append(link);
    link.click();
    link.remove();

    setTimeout(() => URL.revokeObjectURL(url), 1000);

    showToast("CSV report downloaded.");
}

// RENDER EVERYTHING

function renderAll() {
    renderStats();
    renderCharts();
    renderCalendar();
    renderSelectedDay();
    renderGoal();
    renderAchievements();
    renderNutrition();
    renderTypeFilter();
    renderHistory();
    renderInsights();
}

// EVENTS

$("periodSelect").addEventListener("change", () => {
    renderCharts();
    renderNutrition();
});

$("refreshBtn").addEventListener("click", () => {
    loadData();
    renderAll();
    showToast("Progress updated.");
});

$("prevMonth").addEventListener("click", () => {
    calendarDate = new Date(
        calendarDate.getFullYear(),
        calendarDate.getMonth() - 1,
        1
    );
    selectedDay = null;
    renderCalendar();
    renderSelectedDay();
});

$("nextMonth").addEventListener("click", () => {
    calendarDate = new Date(
        calendarDate.getFullYear(),
        calendarDate.getMonth() + 1,
        1
    );
    selectedDay = null;
    renderCalendar();
    renderSelectedDay();
});

$("goalForm").addEventListener("submit", event => {
    event.preventDefault();

    const value = Number($("weeklyGoal").value);

    if (!Number.isInteger(value) || value < 1 || value > 14) {
        showToast("Choose a goal between 1 and 14.");
        return;
    }

    weeklyGoal = value;

    try {
        localStorage.setItem(GOAL_KEY, String(value));
        renderGoal();
        showToast("Weekly goal saved.");
    } catch {
        showToast("Could not save your goal.");
    }
});

[
    "historySearch",
    "typeFilter",
    "statusFilter",
    "startDate",
    "endDate"
].forEach(id => {
    $(id).addEventListener("input", renderHistory);
    $(id).addEventListener("change", renderHistory);
});

$("clearFilters").addEventListener("click", () => {
    $("historySearch").value = "";
    $("typeFilter").value = "all";
    $("statusFilter").value = "all";
    $("startDate").value = "";
    $("endDate").value = "";

    renderHistory();
});

$("exportCsv").addEventListener("click", exportCSV);

$("printReport").addEventListener("click", () => {
    window.print();
});

// Refresh when returning from Schedule or Nutrition.

window.addEventListener("pageshow", () => {
    loadData();
    renderAll();
});

window.addEventListener("storage", event => {
    if (
        event.key === SCHEDULE_KEY ||
        event.key === NUTRITION_KEY ||
        event.key === GOAL_KEY
    ) {
        loadData();
        renderAll();
    }
});

// INITIAL LOAD

loadData();
renderAll();
