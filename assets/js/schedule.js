
"use strict";

// =============================
// FITLIFE SCHEDULE
// =============================

const $ = id => document.getElementById(id);

const STORAGE_KEY = "fitlife_schedule_v1";

let workouts = loadWorkouts();
let editingId = null;
let suggestedPlan = [];
let weekStart = getMonday(new Date());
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

function createId() {
    if (window.crypto && crypto.randomUUID) {
        return crypto.randomUUID();
    }

    return Date.now() + "-" + Math.random();
}

// =============================
// LOCAL STORAGE
// =============================

function loadWorkouts() {
    try {
        const saved = localStorage.getItem(STORAGE_KEY);
        const data = JSON.parse(saved || "[]");

        return Array.isArray(data) ? data : [];
    } catch {
        return [];
    }
}

function saveWorkouts() {
    localStorage.setItem(
        STORAGE_KEY,
        JSON.stringify(workouts)
    );

    renderAll();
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

    $("workoutForm").reset();

    $("workoutDate").value = dateKey(new Date());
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
    resetManualForm();

    selectedDate = value;
    weekStart = getMonday(parseDate(value));

    $("workoutDate").value = value;

    renderCalendar();
    openPanel("manualPanel");
}

function hasConflict(item, excludedId = null) {
    return workouts.some(workout => {
        return (
            workout.id !== excludedId &&
            workout.date === item.date &&
            workout.time === item.time
        );
    });
}

$("workoutForm").addEventListener("submit", event => {
    event.preventDefault();

    const existing = workouts.find(w => w.id === editingId);

    const workout = {
        id: editingId || createId(),
        type: $("workoutType").value,
        date: $("workoutDate").value,
        time: $("workoutTime").value,
        duration: Number($("workoutDuration").value),
        completed: existing ? existing.completed : false
    };

    if (
        !workout.type ||
        !workout.date ||
        !workout.time ||
        !workout.duration
    ) {
        showToast("Please complete all required fields.");
        return;
    }

    if (hasConflict(workout, editingId)) {
        showToast("Another workout is scheduled at this time.");
        return;
    }

    const isEditing = editingId !== null;

    if (isEditing) {
        workouts = workouts.map(w =>
            w.id === editingId ? workout : w
        );
    } else {
        workouts.push(workout);
    }

    selectedDate = workout.date;
    weekStart = getMonday(parseDate(workout.date));

    saveWorkouts();
    resetManualForm();

    $("manualPanel").classList.add("hidden");

    showToast(
        isEditing
            ? "Workout updated successfully!"
            : "Workout added successfully!"
    );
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

    const start = getMonday(new Date());

    const offset = variation % template.length;
    variation++;

    suggestedPlan = pattern.map((dayIndex, index) => {
        const workoutDate = addDays(start, dayIndex);

        let selectedDuration = duration;

        if (level === "beginner") {
            selectedDuration = Math.min(duration, 30);
        }

        return {
            id: createId(),
            type: template[(index + offset) % template.length],
            date: dateKey(workoutDate),
            time: "17:00",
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

$("saveGeneratedBtn").addEventListener("click", () => {
    if (!suggestedPlan.length) {
        return;
    }

    const newSlots = new Set();

    for (const workout of suggestedPlan) {
        if (!workout.date || !workout.time) {
            showToast("Choose a valid date and time.");
            return;
        }

        const slot = workout.date + " " + workout.time;

        if (newSlots.has(slot) || hasConflict(workout)) {
            showToast("Some workouts have conflicting times.");
            return;
        }

        newSlots.add(slot);
    }

    workouts.push(...suggestedPlan);

    selectedDate = suggestedPlan[0].date;
    weekStart = getMonday(parseDate(selectedDate));

    saveWorkouts();

    suggestedPlan = [];

    $("generatedPreview").classList.add("hidden");
    $("generatorPanel").classList.add("hidden");

    showToast("Your schedule has been added!");

    $("calendarGrid").scrollIntoView({
        behavior: "smooth",
        block: "center"
    });
});

// =============================
// CREATE WORKOUT ROW
// =============================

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

    completeBtn.addEventListener("click", () => {
        workout.completed = !workout.completed;

        saveWorkouts();
        showToast("Workout status updated!");
    });

    // EDIT
    const editBtn = document.createElement("button");
    editBtn.type = "button";
    editBtn.textContent = "Edit";

    editBtn.addEventListener("click", () => {
        editingId = workout.id;

        $("workoutType").value = workout.type;
        $("workoutDate").value = workout.date;
        $("workoutTime").value = workout.time;
        $("workoutDuration").value = workout.duration;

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

    for (let i = 0; i < 7; i++) {
        const date = addDays(weekStart, i);
        const key = dateKey(date);

        const day = document.createElement("div");
        day.className = "calendar-day";

        if (key === selectedDate) {
            day.classList.add("selected-day");
        }

        day.setAttribute("role", "button");
        day.setAttribute("tabindex", "0");
        day.setAttribute(
            "aria-label",
            "Add workout on " + formatDate(key)
        );

        day.addEventListener("click", () => {
            openWorkoutForDate(key);
        });

        day.addEventListener("keydown", event => {
            if (event.key === "Enter" || event.key === " ") {
                event.preventDefault();
                openWorkoutForDate(key);
            }
        });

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
    weekStart = getMonday(new Date());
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
confirmDeleteBtn.addEventListener("click", () => {
    if (workoutToDelete === null) {
        return;
    }

    workouts = workouts.filter(
        workout => workout.id !== workoutToDelete
    );

    closeDeleteModal();
    saveWorkouts();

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
    new Date().toLocaleDateString("en-US", {
        month: "short",
        day: "numeric",
        year: "numeric"
    });

resetManualForm();
renderAll();

// AUTO UPDATE UPCOMING WORKOUTS
setInterval(() => {
    renderStatistics();
}, 60000);
