
"use strict";

// =============================
// FITLIFE SCHEDULE
// =============================

const $ = id => document.getElementById(id);
const scheduleDateFormatter = new Intl.DateTimeFormat("en", {
    timeZone: document.querySelector('meta[name="schedule-time-zone"]').content,
    year: "numeric",
    month: "2-digit",
    day: "2-digit"
});

let workouts = [];
let scheduleReady = false;
let saving = false;
let editingId = null;
let suggestedPlan = [];
let weekStart = getMonday(scheduleToday());
let variation = 0;
let toastTimer;
let workoutToDelete = null;
let selectedDate = "";

// =============================
// DATE HELPERS
// =============================

function pad(n) {
    return String(n).padStart(2, "0");
}

function dateKey(date) {
    return (
        date.getFullYear() + "-" +
        pad(date.getMonth() + 1) + "-" +
        pad(date.getDate())
    );
}

function parseDate(value) {
    return new Date(value + "T12:00:00");
}

function scheduleToday() {
    const parts = {};
    for (const { type, value } of scheduleDateFormatter.formatToParts(new Date())) {
        parts[type] = value;
    }
    return parseDate(parts.year + "-" + parts.month + "-" + parts.day);
}

function firstScheduleDate() {
    return dateKey(addDays(scheduleToday(), 1));
}

function addDays(date, count) {
    const result = new Date(date);
    result.setDate(result.getDate() + count);
    return result;
}

function getMonday(date) {
    const day = date.getDay();
    return addDays(date, -(day + 6) % 7);
}

function formatDate(value) {
    return parseDate(value).toLocaleDateString("en-US", {
        month: "short",
        day: "numeric",
        year: "numeric"
    });
}

async function scheduleRequest(change) {
    const options = { cache: "no-store", headers: { Accept: "application/json" } };
    let url = "schedule.php?schedule_data=1";
    if (change) {
        url = "schedule.php";
        options.method = "POST";
        options.headers["Content-Type"] = "application/json";
        options.headers["X-CSRF-Token"] = document.querySelector('meta[name="schedule-csrf"]').content;
        options.body = JSON.stringify(change);
    }

    const response = await fetch(url, options);
    if (response.redirected) {
        window.location.assign(response.url);
        throw new Error("Sign in again to continue.");
    }

    const data = await response.json();
    if (!response.ok) {
        throw new Error(data.error || "The schedule could not be saved.");
    }
    return data.workouts;
}

async function loadSchedule() {
    try {
        workouts = await scheduleRequest();
        scheduleReady = true;
        renderAll();
    } catch (error) {
        showToast("Could not load your schedule. Reload the page to try again.");
    }
}

async function saveSchedule(change, button) {
    if (saving) return false;
    if (!scheduleReady) {
        showToast("Reload the page if your schedule does not finish loading.");
        return false;
    }

    saving = true;
    button.disabled = true;
    try {
        workouts = await scheduleRequest(change);
        return true;
    } catch (error) {
        showToast(error instanceof SyntaxError ? "The schedule is temporarily unavailable." : error.message);
        return false;
    } finally {
        saving = false;
        button.disabled = false;
    }
}

// =============================
// NOTIFICATIONS
// =============================

function showToast(message) {
    const toast = $("toast");

    if (!toast) return;

    toast.textContent = message;
    toast.classList.add("show");

    clearTimeout(toastTimer);

    toastTimer = setTimeout(() => {
        toast.classList.remove("show");
    }, 3000);
}

// =============================
// OPEN AND CLOSE PANELS
// =============================

function openPanel(panelId) {
    $("manualPanel").classList.add("hidden");
    $("generatorPanel").classList.add("hidden");

    $(panelId).classList.remove("hidden");

    $(panelId).scrollIntoView({
        behavior: "smooth",
        block: "start"
    });
}

$("manualModeBtn").addEventListener("click", () => {
    if (saving) return;

    resetManualForm();

    selectedDate = $("workoutDate").value;
    weekStart = getMonday(parseDate(selectedDate));

    renderCalendar();
    openPanel("manualPanel");
});

$("generateModeBtn").addEventListener("click", () => {
    openPanel("generatorPanel");
});

document.querySelectorAll("[data-close]").forEach(button => {
    button.addEventListener("click", () => {
        $(button.dataset.close).classList.add("hidden");
    });
});

$("cancelManual").addEventListener("click", () => {
    resetManualForm();
    $("manualPanel").classList.add("hidden");
});

// =============================
// MANUAL WORKOUT
// =============================

function resetManualForm() {
    editingId = null;

    $("workoutForm").querySelectorAll("[data-existing-option]").forEach(option => option.remove());
    $("workoutForm").reset();

    const firstDate = firstScheduleDate();
    $("workoutDate").min = firstDate;
    $("workoutDate").value = firstDate;
    $("workoutTime").value = "17:00";
    $("workoutDuration").value = "30";

    $("manualTitle").textContent = "Add New Workout";
    $("saveWorkoutBtn").textContent = "Add Workout";
}

