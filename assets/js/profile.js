
document.addEventListener("DOMContentLoaded", () => {

    const $ = (id) => document.getElementById(id);

    const PROFILE_KEY = "fitlifeProfile";
    const AVATAR_KEY = "fitlifeAvatar";
    const HISTORY_KEY = "fitlifeWorkoutHistory";

    const defaultProfile = {
        fullName: "FitLife Member",
        email: "",
        age: "",
        fitnessLevel: "Beginner",
        trainingLocation: "",
        fitnessGoal: "",
        favoriteActivity: "",
        favorites: []
    };

    let profile = { ...defaultProfile };
    let draftFavorites = [];
    let activeModal = null;
    let previousFocus = null;
    let toastTimeout;

    // LOAD PROFILE

    try {
        const saved = JSON.parse(
            localStorage.getItem(PROFILE_KEY) || "null"
        );

        if (saved && typeof saved === "object") {
            profile = { ...defaultProfile, ...saved };
        }
    } catch (error) {
        console.warn("Could not load profile:", error);
    }

    if (!Array.isArray(profile.favorites)) {
        profile.favorites = [];
    }

    // LOAD TRAINING LOCATION

    if (!profile.trainingLocation) {
        const location =
            localStorage.getItem("fitlifeTrainingLocation") ||
            localStorage.getItem("fitlifeLocation") ||
            localStorage.getItem("trainingLocation") ||
            localStorage.getItem("workoutLocation");

        if (location === "Gym" || location === "In Home") {
            profile.trainingLocation = location;
        }
    }

    // INITIALS

    function getInitials(name) {
        const words = String(name || "")
            .trim()
            .split(/\s+/)
            .filter(Boolean);

        if (!words.length) return "FL";

        if (words.length === 1) {
            return words[0].slice(0, 2).toUpperCase();
        }

        return (
            words[0][0] + words[words.length - 1][0]
        ).toUpperCase();
    }

    // NOTIFICATION

    function showToast(message) {
        const toast = $("toast");

        toast.textContent = message;
        toast.classList.add("show");

        clearTimeout(toastTimeout);

        toastTimeout = setTimeout(() => {
            toast.classList.remove("show");
        }, 2700);
    }

    // SAVE PROFILE

    function saveProfile(updated) {
        try {
            localStorage.setItem(
                PROFILE_KEY,
                JSON.stringify(updated)
            );

            profile = updated;
            renderProfile();

            return true;
        } catch (error) {
            console.error("Save failed:", error);
            showToast("Unable to save changes.");
            return false;
        }
    }

    // AVATAR

    function renderAvatar() {
        const savedAvatar = localStorage.getItem(AVATAR_KEY);
        const initials = getInitials(profile.fullName);

        ["profileAvatar", "sidebarAvatar"].forEach((id) => {
            const element = $(id);
            element.replaceChildren();

            if (savedAvatar) {
                const img = document.createElement("img");
                img.src = savedAvatar;
                img.alt = "Profile picture";
                element.appendChild(img);
            } else {
                element.textContent = initials;
            }
        });
    }

    // DISPLAY PROFILE

    function renderProfile() {
        const name = profile.fullName || "FitLife Member";

        $("displayName").textContent = name;
        $("displayEmail").textContent =
            profile.email || "No email added";

        $("sidebarName").textContent = name;

        $("infoName").textContent = name;
        $("infoEmail").textContent =
            profile.email || "Not provided";

        $("infoAge").textContent =
            profile.age || "Not provided";

        $("infoLevel").textContent =
            profile.fitnessLevel || "Beginner";

        $("infoLocation").textContent =
            profile.trainingLocation || "Not selected";

        $("infoGoal").textContent =
            profile.fitnessGoal || "Not selected";

        $("infoActivity").textContent =
            profile.favoriteActivity || "Not selected";

        renderAvatar();
        renderFavorites();
    }

    // FAVORITES DISPLAY

    function renderFavorites() {
        const container = $("favoriteTags");
        container.replaceChildren();

        if (profile.favorites.length === 0) {
            const message = document.createElement("p");
            message.className = "empty-message";
            message.textContent =
                "No favorites yet. Choose activities you enjoy!";

            container.appendChild(message);
            return;
        }

        profile.favorites.forEach((name) => {
            const tag = document.createElement("span");
            tag.className = "favorite-tag";
            tag.textContent = "♡ " + name;

            container.appendChild(tag);
        });
    }

    // MODAL FUNCTIONS

    function openModal(id) {
        if (activeModal) closeModal();

        previousFocus = document.activeElement;
        activeModal = $(id);

        activeModal.hidden = false;
        document.body.style.overflow = "hidden";

        const firstControl = activeModal.querySelector(
            "input:not([type=radio]), select, button"
        );

        if (firstControl) firstControl.focus();
    }

    function closeModal() {
        if (!activeModal) return;

        activeModal.hidden = true;
        activeModal = null;
        document.body.style.overflow = "";

        if (previousFocus && previousFocus.isConnected) {
            previousFocus.focus();
        }
    }

    document.querySelectorAll("[data-close]").forEach((button) => {
        button.addEventListener("click", closeModal);
    });

    document.querySelectorAll(".modal-overlay").forEach((overlay) => {
        overlay.addEventListener("click", (event) => {
            if (event.target === overlay) {
                closeModal();
            }
        });
    });

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && activeModal) {
            closeModal();
        }

        if (event.key === "Tab" && activeModal) {
            const controls = Array.from(
                activeModal.querySelectorAll(
                    "button:not([disabled]), input:not([disabled]), select:not([disabled])"
                )
            ).filter(el => el.getClientRects().length > 0);

            if (!controls.length) return;

            const first = controls[0];
            const last = controls[controls.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    // PERSONAL INFORMATION

    $("editInfoBtn").addEventListener("click", () => {
        $("fullName").value = profile.fullName;
        $("email").value = profile.email;
        $("age").value = profile.age;
        $("fitnessLevel").value = profile.fitnessLevel;

        openModal("personalModal");
    });

    $("personalForm").addEventListener("submit", (event) => {
        event.preventDefault();

        if (!event.target.reportValidity()) return;

        const name = $("fullName").value.trim();

        if (!name) {
            $("fullName").focus();
            return;
        }

        const updated = {
            ...profile,
            fullName: name,
            email: $("email").value.trim(),
            age: $("age").value,
            fitnessLevel: $("fitnessLevel").value
        };

        if (saveProfile(updated)) {
            closeModal();
            showToast("Personal information updated!");
        }
    });

    // FITNESS PREFERENCES

    $("editPreferencesBtn").addEventListener("click", () => {

        document.querySelectorAll(
            'input[name="trainingLocation"]'
        ).forEach((radio) => {
            radio.checked =
                radio.value === profile.trainingLocation;
        });

        $("fitnessGoal").value = profile.fitnessGoal;
        $("favoriteActivity").value = profile.favoriteActivity;

        openModal("preferencesModal");
    });

    $("preferencesForm").addEventListener("submit", (event) => {
        event.preventDefault();

        const selectedLocation = document.querySelector(
            'input[name="trainingLocation"]:checked'
        );

        const updated = {
            ...profile,
            trainingLocation: selectedLocation
                ? selectedLocation.value
                : "",
            fitnessGoal: $("fitnessGoal").value,
            favoriteActivity: $("favoriteActivity").value
        };

        if (saveProfile(updated)) {
            try {
                if (updated.trainingLocation) {
                    localStorage.setItem(
                        "fitlifeTrainingLocation",
                        updated.trainingLocation
                    );
                }
            } catch (error) {
                console.warn("Location sync failed:", error);
            }

            closeModal();
            showToast("Preferences saved successfully!");
        }
    });

    // FAVORITE WORKOUTS

    function updateFavoriteChoices() {
        document.querySelectorAll(".favorite-choice")
            .forEach((button) => {

                const selected = draftFavorites.includes(
                    button.dataset.favorite
                );

                button.classList.toggle("selected", selected);
                button.setAttribute(
                    "aria-pressed",
                    String(selected)
                );

                button.querySelector(".heart").textContent =
                    selected ? "♥" : "♡";
            });
    }

    $("manageFavoritesBtn").addEventListener("click", () => {
        draftFavorites = [...profile.favorites];
        updateFavoriteChoices();
        openModal("favoritesModal");
    });

    document.querySelectorAll(".favorite-choice")
        .forEach((button) => {

            button.addEventListener("click", () => {
                const name = button.dataset.favorite;

                if (draftFavorites.includes(name)) {
                    draftFavorites = draftFavorites.filter(
                        item => item !== name
                    );
                } else {
                    draftFavorites.push(name);
                }

                updateFavoriteChoices();
            });
        });

    $("saveFavoritesBtn").addEventListener("click", () => {
        const updated = {
            ...profile,
            favorites: [...draftFavorites]
        };

        if (saveProfile(updated)) {
            closeModal();
            showToast("Favorite workouts updated!");
        }
    });

    // CHANGE AVATAR

    $("changeAvatarBtn").addEventListener("click", () => {
        $("avatarInput").click();
    });

    $("avatarInput").addEventListener("change", (event) => {
        const file = event.target.files[0];

        if (!file) return;

        if (!file.type.startsWith("image/")) {
            showToast("Please choose an image.");
            event.target.value = "";
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            showToast("Please choose an image under 2 MB.");
            event.target.value = "";
            return;
        }

        const reader = new FileReader();

        reader.onload = () => {
            try {
                localStorage.setItem(
                    AVATAR_KEY,
                    reader.result
                );

                renderAvatar();
                showToast("Profile picture updated!");
            } catch (error) {
                console.error(error);
                showToast("Unable to save this image.");
            }
        };

        reader.readAsDataURL(file);
        event.target.value = "";
    });

    // WORKOUT HISTORY

    function loadWorkoutHistory() {
        try {
            const data = JSON.parse(
                localStorage.getItem(HISTORY_KEY) || "[]"
            );

            if (!Array.isArray(data)) return [];

            return data.filter(item =>
                item &&
                typeof item.date === "string" &&
                /^\d{4}-\d{2}-\d{2}$/.test(item.date)
            );
        } catch (error) {
            return [];
        }
    }

    function dateKey(date) {
        const year = date.getFullYear();

        const month = String(
            date.getMonth() + 1
        ).padStart(2, "0");

        const day = String(
            date.getDate()
        ).padStart(2, "0");

        return `${year}-${month}-${day}`;
    }

    // ACHIEVEMENTS AND STREAK

    function renderWorkoutStats() {
        const history = loadWorkoutHistory();

        const dates = new Set(
            history.map(item => item.date)
        );

        const types = new Set(
            history.map(item => item.type).filter(Boolean)
        );

        const firstUnlocked = history.length >= 1;
        const consistencyUnlocked = dates.size >= 5;
        const explorerUnlocked = types.size >= 3;

        $("firstWorkoutStatus").textContent =
            firstUnlocked ? "Unlocked!" : "Not unlocked yet";

        $("consistencyStatus").textContent =
            consistencyUnlocked ? "Unlocked!" : "Not unlocked yet";

        $("explorerStatus").textContent =
            explorerUnlocked ? "Unlocked!" : "Not unlocked yet";

        $("badgeFirst").textContent =
            firstUnlocked ? "Unlocked" : "Locked";

        $("badgeConsistency").textContent =
            consistencyUnlocked ? "Unlocked" : "Locked";

        $("badgeExplorer").textContent =
            explorerUnlocked ? "Unlocked" : "Locked";

        // Calculate consecutive workout days.

        const cursor = new Date();
        cursor.setHours(12, 0, 0, 0);

        if (!dates.has(dateKey(cursor))) {
            cursor.setDate(cursor.getDate() - 1);
        }

        let streak = 0;

        while (dates.has(dateKey(cursor))) {
            streak++;
            cursor.setDate(cursor.getDate() - 1);
        }

        $("streakCount").textContent = streak;

        $("streakMessage").textContent =
            streak > 0
                ? "Keep showing up at your own pace!"
                : "Your next workout is a fresh start!";

        // Show activity for the current week.

        const monday = new Date();
        monday.setHours(12, 0, 0, 0);

        monday.setDate(
            monday.getDate() - ((monday.getDay() + 6) % 7)
        );

        $("streakDays").querySelectorAll("b")
            .forEach((cell, index) => {

                const day = new Date(monday);
                day.setDate(monday.getDate() + index);

                const completed = dates.has(dateKey(day));

                cell.classList.toggle(
                    "completed",
                    completed
                );

                cell.textContent = completed ? "✓" : "·";
            });
    }

    // VIEW BADGES

    $("viewBadgesBtn").addEventListener("click", () => {
        renderWorkoutStats();
        openModal("badgesModal");
    });

    // INITIAL DISPLAY

    renderProfile();
    renderWorkoutStats();

    // Refresh stats when returning to the page.
    window.addEventListener("pageshow", () => {
        renderWorkoutStats();
    });

});
