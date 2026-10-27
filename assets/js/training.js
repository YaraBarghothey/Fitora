
const allSets = window.fitlifeWorkoutSets || {};

const selectedLocation =
    localStorage.getItem("fitlifeTrainingPlace");

const selectedGender =
    localStorage.getItem("fitlifeGender");

const setKey = `${selectedGender}|${selectedLocation}`;
const workouts = allSets[setKey] || [];

const params = new URLSearchParams(window.location.search);
const workoutId = params.get("id");

const workout = workouts.find(
    (item) => item.id === workoutId
);

if (!workout) {
    window.location.replace("workouts.html");
    throw new Error("Workout not found for the selected profile.");
}
