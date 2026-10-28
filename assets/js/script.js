
"use strict";

// =====================================
// FITLIFE DASHBOARD JAVASCRIPT
// =====================================

const $ = id => document.getElementById(id);

// =====================================
// INITIAL DASHBOARD DATA
// =====================================

let workouts = 12;
let minutes = 340;
let activeDays = 3;

let seconds = 0;
let ticker = null;
let toastTimeout = null;

// Activity chart data
const values = [35, 60, 42, 80, 55, 95, 65];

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
    <div class="bar-col">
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

    const percent = Math.round(activeDays / 5 * 100);

    $("goalCount").innerHTML =
        `${activeDays} <sup>/ 5 days</sup>`;

    $("goalBar").style.width = percent + "%";

    $("goalRing").style.background =
        `conic-gradient(#b07cf5 ${percent}%, #352b4d 0)`;

    $("goalPercent").textContent = percent + "%";
}

// =====================================
// SIDEBAR NAVIGATION
// =====================================

// Pages that have their own HTML files
const pageLinks = {
    Workouts: "welcome.html",
    Schedule: "schedule.html",
    Nutrition: "nutrition.html",
    Progress: "progress.html"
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

    seconds = 0;

    drawTimer();

    $("workoutDialog").showModal();
}

// =====================================
// START WORKOUT BUTTON
// =====================================

$("startBtn").onclick = () => {

    openWorkout("Start a Workout");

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

    window.location.href = "welcome.html";

};

// =====================================
// NOTIFICATIONS BUTTON
// =====================================

$("notifyBtn").onclick = () => {

    toast("You are all caught up!");

};

// =====================================
// LOG ACTIVE DAY
// =====================================

$("goalBtn").onclick = () => {

    if (activeDays < 5) {

        activeDays++;

        updateGoals();

        toast("Active day logged!");

    } else {

        toast("Weekly goal reached!");

    }

};

// =====================================
// ADD WORKOUT TO SCHEDULE
// =====================================

$("addBtn").onclick = () => {

    window.location.href = "schedule.html";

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

    stopTimer();

    workouts++;

    minutes += Math.max(
        1,
        Math.ceil(seconds / 60)
    );

    $("workoutsCount").textContent = workouts;

    $("minutesCount").innerHTML =
        `${minutes} <sup>min</sup>`;

    seconds = 0;

    drawTimer();

    $("workoutDialog").close();

    toast("Great job! Workout logged.");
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