$("workoutDate").addEventListener("change", () => {
    const value = $("workoutDate").value;

    selectedDate = value;

    if (value) {
        weekStart = getMonday(parseDate(value));
    }

    renderCalendar();
});

function openWorkoutForDate(value) {
    if (saving) return;
    if (value < firstScheduleDate()) {
        showToast("Choose a workout date from tomorrow onward.");
        return;
    }

    resetManualForm();

    selectedDate = value;
    weekStart = getMonday(parseDate(value));

    $("workoutDate").value = value;

    renderCalendar();
    openPanel("manualPanel");
}

$("workoutForm").addEventListener("submit", async event => {
    event.preventDefault();

    const workout = {
        type: $("workoutType").value,
        date: $("workoutDate").value,
        time: $("workoutTime").value,
        duration: Number($("workoutDuration").value)
    };

    if (workout.date < firstScheduleDate()) {
        $("workoutDate").min = firstScheduleDate();
        showToast("Choose a workout date from tomorrow onward.");
        return;
    }

    const isEditing = editingId !== null;
    const change = isEditing
        ? { action: "edit", id: editingId, workout }
        : { action: "add", workouts: [workout] };

    if (!await saveSchedule(change, $("saveWorkoutBtn"))) return;

    selectedDate = workout.date;
    weekStart = getMonday(parseDate(workout.date));
    renderAll();
    resetManualForm();
    $("manualPanel").classList.add("hidden");
    showToast(isEditing ? "Workout updated successfully!" : "Workout added successfully!");
});

// =============================
// SMART PLAN GENERATOR
// =============================

const workoutTemplates = {
    general: [
        "Strength Training",
        "Cardio",
        "Yoga Flow",
        "Indoor Cycling",
        "Strength Training"
    ],

    strength: [
        "Strength Training",
        "Yoga Flow",
        "Strength Training",
        "Cardio",
        "Strength Training"
    ],

    cardio: [
        "Cardio",
        "Indoor Cycling",
        "Yoga Flow",
        "Cardio",
        "Indoor Cycling"
    ],

    flexibility: [
        "Yoga Flow",
        "Cardio",
        "Yoga Flow",
        "Strength Training",
        "Yoga Flow"
    ]
};

const generatedWorkoutTimes = ["08:00", "10:30", "13:00", "16:00", "18:30", "20:00"];

const dayPatterns = {
    2: [0, 3],
    3: [0, 2, 4],
    4: [0, 1, 3, 5],
    5: [0, 1, 2, 4, 5]
};

const dayNames = [
    "Monday",
    "Tuesday",
    "Wednesday",
    "Thursday",
    "Friday",
    "Saturday",
    "Sunday"
];

function generatePlan() {
    const goal = $("fitnessGoal").value;
    const level = $("fitnessLevel").value;
    const count = Number($("weeklyDays").value);
    const duration = Number($("preferredDuration").value);

    const pattern = dayPatterns[count];
    const template = workoutTemplates[goal];

    const start = parseDate(firstScheduleDate());

    const offset = variation % template.length;
    const timeOffset = variation % generatedWorkoutTimes.length;
    variation++;

    suggestedPlan = pattern.map((dayIndex, index) => {
        const workoutDate = addDays(start, dayIndex);

        let selectedDuration = duration;

        if (level === "beginner") {
            selectedDuration = Math.min(duration, 30);
        }

        return {
            type: template[(index + offset) % template.length],
            date: dateKey(workoutDate),
            time: generatedWorkoutTimes[(timeOffset + index) % generatedWorkoutTimes.length],
            duration: selectedDuration,
            completed: false
        };
    });

    $("generatedPreview").classList.remove("hidden");

    renderPreview();

    showToast("Your suggested plan is ready!");
}

$("generateScheduleBtn").addEventListener(
    "click",
    generatePlan
);

$("regenerateBtn").addEventListener(
    "click",
    generatePlan
);

// =============================
// GENERATOR PREVIEW
// =============================

function renderPreview() {
    const container = $("previewWorkouts");

    container.innerHTML = "";

    suggestedPlan.forEach((workout, index) => {
        const row = createWorkoutRow(workout, true);

        const controls = document.createElement("div");
        controls.className = "row-actions";

        const dateInput = document.createElement("input");
        dateInput.type = "date";
        dateInput.min = firstScheduleDate();
        dateInput.value = workout.date;
        dateInput.setAttribute("aria-label", "Workout date");

        const timeInput = document.createElement("input");
        timeInput.type = "time";
        timeInput.value = workout.time;
        timeInput.setAttribute("aria-label", "Workout time");

        dateInput.style.width = "145px";
        timeInput.style.width = "110px";

        dateInput.addEventListener("change", () => {
            suggestedPlan[index].date = dateInput.value;
        });

        timeInput.addEventListener("change", () => {
            suggestedPlan[index].time = timeInput.value;
        });

        controls.append(dateInput, timeInput);
        row.appendChild(controls);

        container.appendChild(row);
    });
}

