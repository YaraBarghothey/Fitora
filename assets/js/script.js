const $ = id => document.getElementById(id);

// Initial dashboard data
let workouts = 12;
let minutes = 340;
let activeDays = 3;
let seconds = 0;
let ticker = null;

// Activity chart data
const values = [35, 60, 42, 80, 55, 95, 65];
const labels = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

// Show current date
$('today').textContent = new Date().toLocaleDateString(
    'en-US',
    { month: 'short', day: 'numeric', year: 'numeric' }
);

// Generate activity chart
$('activityChart').innerHTML = values.map((value, index) => `
  <div class="bar-col">
    <div class="bar-track">
      <div class="bar-fill" style="height:${value}%"></div>
    </div>
    <span>${labels[index]}</span>
  </div>
`).join('');

// Notification messages
function toast(message) {
    const notification = $('toast');

    notification.textContent = message;
    notification.classList.add('show');

    clearTimeout(window.toastTimeout);

    window.toastTimeout = setTimeout(() => {
        notification.classList.remove('show');
    }, 3000);
}

// Update weekly goals
function updateGoals() {
    const percent = Math.round(activeDays / 5 * 100);

    $('goalCount').innerHTML =
        `${activeDays} <sup>/ 5 days</sup>`;

    $('goalBar').style.width = percent + '%';

    $('goalRing').style.background =
        `conic-gradient(#b07cf5 ${percent}%, #352b4d 0)`;

    $('goalPercent').textContent = percent + '%';
}

// Sidebar navigation
document.querySelectorAll('[data-page]').forEach(button => {
    button.addEventListener('click', () => {

        document.querySelectorAll('[data-page]').forEach(item => {
            item.classList.remove('active');
        });

        button.classList.add('active');

        const page = button.dataset.page;

        $('pageTitle').innerHTML =
            page === 'Dashboard'
                ? 'Dashboard <span>Overview</span>'
                : page + ' <span>Overview</span>';

        toast(page + ' selected — dashboard preview');
    });
});

// Open workout popup
function openWorkout(name) {
    $('dialogTitle').textContent = name;
    $('workoutDialog').showModal();
}

// Start workout button
$('startBtn').onclick = () => {
    openWorkout('Start a Workout');
};

// Workout cards
document.querySelectorAll('[data-workout]').forEach(button => {
    button.onclick = () => {
        openWorkout(button.dataset.workout);
    };
});

// View all button
$('allBtn').onclick = () => {
    toast('Choose a workout from the cards below');
};

// Notifications button
$('notifyBtn').onclick = () => {
    toast('You are all caught up!');
};

// Add an active day
$('goalBtn').onclick = () => {
    if (activeDays < 5) {
        activeDays++;
        updateGoals();
        toast('Active day logged!');
    } else {
        toast('Weekly goal reached!');
    }
};

// Add workout to schedule
$('addBtn').onclick = () => {
    const name = prompt('Workout name:');

    if (!name || !name.trim()) {
        return;
    }

    const row = document.createElement('div');
    row.className = 'schedule-row';

    const day = document.createElement('span');
    day.textContent = 'NEW';

    const details = document.createElement('div');

    const title = document.createElement('strong');
    title.textContent = name.trim();

    const time = document.createElement('small');
    time.textContent = 'Time to be arranged';

    details.append(title, time);

    const status = document.createElement('i');
    status.textContent = 'Planned';

    row.append(day, details, status);

    $('scheduleList').append(row);

    toast('Workout added to your schedule');
};

// Display workout timer
function drawTimer() {
    const mins = String(Math.floor(seconds / 60)).padStart(2, '0');
    const secs = String(seconds % 60).padStart(2, '0');

    $('timer').textContent = mins + ':' + secs;
}

// Stop timer
function stopTimer() {
    clearInterval(ticker);
    ticker = null;
    $('timerBtn').textContent = 'Start timer';
}

// Start / Pause timer
$('timerBtn').onclick = () => {
    if (ticker) {
        stopTimer();
    } else {
        ticker = setInterval(() => {
            seconds++;
            drawTimer();
        }, 1000);

        $('timerBtn').textContent = 'Pause timer';
    }
};

// Complete workout
$('completeBtn').onclick = () => {
    stopTimer();

    workouts++;
    minutes += Math.max(1, Math.ceil(seconds / 60));

    $('workoutsCount').textContent = workouts;
    $('minutesCount').innerHTML =
        minutes + ' <sup>min</sup>';

    seconds = 0;
    drawTimer();

    $('workoutDialog').close();

    toast('Great job! Workout logged.');
};

// Stop timer when popup closes
$('workoutDialog').addEventListener('close', stopTimer);

// Initialize goals
updateGoals();