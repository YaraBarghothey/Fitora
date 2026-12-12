"use strict";

for (const button of document.querySelectorAll(".toggle-password[data-target]")) {
    const field = document.getElementById(button.dataset.target);
    if (!field) continue;
    button.addEventListener("click", () => {
        const visible = field.type === "password";
        field.type = visible ? "text" : "password";
        button.setAttribute("aria-pressed", String(visible));
        button.setAttribute("aria-label", visible ? "Hide password" : "Show password");
    });
}
