"use strict";

document.addEventListener("DOMContentLoaded", () => {

    const $ = (id) => document.getElementById(id);

    let profile = JSON.parse($("profileData").textContent);
    let draftFavorites = [];
    let activeModal = null;
    let previousFocus = null;
    let toastTimeout;
    let saving = false;
    let loadingProgress = false;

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

    async function saveProfile(change, button) {
        if (saving) return false;

        saving = true;
        button.disabled = true;
        try {
            const headers = {
                Accept: "application/json",
                "X-CSRF-Token": document.querySelector('meta[name="profile-csrf"]').content
            };
            if (change instanceof FormData) {
                headers["X-Profile-Action"] = "avatar";
            } else {
                headers["Content-Type"] = "application/json";
            }

            const response = await fetch("profile.php", {
                method: "POST",
                headers,
                body: change instanceof FormData ? change : JSON.stringify(change)
            });
            if (response.redirected) {
                window.location.assign(response.url);
                return false;
            }
            const result = await response.json();
            if (!response.ok) {
                throw new Error(result.error || "Unable to save changes.");
            }
            profile = result.profile;
            renderProfile();
            return true;
        } catch (error) {
            showToast(error instanceof SyntaxError ? "Unable to save changes." : error.message);
            return false;
        } finally {
            saving = false;
            button.disabled = false;
        }
    }

    function setProfileOption(id, value) {
        const select = $(id);
        const temporary = select.querySelector("[data-current-value]");
        if (temporary) temporary.remove();
        if (value && ![...select.options].some(option => option.value === value)) {
            const option = new Option(value, value);
            option.dataset.currentValue = "";
            select.add(option);
        }
        select.value = value;
    }

    // AVATAR

    function renderAvatar() {
        const savedAvatar = profile.avatar;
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
        $("sidebarName").textContent = name;
        $("displayEmail").textContent =
            profile.email || "No email added";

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
        if (!activeModal || saving) return;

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

    function updateEmailPasswordField() {
        const changed = $("email").value.trim().toLowerCase() !== profile.email.toLowerCase();
        $("emailPasswordField").hidden = !changed;
        $("emailCurrentPassword").required = changed;
        if (!changed) $("emailCurrentPassword").value = "";
    }

    $("email").addEventListener("input", updateEmailPasswordField);

    $("editInfoBtn").addEventListener("click", () => {
        $("fullName").value = profile.fullName;
        $("email").value = profile.email;
        updateEmailPasswordField();
        $("age").value = profile.age;
        setProfileOption("fitnessLevel", profile.fitnessLevel);

        openModal("personalModal");
    });

    $("personalForm").addEventListener("submit", async event => {
        event.preventDefault();

        const change = {
            action: "personal",
            fullName: $("fullName").value.trim(),
            email: $("email").value.trim(),
            currentPassword: $("emailCurrentPassword").value,
            age: $("age").value === "" ? null : Number($("age").value),
            fitnessLevel: $("fitnessLevel").value
        };

        if (await saveProfile(change, event.submitter || event.target.querySelector('[type="submit"]'))) {
            $("emailCurrentPassword").value = "";
            closeModal();
            showToast("Profile changes saved.");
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

        setProfileOption("fitnessGoal", profile.fitnessGoal);
        setProfileOption("favoriteActivity", profile.favoriteActivity);

        openModal("preferencesModal");
    });

    $("preferencesForm").addEventListener("submit", async event => {
        event.preventDefault();

        const location = document.querySelector('input[name="trainingLocation"]:checked');
        const change = {
            action: "preferences",
            trainingLocation: location?.value ?? profile.trainingLocation,
            fitnessGoal: $("fitnessGoal").value,
            favoriteActivity: $("favoriteActivity").value
        };

        if (await saveProfile(change, event.submitter || event.target.querySelector('[type="submit"]'))) {
            closeModal();
            showToast("Workout preferences saved.");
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

    const favoriteChoiceGrid = $("favoriteChoiceGrid");
    const defaultFavoriteChoices = new Set(
        [...favoriteChoiceGrid.querySelectorAll("[data-favorite]")].map(button => button.dataset.favorite)
    );
    let previousFavorites = [];

    $("manageFavoritesBtn").addEventListener("click", () => {
        previousFavorites = [...profile.favorites];
        draftFavorites = [...previousFavorites];
        favoriteChoiceGrid.querySelectorAll("[data-saved-favorite]").forEach(button => button.remove());
        for (const name of draftFavorites) {
            if (defaultFavoriteChoices.has(name)) continue;
            const button = document.createElement("button");
            button.type = "button";
            button.className = "favorite-choice";
            button.dataset.favorite = name;
            button.dataset.savedFavorite = "";
            const title = document.createElement("strong");
            title.textContent = name;
            const heart = document.createElement("span");
            heart.className = "heart";
            heart.setAttribute("aria-hidden", "true");
            button.append(title, heart);
            favoriteChoiceGrid.append(button);
        }
        updateFavoriteChoices();
        openModal("favoritesModal");
    });

    favoriteChoiceGrid.addEventListener("click", event => {
        const button = event.target.closest(".favorite-choice");
        if (!button) return;
        const name = button.dataset.favorite;
        if (draftFavorites.includes(name)) {
            draftFavorites = draftFavorites.filter(item => item !== name);
        } else {
            draftFavorites.push(name);
        }
        updateFavoriteChoices();
    });

    $("saveFavoritesBtn").addEventListener("click", async event => {
        const change = { action: "favorites", favorites: draftFavorites, previousFavorites };
        if (await saveProfile(change, event.currentTarget)) {
            closeModal();
            showToast("Favorite workouts updated!");
        }
    });

    // CHANGE AVATAR

    $("changeAvatarBtn").addEventListener("click", () => {
        $("avatarInput").click();
    });

    $("avatarInput").addEventListener("change", async event => {
        const file = event.target.files[0];
        event.target.value = "";
        if (!file) return;
        if (file.size > 2 * 1024 * 1024) {
            showToast("Please choose an image under 2 MB.");
            return;
        }

        const upload = new FormData();
        upload.append("avatar", file);
        if (await saveProfile(upload, $("changeAvatarBtn"))) {
            showToast("Profile picture saved.");
        }
    });

    async function refreshProgress() {
        if (loadingProgress) return;
        loadingProgress = true;
        try {
            const response = await fetch("progress.php?progress_data=1", {
                cache: "no-store",
                headers: { Accept: "application/json" }
            });
            if (response.redirected) {
                window.location.assign(response.url);
                return;
            }
            if (!response.ok) throw new Error("Progress temporarily unavailable.");
            renderWorkoutStats(await response.json());
        } catch {
            for (const id of ["firstWorkoutStatus", "consistencyStatus", "explorerStatus",
                "badgeFirst", "badgeConsistency", "badgeExplorer"]) {
                $(id).textContent = "Unavailable";
            }
            $("streakCount").textContent = "—";
            $("streakMessage").textContent = "Workout progress is temporarily unavailable.";
        } finally {
            loadingProgress = false;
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

    function renderWorkoutStats(data) {
        const dates = new Set(data.workouts.filter(workout => workout.logged).map(workout => workout.date));
        const badges = [
            ["First Workout", "firstWorkoutStatus", "badgeFirst"],
            ["Consistency Star", "consistencyStatus", "badgeConsistency"],
            ["Workout Explorer", "explorerStatus", "badgeExplorer"]
        ];

        for (const [title, summary, badge] of badges) {
            const unlocked = data.achievements.some(item => item.title === title && item.unlocked);
            $(summary).textContent = unlocked ? "Unlocked!" : "Not unlocked yet";
            $(badge).textContent = unlocked ? "Unlocked" : "Locked";
        }

        // Calculate consecutive workout days.

        const cursor = new Date(data.today + "T12:00:00");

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

        const monday = new Date(data.weekStart + "T12:00:00");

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
        openModal("badgesModal");
        refreshProgress();
    });

    renderProfile();
    refreshProgress();
    window.addEventListener("pageshow", event => {
        if (event.persisted) refreshProgress();
    });
});
