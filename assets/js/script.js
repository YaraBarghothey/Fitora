"use strict";

// =====================================
// FITLIFE DASHBOARD JAVASCRIPT
// =====================================

const $ = id => document.getElementById(id);

// =====================================
// INITIAL DASHBOARD DATA
// =====================================

const dashboard = JSON.parse($("dashboardData").textContent);

let seconds = 0;
let ticker = null;
let toastTimeout = null;

// Activity chart data
const chartMax = Math.max(1, ...dashboard.dailyMinutes);
const values = dashboard.dailyMinutes.map(minutes => minutes / chartMax * 100);

const labels = [
    "Mon",
    "Tue",
    "Wed",
    "Thu",
    "Fri",
    "Sat",
    "Sun"
];

// =====================================
// SHOW CURRENT DATE
// =====================================

$("today").textContent = new Date().toLocaleDateString(
    "en-US",
    {
        month: "short",
        day: "numeric",
        year: "numeric"
    }
);

// =====================================
// ACTIVITY CHART
// =====================================

$("activityChart").innerHTML = values.map((value, index) => `
    <div class="bar-col" title="${dashboard.dailyMinutes[index]} min">
        <div class="bar-track">
            <div class="bar-fill" style="height:${value}%"></div>
        </div>
        <span>${labels[index]}</span>
    </div>
`).join("");

// =====================================
// NOTIFICATION MESSAGE
// =====================================

function toast(message) {

    const notification = $("toast");

    notification.textContent = message;

    notification.classList.add("show");

    clearTimeout(toastTimeout);

    toastTimeout = setTimeout(() => {
        notification.classList.remove("show");
    }, 3000);
}

// =====================================
// UPDATE WEEKLY GOALS
// =====================================

function updateGoals() {
    const percent = Math.round(dashboard.weekWorkouts / dashboard.weeklyTarget * 100);
    const fill = Math.min(percent, 100);

    $("goalBar").style.width = fill + "%";
    $("goalRing").style.background =
        `conic-gradient(#b07cf5 ${fill}%, #352b4d 0)`;
    $("goalPercent").textContent = percent + "%";
}

// =====================================
// SIDEBAR NAVIGATION
// =====================================

// Pages that have their own HTML files
const pageLinks = {
    Workouts: "welcome.php",
    Schedule: "schedule.php",
    Nutrition: "nutrition.php",
    Progress: "progress.php"
};

document.querySelectorAll("[data-page]").forEach(button => {

    button.addEventListener("click", () => {

        const page = button.dataset.page;

        // Navigate to the actual page when available
        if (pageLinks[page]) {
            window.location.href = pageLinks[page];
            return;
        }

        // Keep Dashboard selected on the home page
        if (page === "Dashboard") {

            document.querySelectorAll("[data-page]").forEach(item => {
                item.classList.remove("active");
            });

            button.classList.add("active");

            $("pageTitle").innerHTML =
                "Dashboard <span>Overview</span>";

            return;
        }

        // Placeholder for pages not created yet
        toast(page + " page is coming soon!");
    });
});

// =====================================
// OPEN WORKOUT POPUP
// =====================================

function openWorkout(name) {

    $("dialogTitle").textContent = name;
    $("workoutName").value = name;
    $("workoutMessage").textContent = "";

    seconds = 0;

    drawTimer();

    $("workoutDialog").showModal();
}

// =====================================
// START WORKOUT BUTTON
// =====================================

$("startBtn").onclick = () => {

    openWorkout("Workout");

};

// =====================================
// WORKOUT CARDS
// =====================================

document.querySelectorAll("[data-workout]").forEach(button => {

    button.onclick = () => {

        openWorkout(button.dataset.workout);

    };

});

// =====================================
// VIEW ALL WORKOUTS
// =====================================

$("allBtn").onclick = () => {

    window.location.href = "welcome.php";

};

// =====================================
// NOTIFICATIONS BUTTON
// =====================================

$("notifyBtn").onclick = () => {

    toast("You are all caught up!");

};

// =====================================
// VIEW WEEKLY PROGRESS
// =====================================

$("goalBtn").onclick = () => {
    window.location.href = "progress.php";
};

// =====================================
// WORKOUT TIMER
// =====================================

function drawTimer() {

    const mins = String(
        Math.floor(seconds / 60)
    ).padStart(2, "0");

    const secs = String(
        seconds % 60
    ).padStart(2, "0");

    $("timer").textContent = mins + ":" + secs;
}

// =====================================
// STOP TIMER
// =====================================

function stopTimer() {

    clearInterval(ticker);

    ticker = null;

    $("timerBtn").textContent = "Start timer";
}

// =====================================
// START / PAUSE TIMER
// =====================================

$("timerBtn").onclick = () => {

    if (ticker) {

        stopTimer();

    } else {

        ticker = setInterval(() => {

            seconds++;

            drawTimer();

        }, 1000);

        $("timerBtn").textContent = "Pause timer";
    }

};

// =====================================
// COMPLETE WORKOUT
// =====================================

$("completeBtn").onclick = () => {
    if (seconds === 0) {
        $("workoutMessage").textContent = "Start the timer first.";
        return;
    }

    const minutes = Math.ceil(seconds / 60);

    if (minutes > 1440) {
        $("workoutMessage").textContent = "Workout duration must be 24 hours or less.";
        return;
    }

    stopTimer();
    $("completeBtn").disabled = true;
    $("workoutDuration").value = String(minutes);
    $("workoutSaveForm").requestSubmit();
};

// =====================================
// STOP TIMER WHEN POPUP CLOSES
// =====================================

$("workoutDialog").addEventListener("close", () => {

    stopTimer();

});

// =====================================
// INITIALIZE DASHBOARD
// =====================================

updateGoals();

if (dashboard.workoutSaved) {
    toast("Workout saved.");
}