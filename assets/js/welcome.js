
const locationStep = document.getElementById("locationStep");
const genderStep = document.getElementById("genderStep");

const locationNext = document.getElementById("locationNext");
const finishButton = document.getElementById("finishButton");
const backButton = document.getElementById("backButton");

const stepOne = document.getElementById("stepOne");
const stepTwo = document.getElementById("stepTwo");

let selectedLocation = "";
let selectedGender = "";

document.querySelectorAll("[data-location]").forEach((button) => {
    button.addEventListener("click", () => {
        selectedLocation = button.dataset.location;

        document.querySelectorAll("[data-location]").forEach((item) => {
            item.classList.toggle("selected", item === button);
        });

        locationNext.disabled = false;
    });
});

document.querySelectorAll("[data-gender]").forEach((button) => {
    button.addEventListener("click", () => {
        selectedGender = button.dataset.gender;

        document.querySelectorAll("[data-gender]").forEach((item) => {
            item.classList.toggle("selected", item === button);
        });

        finishButton.disabled = false;
    });
});

locationNext.addEventListener("click", () => {
    if (!selectedLocation) return;

    locationStep.hidden = true;
    genderStep.hidden = false;

    stepOne.classList.remove("active");
    stepTwo.classList.add("active");
});

backButton.addEventListener("click", () => {
    genderStep.hidden = true;
    locationStep.hidden = false;

    stepTwo.classList.remove("active");
    stepOne.classList.add("active");
});

finishButton.addEventListener("click", () => {
    if (!selectedLocation || !selectedGender) return;

    localStorage.setItem("fitlifeTrainingPlace", selectedLocation);
    localStorage.setItem("fitlifeGender", selectedGender);
    localStorage.setItem("fitlifeSetupComplete", "true");

    window.location.href = "workouts.html";

});