// =============================
// SAVE GENERATED PLAN
// =============================

$("saveGeneratedBtn").addEventListener("click", async () => {
    const plan = suggestedPlan;
    if (!plan.length) return;

    const firstDate = firstScheduleDate();
    if (plan.some(workout => !workout.date || workout.date < firstDate)) {
        $("previewWorkouts").querySelectorAll('input[type="date"]').forEach(input => {
            input.min = firstDate;
        });
        showToast("Choose a workout date from tomorrow onward.");
        return;
    }

    if (!await saveSchedule({ action: "add", workouts: plan }, $("saveGeneratedBtn"))) return;

    selectedDate = plan[0].date;
    weekStart = getMonday(parseDate(selectedDate));
    renderAll();

    if (suggestedPlan === plan) {
        suggestedPlan = [];
        $("generatedPreview").classList.add("hidden");
        $("generatorPanel").classList.add("hidden");
    }

    showToast("Your schedule has been added!");
    $("calendarGrid").scrollIntoView({ behavior: "smooth", block: "center" });
});

// =============================
// CREATE WORKOUT ROW
// =============================

function selectWorkoutValue(select, value, label = value) {
    const optionValue = String(value);
    if (![...select.options].some(option => option.value === optionValue)) {
        const option = new Option(label, optionValue);
        option.dataset.existingOption = "";
        select.add(option);
    }
    select.value = optionValue;
}

function createWorkoutRow(workout, preview = false) {
    const row = document.createElement("div");
    row.className = "workout-row";

    if (workout.completed) {
        row.classList.add("completed-row");
    }

    const info = document.createElement("div");
    info.className = "workout-info";

    const icon = document.createElement("div");
    icon.className = "workout-icon";
    icon.textContent = "✦";

    const details = document.createElement("div");

    const name = document.createElement("strong");
    name.textContent = workout.type;

    const description = document.createElement("small");

    description.textContent =
        formatDate(workout.date) +
        " · " + workout.time +
        " · " + workout.duration + " min" +
        (workout.completed ? " · Completed" : "");

    details.append(name, description);
    info.append(icon, details);
    row.appendChild(info);

    if (preview) {
        return row;
    }

    const actions = document.createElement("div");
    actions.className = "row-actions";

    // COMPLETE / UNDO
    const completeBtn = document.createElement("button");
    completeBtn.type = "button";

    completeBtn.textContent = workout.completed
        ? "Undo"
        : "Complete";

    completeBtn.addEventListener("click", async () => {
        const completed = !workout.completed;
        if (!await saveSchedule({ action: "complete", id: workout.id, completed }, completeBtn)) return;

        renderAll();
        showToast(completed ? "Workout completed!" : "Workout marked as incomplete.");
    });

    // EDIT
    const editBtn = document.createElement("button");
    editBtn.type = "button";
    editBtn.textContent = "Edit";

    editBtn.addEventListener("click", () => {
        if (saving) return;

        editingId = workout.id;

        selectWorkoutValue($("workoutType"), workout.type);
        $("workoutDate").min = firstScheduleDate();
        $("workoutDate").value = workout.date;
        $("workoutTime").value = workout.time;
        selectWorkoutValue($("workoutDuration"), workout.duration, workout.duration + " Minutes");

        $("manualTitle").textContent = "Edit Workout";
        $("saveWorkoutBtn").textContent = "Save Changes";

        selectedDate = workout.date;
        weekStart = getMonday(parseDate(workout.date));

        renderCalendar();
        openPanel("manualPanel");
    });

    // DELETE - PURPLE MODAL
    const deleteBtn = document.createElement("button");
    deleteBtn.type = "button";
    deleteBtn.textContent = "Delete";

    deleteBtn.addEventListener("click", () => {
        workoutToDelete = workout.id;

        deleteModal.classList.remove("hidden");
        confirmDeleteBtn.focus();
    });

    actions.append(completeBtn, editBtn, deleteBtn);
    row.appendChild(actions);

    return row;
}

// =============================
// WORKOUT LIST
// =============================

function renderWorkoutList() {
    const container = $("workoutList");

    container.innerHTML = "";

    if (workouts.length === 0) {
        const empty = document.createElement("div");
        empty.className = "empty-message";

        empty.textContent =
            "No workouts scheduled yet. Create your first plan!";

        container.appendChild(empty);
        return;
    }

    const sorted = [...workouts].sort((a, b) => {
        return (
            (a.date + a.time).localeCompare(b.date + b.time)
        );
    });

    sorted.forEach(workout => {
        container.appendChild(createWorkoutRow(workout));
    });
}

