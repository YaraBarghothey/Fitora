(() => {
    "use strict";

    const root = document.documentElement;
    const storageKey = "fitlife.appearance";
    const preference = window.matchMedia("(prefers-color-scheme: dark)");
    const file = location.pathname.split("/").pop().replace(/\.php$/i, "");
    root.dataset.fitlifePage = ["login", "signup"].includes(file) ? "auth" : file || "index";

    function savedTheme() {
        try {
            return localStorage.getItem(storageKey);
        } catch {
            return null;
        }
    }

    let selected = savedTheme();
    let toggle;
    let icon;

    function applyTheme() {
        const theme = ["light", "dark"].includes(selected) ? selected : preference.matches ? "dark" : "light";
        const changed = root.dataset.theme !== theme;
        root.dataset.theme = theme;
        if (toggle) {
            const dark = theme === "dark";
            icon.textContent = dark ? "☾" : "☀︎";
            toggle.setAttribute("aria-pressed", String(dark));
            toggle.title = dark ? "Switch to light mode" : "Switch to dark mode";
        }
        if (changed) window.dispatchEvent(new Event("fitlife:themechange"));
    }

    applyTheme();
    preference.addEventListener("change", applyTheme);
    window.addEventListener("pageshow", event => {
        if (event.persisted) {
            selected = savedTheme() ?? selected;
            applyTheme();
        }
    });
    window.addEventListener("storage", event => {
        if (event.key === storageKey || event.key === null) {
            selected = savedTheme();
            applyTheme();
        }
    });

    document.addEventListener("DOMContentLoaded", () => {
        toggle = document.createElement("button");
        toggle.type = "button";
        toggle.className = "fitlife-theme-toggle";
        toggle.setAttribute("aria-label", "Dark mode");
        icon = document.createElement("span");
        icon.setAttribute("aria-hidden", "true");
        toggle.append(icon);
        const actions = [...document.querySelectorAll(".community-header-actions, .header-actions, .auth-header")]
            .find(element => element.getClientRects().length > 0);
        if (actions) {
            actions.append(toggle);
        } else {
            const toolbar = document.createElement("div");
            toolbar.className = "fitlife-theme-toolbar";
            toolbar.append(toggle);
            (document.querySelector("main, .workouts-content") || document.body).prepend(toolbar);
        }
        toggle.addEventListener("click", () => {
            selected = root.dataset.theme === "dark" ? "light" : "dark";
            try {
                localStorage.setItem(storageKey, selected);
            } catch {
                // The page keeps its selected theme when storage is unavailable.
            }
            applyTheme();
        });
        applyTheme();
    }, {once: true});
})();
