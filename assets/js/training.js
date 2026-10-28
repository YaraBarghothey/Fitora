
const allSets = window.fitlifeWorkoutSets || {};

const selectedLocation = localStorage.getItem("fitlifeTrainingPlace");
const selectedGender = localStorage.getItem("fitlifeGender");

const setKey = `${selectedGender}|${selectedLocation}`;
const workouts = allSets[setKey] || [];

const params = new URLSearchParams(window.location.search);
const workoutId = params.get("id");

const workout = workouts.find(item => item.id === workoutId);

if (!workout) {
    window.location.replace("workouts.html");
    throw new Error("Workout not found.");
}

// HTML elements
const videoArea = document.getElementById("videoArea");
const trainingTitle = document.getElementById("trainingTitle");
const trainingSubtitle = document.getElementById("trainingSubtitle");

const beginBtn = document.getElementById("beginTrain");
const completeBtn = document.getElementById("completeTrain");
const undoBtn = document.getElementById("undoCompleteBtn");

const timerDisplay = document.getElementById("timerDisplay");
const elapsedDisplay = document.getElementById("elapsedDisplay");
const timerProgress = document.getElementById("timerProgress");
const timerStatus = document.getElementById("timerStatus");
const goalDuration = document.getElementById("goalDuration");

const infoDuration = document.getElementById("infoDuration");
const infoLevel = document.getElementById("infoLevel");
const infoType = document.getElementById("infoType");
const videoBadge = document.getElementById("videoBadge");
const toast = document.getElementById("trainingToast");

// Workout information
trainingTitle.textContent = workout.name;
trainingSubtitle.textContent = workout.description;

if (infoDuration) {
    infoDuration.textContent = `${workout.duration} min`;
}

if (infoLevel) {
    infoLevel.textContent = workout.level;
}

if (infoType) {
    infoType.textContent = workout.type;
}

if (goalDuration) {
    goalDuration.textContent = `${workout.duration} minutes`;
}

// YouTube video
if (videoArea) {
    videoArea.innerHTML = `
        <iframe
            src="https://www.youtube.com/embed/${encodeURIComponent(workout.videoId)}"
            title="${workout.name}"
            frameborder="0"
            allow="accelerometer; autoplay; clipboard-write;
                   encrypted-media; gyroscope; picture-in-picture; web-share"
            allowfullscreen>
        </iframe>
    `;
}

// Timer
const totalSeconds = workout.duration * 60;
const completedKey = `completed_${workout.id}`;

let elapsedSeconds = 0;
let timerInterval = null;
let trainingStarted = false;

function formatTime(seconds) {
    const minutes = Math.floor(seconds / 60);
    const remainingSeconds = seconds % 60;

    return `${String(minutes).padStart(2, "0")}:${String(remainingSeconds).padStart(2, "0")}`;
}

function showToast(message) {
    if (!toast) return;

    toast.textContent = message;
    toast.classList.add("show");

    setTimeout(() => {
        toast.classList.remove("show");
    }, 2500);
}

function updateTimer() {
    const remaining = Math.max(0, totalSeconds - elapsedSeconds);

    if (timerDisplay) {
        timerDisplay.textContent = formatTime(remaining);
    }

    if (elapsedDisplay) {
        elapsedDisplay.textContent =
            `Elapsed: ${formatTime(elapsedSeconds)}`;
    }

    if (timerProgress) {
        const progress = totalSeconds > 0
            ? Math.min((elapsedSeconds / totalSeconds) * 100, 100)
            : 0;

        timerProgress.style.width = `${progress}%`;
    }
}

function stopTimer() {
    if (timerInterval !== null) {
        clearInterval(timerInterval);
        timerInterval = null;
    }
}

function startTraining() {
    if (trainingStarted || localStorage.getItem(completedKey) === "true") {
        return;
    }

    trainingStarted = true;

    beginBtn.textContent = "Training in Progress...";
    beginBtn.disabled = true;

    completeBtn.disabled = false;

    if (timerStatus) {
        timerStatus.textContent = "Keep going! You've got this 💪";
    }

    if (videoBadge) {
        videoBadge.textContent = "TRAINING IN PROGRESS";
    }

    showToast("Your training has started!");

    timerInterval = setInterval(() => {
        elapsedSeconds++;

        updateTimer();

        if (elapsedSeconds >= totalSeconds) {
            stopTimer();
            finishTraining();
        }
    }, 1000);
}

function finishTraining() {
    stopTimer();

    localStorage.setItem(completedKey, "true");

    beginBtn.disabled = true;
    beginBtn.textContent = "✓ Training Completed";

    completeBtn.style.display = "none";
    undoBtn.style.display = "inline-block";

    if (timerStatus) {
        timerStatus.textContent = "Workout completed! Great job 🎉";
    }

    if (videoBadge) {
        videoBadge.textContent = "TRAINING COMPLETED";
    }

    showToast("Amazing! Workout completed 🎉");
}

function undoCompletion() {
    stopTimer();

    localStorage.removeItem(completedKey);

    elapsedSeconds = 0;
    trainingStarted = false;

    beginBtn.disabled = false;
    beginBtn.textContent = "▶ Begin Train";

    completeBtn.disabled = true;
    completeBtn.style.display = "inline-block";

    undoBtn.style.display = "none";

    if (timerStatus) {
        timerStatus.textContent = "Ready when you are";
    }

    if (videoBadge) {
        videoBadge.textContent = "TRAINING VIDEO";
    }

    updateTimer();
    showToast("Workout reset. You can start again!");
}

// Button events
beginBtn.addEventListener("click", startTraining);

completeBtn.addEventListener("click", () => {
    if (!trainingStarted) {
        showToast("Press Begin Train first!");
        return;
    }

    finishTraining();
});

undoBtn.addEventListener("click", undoCompletion);

// Initial state
if (localStorage.getItem(completedKey) === "true") {
    beginBtn.disabled = true;
    beginBtn.textContent = "✓ Training Completed";

    completeBtn.style.display = "none";
    undoBtn.style.display = "inline-block";

    if (timerStatus) {
        timerStatus.textContent = "Workout completed! Great job 🎉";
    }

    if (videoBadge) {
        videoBadge.textContent = "TRAINING COMPLETED";
    }
} else {
    beginBtn.disabled = false;
    beginBtn.textContent = "▶ Begin Train";

    completeBtn.disabled = true;
    undoBtn.style.display = "none";
}

updateTimer();
