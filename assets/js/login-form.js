"use strict";

const loginPasswordToggle = document.querySelector("#loginForm .toggle-password");
const loginPassword = document.querySelector("#loginForm #password");
if (loginPasswordToggle && loginPassword) {
    loginPasswordToggle.addEventListener("click", () => {
        const visible = loginPassword.type === "password";
        loginPassword.type = visible ? "text" : "password";
        loginPasswordToggle.setAttribute("aria-pressed", String(visible));
        loginPasswordToggle.setAttribute("aria-label", visible ? "Hide password" : "Show password");
    });
}
