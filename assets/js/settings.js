"use strict";

document.addEventListener("DOMContentLoaded", () => {

    const $ = (id) => document.getElementById(id);

    const settings = JSON.parse($("settingsData").textContent);
    let activeModal = null;
    let previousFocus = null;
    let toastTimeout;
    let saving = false;
    let accountAction = false;

    async function settingsRequest(action) {
        const response = await fetch("settings.php", {
            method: "POST",
            cache: "no-store",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
                "X-CSRF-Token": document.querySelector('meta[name="settings-csrf"]').content
            },
            body: JSON.stringify(action)
        });
        if (response.redirected) {
            window.location.replace(response.url);
            return null;
        }
        const data = await response.json();
        if (!response.ok) {
            throw new Error(data.error || "Could not complete this action.");
        }
        return data;
    }

    // TOAST

    function showToast(message) {
        const toast = $("toast");

        toast.textContent = message;
        toast.classList.add("show");

        clearTimeout(toastTimeout);

        toastTimeout = setTimeout(() => {
            toast.classList.remove("show");
        }, 2700);
    }

    const switches = Object.keys(settings).map(id => $(id));
    switches.forEach(input => {
        input.checked = settings[input.id];
        input.addEventListener("change", async () => {
            if (saving || accountAction) {
                input.checked = settings[input.id];
                return;
            }
            const requestedValue = input.checked;
            saving = true;
            switches.forEach(control => { control.disabled = true; });
            try {
                const data = await settingsRequest({ action: "preference", key: input.id, value: requestedValue });
                if (data) {
                    settings[input.id] = data.value;
                    showToast("Settings saved!");
                }
            } catch {
                showToast("Unable to save settings. Try again.");
            } finally {
                input.checked = settings[input.id];
                saving = false;
                switches.forEach(control => { control.disabled = false; });
            }
        });
    });

    // MODALS

    function openModal(id) {
        previousFocus = document.activeElement;
        activeModal = $(id);

        activeModal.hidden = false;
        document.body.style.overflow = "hidden";

        const control = activeModal.querySelector("button, input");

        if (control) control.focus();
    }

    function closeModal() {
        if (!activeModal || accountAction) return;

        activeModal.hidden = true;
        activeModal = null;
        document.body.style.overflow = "";

        if (previousFocus && previousFocus.isConnected) {
            previousFocus.focus();
        }
    }

    document.querySelectorAll("[data-close]").forEach(button => {
        button.addEventListener("click", closeModal);
    });

    document.querySelectorAll(".modal-overlay").forEach(overlay => {
        overlay.addEventListener("click", event => {
            if (event.target === overlay) closeModal();
        });
    });

    document.addEventListener("keydown", event => {
        if (event.key === "Escape") closeModal();

        if (event.key === "Tab" && activeModal) {
            const controls = Array.from(
                activeModal.querySelectorAll(
                    "button:not([disabled]), input:not([disabled])"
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

    // CHANGE PASSWORD

    $("changePasswordBtn").addEventListener("click", () => {
        $("passwordForm").reset();
        ["currentPassword", "newPassword", "confirmPassword"].forEach(id => { $(id).type = "password"; });
        $("passwordMessage").textContent = "";
        openModal("passwordModal");
    });

    $("showPasswords").addEventListener("change", event => {
        const type = event.target.checked ? "text" : "password";

        [
            "currentPassword",
            "newPassword",
            "confirmPassword"
        ].forEach(id => {
            $(id).type = type;
        });
    });

    $("passwordForm").addEventListener("submit", async event => {
        event.preventDefault();
        if (accountAction || saving) return;

        const message = $("passwordMessage");
        const payload = {
            action: "password",
            currentPassword: $("currentPassword").value,
            newPassword: $("newPassword").value,
            confirmPassword: $("confirmPassword").value
        };
        if (payload.newPassword !== payload.confirmPassword) {
            message.textContent = "New passwords do not match.";
            return;
        }
        message.textContent = "";
        const button = event.submitter || event.target.querySelector('[type="submit"]');
        accountAction = true;
        button.disabled = true;
        let saved = false;
        try {
            saved = Boolean(await settingsRequest(payload));
        } catch (error) {
            message.textContent = error instanceof SyntaxError ? "Unable to update password." : error.message;
        } finally {
            accountAction = false;
            button.disabled = false;
        }
        if (saved) {
            event.target.reset();
            closeModal();
            showToast("Password updated.");
        }
    });

    $("logoutBtn").addEventListener("click", () => {
        openModal("logoutModal");
    });

    $("confirmLogout").addEventListener("click", async event => {
        if (accountAction || saving) return;
        const button = event.currentTarget;
        accountAction = true;
        button.disabled = true;
        try {
            const data = await settingsRequest({ action: "logout" });
            if (data) window.location.replace(data.redirect);
        } catch {
            showToast("Unable to log out. Try again.");
        } finally {
            accountAction = false;
            button.disabled = false;
        }
    });

    window.addEventListener("pageshow", event => {
        if (event.persisted) window.location.reload();
    });
});
