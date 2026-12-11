
// =========================
// SHOW / HIDE PASSWORD
// =========================

const toggleButtons =
    document.querySelectorAll(".toggle-password");

toggleButtons.forEach(button => {

    button.addEventListener("click", () => {

        const input = document.getElementById(
            button.dataset.target
        );

        const isHidden = input.type === "password";

        input.type = isHidden
            ? "text"
            : "password";

        button.classList.toggle(
            "visible",
            isHidden
        );

        button.setAttribute(
            "aria-label",
            isHidden
                ? "Hide password"
                : "Show password"
        );

        button.setAttribute(
            "aria-pressed",
            String(isHidden)
        );

    });

});


// =========================
// FORM VALIDATION
// =========================

const authForm =
    document.getElementById("authForm");

const message =
    document.getElementById("jsMessage");

if (authForm) {

    authForm.addEventListener("submit", event => {

        const password =
            document.getElementById("password");

        const confirmPassword =
            document.getElementById("confirmPassword");

        message.textContent = "";

        // Sign Up Validation

        if (confirmPassword) {

            const passwordBytes =
                new TextEncoder().encode(
                    password.value
                ).length;

            if (
                passwordBytes < 8 ||
                passwordBytes > 72
            ) {

                event.preventDefault();

                message.textContent =
                    "Password must be 8 to 72 bytes long.";

                return;

            }

            if (
                password.value !==
                confirmPassword.value
            ) {

                event.preventDefault();

                message.textContent =
                    "Passwords do not match.";

                return;

            }

        }

        // Valid data will be sent to PHP.

    });

    authForm.addEventListener("input", () => {

        message.textContent = "";

    });

}
