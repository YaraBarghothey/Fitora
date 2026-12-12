"use strict";

const dashboardNotificationButton = document.getElementById("notifyBtn");
const dashboardNotificationPanel = document.getElementById("dashboardNotifications");
if (dashboardNotificationButton && dashboardNotificationPanel) {
    const count = document.getElementById("dashboardNotificationCount");
    const entries = document.getElementById("dashboardNotificationEntries");
    const widget = dashboardNotificationButton.closest(".dashboard-notification-widget");
    let refreshing = false;
    let displayed = "";

    async function refreshDashboardNotifications() {
        if (refreshing || document.hidden) return;
        refreshing = true;
        try {
            const response = await fetch("community.php?notifications=1", {
                cache: "no-store",
                headers: {Accept: "application/json"}
            });
            if (response.redirected || !response.ok) throw new Error("Notifications unavailable");
            const items = await response.json();
            if (!Array.isArray(items)) throw new Error("Invalid notifications");
            const unread = items.reduce((total, item) => total + Number(item.unread), 0);
            count.textContent = unread ? String(unread) : "";
            count.hidden = !unread;
            const snapshot = JSON.stringify(items);
            if (snapshot === displayed || entries.contains(document.activeElement)) return;
            displayed = snapshot;
            if (!items.length) {
                entries.textContent = "No new messages.";
                return;
            }
            entries.replaceChildren(...items.map(item => {
                const link = document.createElement("a");
                link.href = "community.php?chat=1&friend=" + encodeURIComponent(item.user_id);
                link.dir = "auto";
                link.textContent = item.full_name + " · " + item.unread + " unread";
                return link;
            }));
        } catch {
            if (!displayed) entries.textContent = "Message notifications are temporarily unavailable.";
        } finally {
            refreshing = false;
        }
    }

    function setDashboardNotificationsOpen(open) {
        dashboardNotificationPanel.hidden = !open;
        dashboardNotificationButton.setAttribute("aria-expanded", String(open));
        if (open) refreshDashboardNotifications();
    }

    dashboardNotificationButton.addEventListener("click", event => {
        event.stopImmediatePropagation();
        setDashboardNotificationsOpen(dashboardNotificationPanel.hidden);
    }, {capture: true});
    document.addEventListener("click", event => {
        if (!widget.contains(event.target)) setDashboardNotificationsOpen(false);
    });
    document.addEventListener("keydown", event => {
        if (event.key === "Escape" && !dashboardNotificationPanel.hidden) {
            setDashboardNotificationsOpen(false);
            dashboardNotificationButton.focus();
        }
    });
    document.addEventListener("visibilitychange", refreshDashboardNotifications);
    setInterval(refreshDashboardNotifications, 4000);
    refreshDashboardNotifications();
}
