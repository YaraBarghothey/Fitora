(() => {
    "use strict";

    const grid = document.getElementById("workoutGrid");
    const form = document.getElementById("favoriteWorkoutForm");
    const status = document.getElementById("favoriteWorkoutStatus");
    const token = document.querySelector('meta[name="favorite-workout-csrf"]')?.content;
    if ((!grid && !form) || !status || !token) return;

    const input = document.getElementById("favoriteWorkoutInput");
    const list = document.getElementById("favoriteWorkoutList");
    const empty = document.getElementById("favoriteWorkoutEmpty");
    const suggestions = document.getElementById("favoriteWorkoutSuggestions");
    let favorites = [];
    let busy = false;
    let loaded = false;

    const sameName = (left, right) => left.toLowerCase() === right.toLowerCase();

    function refreshButtons() {
        if (grid) {
            for (const card of grid.querySelectorAll(".workout-card")) {
                const name = card.querySelector("[data-workout-name], h3, h2")?.textContent.trim();
                if (!name) continue;

                let button = card.querySelector(".favorite-workout-button");
                if (!button) {
                    button = document.createElement("button");
                    button.type = "button";
                    button.className = "favorite-workout-button";
                    card.append(button);
                }
                const selected = favorites.some(item => sameName(name, item));
                const label = selected ? "♥ Favorite Workout" : "♡ Favorite Workout";
                button.dataset.workoutName = name;
                button.setAttribute("aria-pressed", String(selected));
                button.setAttribute("aria-label", "Favorite Workout: " + name);
                button.disabled = busy || !loaded;
                if (button.textContent !== label) button.textContent = label;
            }
        }

        if (form) {
            list.querySelectorAll("button").forEach(button => { button.disabled = busy || !loaded; });
            form.querySelector('button[type="submit"]').disabled = busy || !loaded;
            input.disabled = busy || !loaded;
        }
    }

    function renderList() {
        if (!list) return;
        empty.hidden = favorites.length > 0;
        list.replaceChildren(...favorites.map(name => {
            const row = document.createElement("li");
            const title = document.createElement("span");
            title.dir = "auto";
            title.textContent = name;
            const remove = document.createElement("button");
            remove.type = "button";
            remove.textContent = "Remove";
            remove.dataset.removeFavorite = name;
            remove.setAttribute("aria-label", "Remove " + name);
            row.append(title, remove);
            return row;
        }));
    }

    async function update(name, action = "add") {
        if (busy) return;
        busy = true;
        refreshButtons();
        try {
            const url = form && name === undefined ? "workout_favorite.php?history=1" : "workout_favorite.php";
            const options = {cache: "no-store", headers: {Accept: "application/json"}};
            if (name !== undefined) {
                options.method = "POST";
                options.headers["Content-Type"] = "application/json";
                options.headers["X-Favorite-CSRF"] = token;
                options.body = JSON.stringify({name, action});
            }

            const response = await fetch(url, options);
            const data = response.headers.get("Content-Type")?.includes("application/json")
                ? await response.json()
                : {};
            if (!response.ok || !Array.isArray(data.favorites)) {
                throw new Error(data.error || "Could not load Favorite Workout. Please reload and try again.");
            }

            loaded = true;
            favorites = data.favorites;
            if (input && name !== undefined && action === "add") input.value = "";
            renderList();
            if (Array.isArray(data.suggestions)) {
                suggestions.replaceChildren(...data.suggestions.map(suggestion => {
                    const option = document.createElement("option");
                    option.value = suggestion;
                    return option;
                }));
            }

            status.textContent = name === undefined ? "" : action === "add"
                ? "Favorite workout added." : "Favorite workout removed.";
        } catch (error) {
            status.textContent = error.message || "Could not save Favorite Workout.";
        } finally {
            busy = false;
            refreshButtons();
        }
    }

    if (grid) {
        grid.addEventListener("click", event => {
            const button = event.target.closest(".favorite-workout-button");
            if (!button || button.disabled) return;
            event.preventDefault();
            event.stopPropagation();
            const name = button.dataset.workoutName;
            update(name, favorites.some(item => sameName(name, item)) ? "remove" : "add");
        }, {capture: true});
        new MutationObserver(refreshButtons).observe(grid, {childList: true, subtree: true});
    }

    if (form) {
        form.addEventListener("submit", event => {
            event.preventDefault();
            const name = input.value.trim();
            if (name) update(name);
        });
        list.addEventListener("click", event => {
            const remove = event.target.closest("[data-remove-favorite]");
            if (remove) update(remove.dataset.removeFavorite, "remove");
        });
    }

    window.addEventListener("pageshow", event => {
        if (event.persisted) update();
    });
    update();
})();
