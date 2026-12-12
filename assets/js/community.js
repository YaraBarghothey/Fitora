"use strict";

const addStory = document.getElementById("add-story");
if (addStory) {
    addStory.addEventListener("click", () => {
        document.getElementById("story-editor").open = true;
    });
}

const list = document.getElementById("message-list");
if (list && list.dataset.live === "1") {
    const status = document.getElementById("chat-status");
    let lastMessageId = Number(list.querySelector("[data-message-id]:last-child")?.dataset.messageId || 0);
    const partnerAvatar = document.querySelector(".chat-partner-avatar");
    let polling = false;
    let available = true;
    list.scrollTop = list.scrollHeight;

    async function pollMessages() {
        if (!available || polling || document.hidden) return;
        polling = true;
        try {
            const url = new URL("community.php", location.href);
            url.search = new URLSearchParams({poll: "1", friend: list.dataset.friend, after: lastMessageId});
            const response = await fetch(url, {cache: "no-store", headers: {Accept: "application/json"}});
            if (response.redirected || response.status === 404) {
                available = false;
                status.textContent = "This chat is no longer available. Return to your friends list.";
                document.querySelector(".message-form")?.setAttribute("hidden", "");
                return;
            }
            if (!response.ok) throw new Error("Request failed");
            const {messages} = await response.json();
            const nearBottom = list.scrollHeight - list.scrollTop - list.clientHeight < 120;
            if (messages.length) document.getElementById("empty-chat")?.remove();
            for (const message of messages) {
                const bubble = document.createElement("div");
                const mine = String(message.sender_id) === list.dataset.viewer;
                const row = document.createElement("div");
                row.className = mine ? "message-row mine" : "message-row";
                row.dataset.messageId = message.message_id;
                if (!mine && partnerAvatar) {
                    const avatar = partnerAvatar.cloneNode(true);
                    avatar.classList.remove("chat-partner-avatar");
                    row.append(avatar);
                }
                bubble.className = mine ? "message mine" : "message";
                if (Number(message.story_reply)) {
                    const preview = document.createElement("div");
                    preview.className = "story-reply-preview";
                    const label = document.createElement("strong");
                    label.textContent = "Story reply";
                    preview.append(label);
                    if (message.story_id && Number(message.story_has_image)) {
                        const image = document.createElement("img");
                        image.src = "community.php?story_image=" + encodeURIComponent(message.story_id);
                        image.alt = "Story photo";
                        image.loading = "lazy";
                        preview.append(image);
                    }
                    const caption = message.story_id ? message.story_body : "Story expired or unavailable.";
                    if (caption) {
                        const detail = document.createElement("span");
                        detail.dir = "auto";
                        detail.textContent = caption;
                        preview.append(detail);
                    }
                    bubble.append(preview);
                }
                const text = document.createElement("p");
                text.dir = "auto";
                text.textContent = message.body;
                const time = document.createElement("time");
                time.textContent = message.created_at.slice(11, 16);
                bubble.append(text, time);
                row.append(bubble);
                list.append(row);
                lastMessageId = Number(message.message_id);
            }
            if (nearBottom) list.scrollTop = list.scrollHeight;
            status.textContent = "";
        } catch {
            status.textContent = "Could not refresh messages. Retrying…";
        } finally {
            polling = false;
        }
    }

    setInterval(pollMessages, 4000);
    document.addEventListener("visibilitychange", pollMessages);
}

const storyViewer = document.getElementById("story-view");
if (storyViewer && typeof storyViewer.showModal === "function") {
    storyViewer.removeAttribute("open");
    storyViewer.showModal();
    storyViewer.addEventListener("cancel", event => {
        event.preventDefault();
        location.assign("community.php");
    });
    storyViewer.addEventListener("keydown", event => {
        if (event.target.matches("input, textarea, [contenteditable]")) return;
        const direction = {ArrowLeft: "previous", ArrowRight: "next"}[event.key];
        const destination = direction && storyViewer.querySelector("[data-story-" + direction + "]");
        if (destination) {
            event.preventDefault();
            location.assign(destination.href);
        }
    });
}

function readPhoto(url) {
    return new Promise((resolve, reject) => {
        const image = new Image();
        image.onload = () => resolve(image);
        image.onerror = () => reject(new Error("Choose a JPG, PNG or WebP photo."));
        image.src = url;
    });
}

