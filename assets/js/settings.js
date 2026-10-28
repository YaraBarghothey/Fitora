
document.addEventListener("DOMContentLoaded", () => {

    const $ = (id) => document.getElementById(id);

    const SETTINGS_KEY = "fitlifeSettings";
    const PROFILE_KEY = "fitlifeProfile";
    const AVATAR_KEY = "fitlifeAvatar";

    const defaults = {
        privateProfile: true,
        showAchievements: true,
        workoutReminders: false,
        progressUpdates: true
    };

    let settings = { ...defaults };
    let activeModal = null;
    let previousFocus = null;
    let toastTimeout;

    // LOAD SETTINGS

    try {
        const saved = JSON.parse(
            localStorage.getItem(SETTINGS_KEY) || "null"
        );

        if (saved && typeof saved === "object") {
            settings = { ...defaults, ...saved };
        }
    } catch (error) {
        console.warn("Could not load settings:", error);
    }

    // LOAD SIDEBAR PROFILE

    try {
        const profile = JSON.parse(
            localStorage.getItem(PROFILE_KEY) || "null"
        );

        if (profile && profile.fullName) {
            $("sidebarName").textContent = profile.fullName;

            const words = profile.fullName.trim().split(/\s+/);

            const initials = words.length > 1
                ? (words[0][0] + words[words.length - 1][0]).toUpperCase()
                : words[0].slice(0, 2).toUpperCase();

            $("sidebarAvatar").textContent = initials;
        }

        const avatar = localStorage.getItem(AVATAR_KEY);

        if (avatar) {
            const img = document.createElement("img");
            img.src = avatar;
            img.alt = "Profile picture";
            $("sidebarAvatar").replaceChildren(img);
        }

    } catch (error) {
        console.warn("Could not load profile:", error);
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

    // SAVE SETTINGS

    function saveSettings() {
        try {
            localStorage.setItem(
                SETTINGS_KEY,
                JSON.stringify(settings)
            );

            showToast("Settings saved!");
        } catch (error) {
            showToast("Unable to save settings.");
        }
    }

    // SWITCHES

    [
        "privateProfile",
        "showAchievements",
        "workoutReminders",
        "progressUpdates"
    ].forEach((id) => {

        const input = $(id);
        input.checked = settings[id];

        input.addEventListener("change", () => {
            settings[id] = input.checked;
            saveSettings();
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
        if (!activeModal) return;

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

    $("passwordForm").addEventListener("submit", event => {
        event.preventDefault();

        const current = $("currentPassword").value;
        const next = $("newPassword").value;
        const confirm = $("confirmPassword").value;

        const message = $("passwordMessage");

        if (next.length < 8) {
            message.textContent =
                "Password must contain at least 8 characters.";
            return;
        }

        if (next !== confirm) {
            message.textContent =
                "New passwords do not match.";
            return;
        }

        if (current === next) {
            message.textContent =
                "Choose a password different from your current one.";
            return;
        }

        // A real password change requires server-side
        // verification and secure storage.
        // Never store passwords in localStorage.

        message.textContent =
            "Password change needs to be connected to your PHP login system.";
    });

    // LOG OUT

    $("logoutBtn").addEventListener("click", () => {
        openModal("logoutModal");
    });

    $("confirmLogout").addEventListener("click", () => {

        // This is a frontend demo.
        // A real PHP session must be destroyed on the server.

        closeModal();
        window.location.href = "index.html";
    });

});
