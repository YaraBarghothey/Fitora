
const allSets = window.fitlifeWorkoutSets || {};

const selectedLocation =
    localStorage.getItem("fitlifeTrainingPlace");

const selectedGender =
    localStorage.getItem("fitlifeGender");

const setKey = `${selectedGender}|${selectedLocation}`;
const workouts = allSets[setKey] || [];

const workoutGrid = document.getElementById("workoutGrid");
const searchInput = document.getElementById("searchInput");
const resultCount = document.getElementById("resultCount");
const emptyMessage = document.getElementById("emptyMessage");

let selectedFilter = "All";

function renderWorkouts() {
    if (!workoutGrid) return;

    const searchTerm = searchInput
        ? searchInput.value.toLowerCase().trim()
        : "";

    const filtered = workouts.filter((workout) => {
        const matchesSearch =
            workout.name.toLowerCase().includes(searchTerm) ||
            workout.type.toLowerCase().includes(searchTerm) ||
            workout.level.toLowerCase().includes(searchTerm);

        const matchesFilter =
            selectedFilter === "All" ||
            workout.type === selectedFilter;

        return matchesSearch && matchesFilter;
    });

    workoutGrid.innerHTML = filtered.map((workout) => `
    <article class="workout-card">
      <div class="workout-icon">${workout.icon}</div>
      <span class="workout-type">${workout.type}</span>
      <h3>${workout.name}</h3>
      <p>${workout.description}</p>

      <div class="workout-meta">
        <span>⏱ ${workout.duration} min</span>
        <span>• ${workout.level}</span>
      </div>

      <a class="primary view-training-btn"
         href="training.html?id=${encodeURIComponent(workout.id)}">
         View Training →
      </a>
    </article>
  `).join("");

    if (resultCount) {
        resultCount.textContent = `${filtered.length} workouts`;
    }

    if (emptyMessage) {
        emptyMessage.style.display =
            filtered.length ? "none" : "block";

        if (!workouts.length) {
            emptyMessage.textContent =
                "No workout plan found. Please return to the welcome page and choose your training location and gender.";
        } else {
            emptyMessage.textContent = "No workouts found.";
        }
    }
}

if (searchInput) {
    searchInput.addEventListener("input", renderWorkouts);
}

document.querySelectorAll("[data-filter]").forEach((button) => {
    button.addEventListener("click", () => {
        selectedFilter = button.dataset.filter;

        document.querySelectorAll("[data-filter]").forEach((item) => {
            item.classList.toggle("active", item === button);
        });

        renderWorkouts();
    });
});

renderWorkouts();