async function preparePhoto(file, url) {
    const image = await readPhoto(url);
    const longestSide = Math.max(image.naturalWidth, image.naturalHeight);
    const scale = Math.min(1, 1600 / longestSide);
    const canvas = document.createElement("canvas");
    canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
    canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
    const context = canvas.getContext("2d");
    if (!context) throw new Error("This browser could not prepare the photo.");
    context.fillStyle = "#fff8ee";
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.drawImage(image, 0, 0, canvas.width, canvas.height);
    const blob = await new Promise(resolve => canvas.toBlob(resolve, "image/jpeg", 0.84));
    if (!blob || blob.size > 2 * 1024 * 1024) throw new Error("Choose a smaller photo.");
    return new File([blob], file.name.replace(/\.[^.]+$/, "") + ".jpg", {type: "image/jpeg"});
}

for (const input of document.querySelectorAll('input[type="file"][name="photo"]')) {
    const form = input.form;
    const preview = form.querySelector(".upload-preview");
    const previewImage = preview.querySelector("img");
    const status = form.querySelector(".upload-status");
    const normalize = document.querySelector(".community-main").dataset.photoNormalize === "1";
    let imageUrl;
    let prepared;

    function updatePreview() {
        if (imageUrl) URL.revokeObjectURL(imageUrl);
        const file = input.files[0];
        imageUrl = file ? URL.createObjectURL(file) : null;
        if (imageUrl) previewImage.src = imageUrl;
        else previewImage.removeAttribute("src");
        preview.hidden = !imageUrl;
        status.textContent = "";
        prepared = null;
    }

    input.addEventListener("change", updatePreview);
    preview.querySelector(".remove-photo").addEventListener("click", () => {
        input.value = "";
        updatePreview();
        input.focus();
    });
    form.addEventListener("submit", async event => {
        const file = input.files[0];
        if (!file || file === prepared || (!normalize && file.size <= 2 * 1024 * 1024)) return;
        event.preventDefault();
        const submit = event.submitter;
        if (submit?.disabled) return;
        if (submit) submit.disabled = true;
        input.disabled = true;
        preview.querySelector(".remove-photo").disabled = true;
        status.textContent = "Preparing your photo…";
        let ready = false;
        try {
            const attachment = await preparePhoto(file, imageUrl);
            const transfer = new DataTransfer();
            transfer.items.add(attachment);
            input.files = transfer.files;
            prepared = input.files[0];
            ready = true;
        } catch (error) {
            status.textContent = error.message || "The photo could not be prepared.";
        } finally {
            if (submit) submit.disabled = false;
            input.disabled = false;
            preview.querySelector(".remove-photo").disabled = false;
        }
        if (ready) form.requestSubmit(submit);
    });
}

const notificationPanel = document.getElementById("notification-panel");
if (notificationPanel) {
    const count = document.getElementById("notification-count");
    const chatBadge = document.querySelector('a.chat-launch strong');
    const notifications = notificationPanel.closest("details");
    let refreshing = false;

    async function refreshNotifications() {
        if (refreshing || document.hidden) return;
        refreshing = true;
        try {
            const response = await fetch("community.php?notifications=1", {
                cache: "no-store",
                headers: {Accept: "application/json"}
            });
            if (response.redirected || !response.ok) return;
            const items = await response.json();
            const unread = String(items.reduce((total, item) => total + Number(item.unread), 0));
            if (count.textContent !== unread) count.textContent = unread;
            count.hidden = unread === "0";
            if (chatBadge) {
                chatBadge.textContent = unread;
                chatBadge.hidden = count.hidden;
            }
            if (notificationPanel.contains(document.activeElement)) return;
            const links = items.map(item => {
                const link = document.createElement("a");
                link.href = "community.php?chat=1&friend=" + encodeURIComponent(item.user_id);
                link.dir = "auto";
                link.textContent = item.full_name + " · " + item.unread + " unread";
                return link;
            });
            if (!links.length) {
                const empty = document.createElement("p");
                empty.textContent = "No new messages.";
                links.push(empty);
            }
            notificationPanel.replaceChildren(...links);
        } catch {
            // Keep the last successful notification list until the next refresh.
        } finally {
            refreshing = false;
        }
    }

    notifications.addEventListener("toggle", () => {
        if (notifications.open) refreshNotifications();
    });
    document.addEventListener("visibilitychange", refreshNotifications);
    setInterval(refreshNotifications, 4000);
}