// =============================
// WEEKLY CALENDAR
// =============================

function renderCalendar() {
    const calendar = $("calendarGrid");

    calendar.innerHTML = "";

    const end = addDays(weekStart, 6);

    $("weekRange").textContent =
        formatDate(dateKey(weekStart)) +
        " - " +
        formatDate(dateKey(end));

    const firstDate = firstScheduleDate();
    for (let i = 0; i < 7; i++) {
        const date = addDays(weekStart, i);
        const key = dateKey(date);

        const day = document.createElement("div");
        day.className = "calendar-day";

        if (key === selectedDate) {
            day.classList.add("selected-day");
        }

        if (key >= firstDate) {
            day.setAttribute("role", "button");
            day.tabIndex = 0;
            day.setAttribute("aria-label", "Add workout on " + formatDate(key));

            day.addEventListener("click", () => openWorkoutForDate(key));
            day.addEventListener("keydown", event => {
                if (event.key === "Enter" || event.key === " ") {
                    event.preventDefault();
                    openWorkoutForDate(key);
                }
            });
        }

        const dayName = document.createElement("div");
        dayName.className = "day-name";
        dayName.textContent = dayNames[i];

        const number = document.createElement("div");
        number.className = "day-number";
        number.textContent = date.getDate();

        day.append(dayName, number);

        const dayWorkouts = workouts.filter(
            workout => workout.date === key
        );

        dayWorkouts.forEach(workout => {
            const event = document.createElement("div");
            event.className = "calendar-event";

            if (workout.completed) {
                event.classList.add("done");
            }

            event.textContent =
                workout.time + " " + workout.type;

            day.appendChild(event);
        });

        calendar.appendChild(day);
    }
}

// =============================
// CALENDAR NAVIGATION
// =============================

$("prevWeek").addEventListener("click", () => {
    weekStart = addDays(weekStart, -7);
    renderCalendar();
});

$("nextWeek").addEventListener("click", () => {
    weekStart = addDays(weekStart, 7);
    renderCalendar();
});

$("currentWeek").addEventListener("click", () => {
    weekStart = getMonday(scheduleToday());
    selectedDate = "";
    renderCalendar();
});

// =============================
// STATISTICS
// =============================

function renderStatistics() {
    const now = new Date();

    const completed = workouts.filter(workout =>
        workout.completed
    ).length;

    const upcoming = workouts.filter(workout => {
        if (workout.completed) {
            return false;
        }

        if (!workout.date || !workout.time) {
            return false;
        }

        const sessionDate = new Date(
            workout.date + "T" + workout.time
        );

        return !isNaN(sessionDate.getTime()) &&
            sessionDate >= now;
    }).length;

    $("scheduledCount").textContent = workouts.length;
    $("completedCount").textContent = completed;
    $("upcomingCount").textContent = upcoming;
}

// =============================
// RENDER EVERYTHING
// =============================

function renderAll() {
    renderStatistics();
    renderCalendar();
    renderWorkoutList();
}

// =============================
// DELETE CONFIRMATION MODAL
// =============================

const deleteModal = $("deleteModal");
const cancelDeleteBtn = $("cancelDeleteBtn");
const confirmDeleteBtn = $("confirmDeleteBtn");

function closeDeleteModal() {
    deleteModal.classList.add("hidden");
    workoutToDelete = null;
}

// CANCEL
cancelDeleteBtn.addEventListener("click", () => {
    closeDeleteModal();
});

// CONFIRM DELETE
confirmDeleteBtn.addEventListener("click", async () => {
    const id = workoutToDelete;
    if (id === null || !await saveSchedule({ action: "delete", id }, confirmDeleteBtn)) return;

    if (workoutToDelete === id) closeDeleteModal();
    renderAll();
    showToast("Workout deleted successfully!");
});

// CLICK OUTSIDE
deleteModal.addEventListener("click", event => {
    if (event.target === deleteModal) {
        closeDeleteModal();
    }
});

// ESCAPE KEY
document.addEventListener("keydown", event => {
    if (
        event.key === "Escape" &&
        !deleteModal.classList.contains("hidden")
    ) {
        closeDeleteModal();
    }
});

// =============================
// INITIALIZATION
// =============================

$("todayDate").textContent =
    scheduleToday().toLocaleDateString("en-US", {
        month: "short",
        day: "numeric",
        year: "numeric"
    });

resetManualForm();
renderAll();
loadSchedule();

// AUTO UPDATE UPCOMING WORKOUTS
setInterval(() => {
    renderStatistics();
}, 60000);
