<?php
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/community_data.php';

$viewer = (int) $_SESSION['user_id'];
$_SESSION['community_csrf'] = $_SESSION['community_csrf'] ?? bin2hex(random_bytes(32));
$csrf = $_SESSION['community_csrf'];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$imageRequest = isset($_GET['image']) || isset($_GET['story_image']) || isset($_GET['avatar']);
$chat = ($_GET['chat'] ?? '') === '1';
$poll = ($_GET['poll'] ?? '') === '1';
$db = null;

try {
    $db = require __DIR__ . '/../../includes/db.php';
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($method === 'POST') {
        $token = $_POST['csrf'] ?? '';
        if (!is_string($token) || !hash_equals($csrf, $token)) {
            http_response_code(403);
            exit('Reload Community and try again.');
        }
        $action = $_POST['action'] ?? '';
        if ($action === 'mute_chat' || $action === 'unmute_chat') {
            $friendId = communityId($_POST['friend'] ?? null);
            communityFriend($db, $viewer, $friendId, true);
            if ($action === 'mute_chat') {
                communityWrite($db, 'INSERT INTO community_chat_mutes (user_id, friend_id) VALUES (?, ?)
                    ON DUPLICATE KEY UPDATE friend_id = VALUES(friend_id)', [$viewer, $friendId]);
            } else {
                communityWrite($db, 'DELETE FROM community_chat_mutes WHERE user_id = ? AND friend_id = ?', [$viewer, $friendId]);
            }
            $db->commit();
            $_SESSION['community_flash'] = $action === 'mute_chat' ? 'Conversation muted.' : 'Conversation unmuted.';
            header('Location: community.php?chat=1&friend=' . $friendId, true, 303);
            exit;
        }
        if (in_array($action, ['like_story', 'unlike_story', 'reply_story'], true)) {
            $storyId = communityId($_POST['story'] ?? null);
            $recipient = communityStoryInteraction($db, $viewer, $action, $storyId, $_POST);
            $destination = $recipient === null ? '?story=' . $storyId . '#story-view' : '?chat=1&friend=' . $recipient;
            header('Location: community.php' . $destination, true, 303);
            exit;
        }
        $extra = in_array($action, ['message', 'story', 'delete_story', 'report_story'], true);
        $_SESSION['community_flash'] = $extra
                ? communityExtraAction($db, $viewer, $_POST, $_FILES)
                : communityAction($db, $viewer, $_POST, $_FILES);
        if ($action === 'message') {
            header('Location: community.php?chat=1&friend=' . communityId($_POST['friend'] ?? null), true, 303);
            exit;
        }
        $redirectPost = filter_var($_POST['return_post'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        header('Location: community.php' . ($redirectPost ? '?post=' . $redirectPost . '#comments' : ''), true, 303);
        exit;
    }
    if ($method !== 'GET') {
        header('Allow: GET, POST');
        http_response_code(405);
        exit;
    }
    if (isset($_GET['avatar'])) {
        communityAvatarImage($db, $viewer, communityId($_GET['avatar']), ($_GET['friends'] ?? '') === '1');
        exit;
    }
    if (isset($_GET['story_image'])) {
        $stories = communityStories($db, $viewer, communityId($_GET['story_image']), true);
        $image = $stories[0] ?? [];
        $mime = $image['image_mime'] ?? '';
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || empty($image['image_data'])) {
            throw new DomainException('Story unavailable.');
        }
        header('Content-Type: ' . $mime);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        echo $image['image_data'];
        exit;
    }
    if (($_GET['notifications'] ?? '') === '1') {
        session_write_close();
        $notifications = communityChatNotifications(communityChatFriends($db, $viewer));
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: private, no-store');
        echo json_encode($notifications, JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
    if ($poll) {
        $friendId = communityId($_GET['friend'] ?? null);
        $after = ($_GET['after'] ?? '') === '0' ? 0 : communityId($_GET['after'] ?? null);
        session_write_close();
        $messages = communityMessages($db, $viewer, $friendId, $after);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: private, no-store');
        echo json_encode(['messages' => $messages], JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
    if ($imageRequest) {
        communityImage($db, $viewer, communityId($_GET['image']));
        exit;
    }

    $chatFriends = communityChatFriends($db, $viewer);
    $friendId = null;
    $chatPartner = null;
    $messages = [];
    $olderMessage = null;
    $beforeMessage = null;
    if ($chat) {
        $friendId = isset($_GET['friend']) ? communityId($_GET['friend']) : null;
        $beforeMessage = isset($_GET['message_before']) ? communityId($_GET['message_before']) : null;
        if ($friendId !== null) {
            $chatPartner = communityFriend($db, $viewer, $friendId);
            $messages = communityMessages($db, $viewer, $friendId, null, $beforeMessage);
            if ($beforeMessage === null) {
                $chatFriends = communityChatFriends($db, $viewer);
            }
            if (count($messages) === 60) {
                $olderMessage = $messages[0]['message_id'];
            }
        }
    } else {
        $stories = communityStories($db, $viewer);
        $storyId = isset($_GET['story']) ? communityId($_GET['story']) : null;
        $activeStory = $storyId === null ? null : (communityStories($db, $viewer, $storyId)[0] ?? null);
        if ($storyId !== null && !$activeStory) {
            throw new DomainException('This story has expired or is unavailable.');
        }
        $storyGroups = [];
        foreach ($stories as $story) {
            $storyGroups[(int) $story['user_id']][] = $story;
        }
        $storyLikes = [];
        if ($activeStory) {
            $storyAuthor = (int) $activeStory['user_id'];
            $storyGroups[$storyAuthor] = communityStories($db, $viewer, null, false, $storyAuthor) ?: [$activeStory];
            $storyLikes = communityRows($db, 'SELECT COUNT(*) AS total, MAX(user_id = ?) AS liked
                FROM community_story_likes WHERE story_id = ?', [$viewer, $storyId])[0];
        }
        $postId = isset($_GET['post']) ? communityId($_GET['post']) : null;
        $before = isset($_GET['before']) ? communityId($_GET['before']) : null;
        $beforeComment = isset($_GET['comment_before']) ? communityId($_GET['comment_before']) : null;
        $feedSearch = communityText($_GET['q'] ?? '', 100);
        $self = communityRows($db, 'SELECT full_name, avatar FROM users WHERE user_id = ?', [$viewer])[0];

        $visiblePosts = communityUnblocked('p.user_id');
        $visibleLikes = communityUnblocked('l.user_id');
        $visibleComments = communityUnblocked('c.user_id');
        $filter = $postId ? ' AND p.post_id = ?' : ($before ? ' AND p.post_id < ?' : '');
        $params = [$viewer, $viewer, $viewer, $viewer, $viewer, $viewer, $viewer];
        if ($postId || $before) $params[] = $postId ?: $before;
        if (!$postId && $feedSearch !== '') {
            $filter .= ' AND (LOCATE(?, p.body) > 0 OR LOCATE(?, u.full_name) > 0)';
            $params[] = $feedSearch;
            $params[] = $feedSearch;
        }
        $posts = communityRows($db, "SELECT p.post_id, p.user_id, p.body, p.created_at, u.full_name, u.avatar, sp.private_profile,
            p.image_mime IS NOT NULL AS has_image,
            EXISTS(SELECT 1 FROM community_likes own WHERE own.post_id = p.post_id AND own.user_id = ?) AS liked,
            (SELECT COUNT(*) FROM community_likes l WHERE l.post_id = p.post_id AND $visibleLikes) AS likes,
            (SELECT COUNT(*) FROM community_comments c WHERE c.post_id = p.post_id AND $visibleComments) AS comments
            FROM community_posts p JOIN users u ON u.user_id = p.user_id
            LEFT JOIN settings sp ON sp.user_id = u.user_id
            WHERE $visiblePosts $filter ORDER BY p.post_id DESC LIMIT 13", $params);
        if ($postId && $posts === []) {
            throw new DomainException('That post is unavailable.');
        }
        $olderPosts = count($posts) > 12 ? $posts[11]['post_id'] : null;
        $posts = array_slice($posts, 0, 12);

        $comments = [];
        $commentReactions = [];
        $commentReactionsAvailable = true;
        $olderComments = null;
        if ($postId) {
            $commentFilter = $beforeComment ? ' AND c.comment_id < ?' : '';
            $commentParams = [$postId, $viewer, $viewer];
            if ($beforeComment) $commentParams[] = $beforeComment;
            $comments = communityRows($db, "SELECT c.comment_id, c.user_id, c.body, c.created_at, u.full_name
                 FROM community_comments c JOIN users u ON u.user_id = c.user_id
                 WHERE c.post_id = ? AND $visibleComments $commentFilter ORDER BY c.comment_id DESC LIMIT 51", $commentParams);
            $olderComments = count($comments) > 50 ? $comments[49]['comment_id'] : null;
            $comments = array_reverse(array_slice($comments, 0, 50));
            if ($comments) {
                $ids = array_column($comments, 'comment_id');
                $placeholders = implode(', ', array_fill(0, count($ids), '?'));
                $visibleReaction = communityUnblocked('r.user_id');
                try {
                    $rows = communityRows($db, "SELECT r.comment_id, r.reaction, COUNT(*) AS total,
                        MAX(r.user_id = ?) AS mine FROM community_comment_reactions r
                        WHERE r.comment_id IN ($placeholders) AND $visibleReaction GROUP BY r.comment_id, r.reaction",
                            array_merge([$viewer], $ids, [$viewer, $viewer]));
                    foreach ($rows as $row) {
                        $commentReactions[$row['comment_id']][$row['reaction']] = $row;
                    }
                } catch (PDOException $error) {
                    if ((int) ($error->errorInfo[1] ?? 0) !== 1146) {
                        throw $error;
                    }
                    error_log($error->getMessage());
                    $commentReactionsAvailable = false;
                }
            }
        }

        $visibleMembers = communityUnblocked('u.user_id');
        $connections = communityRows($db, "SELECT u.user_id, u.full_name, f.requested_by, f.accepted_at
             FROM community_friendships f JOIN users u ON u.user_id = CASE WHEN f.user_low = ? THEN f.user_high ELSE f.user_low END
             WHERE (f.user_low = ? OR f.user_high = ?) AND $visibleMembers
             ORDER BY f.accepted_at IS NOT NULL, f.created_at DESC",
                [$viewer, $viewer, $viewer, $viewer, $viewer]);
        $blocked = communityRows($db, 'SELECT u.user_id, u.full_name FROM community_blocks b JOIN users u ON u.user_id = b.blocked_id
             WHERE b.blocker_id = ? ORDER BY u.full_name', [$viewer]);

        $search = communityText($_GET['people'] ?? '', 80);
        $members = [];
        if ($search !== '') {
            $members = communityRows($db, "SELECT u.user_id, u.full_name, f.requested_by, f.accepted_at
               FROM users u LEFT JOIN community_friendships f
                 ON f.user_low = LEAST(u.user_id, ?) AND f.user_high = GREATEST(u.user_id, ?)
               WHERE u.user_id <> ? AND LOCATE(?, u.full_name) > 0 AND $visibleMembers
               ORDER BY u.full_name, u.user_id LIMIT 20", [$viewer, $viewer, $viewer, $search, $viewer, $viewer]);
        }

    }

    $notifications = communityChatNotifications($chatFriends);
    $unreadCount = array_sum(array_column($notifications, 'unread'));
    $chatMuted = (bool) (array_column($chatFriends, 'muted', 'user_id')[$friendId] ?? false);

    $flash = $_SESSION['community_flash'] ?? '';
    unset($_SESSION['community_flash']);
} catch (DomainException $error) {
    if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
    if ($method === 'POST') {
        $_SESSION['community_flash'] = $error->getMessage();
        if (in_array($_POST['action'] ?? '', ['message', 'mute_chat', 'unmute_chat'], true)) {
            header('Location: community.php?chat=1', true, 303);
        } else {
            header('Location: community.php', true, 303);
        }
        exit;
    }
    if ($imageRequest || $poll) {
        http_response_code(404);
        exit;
    }
    http_response_code(404);
    exit(communityEscape($error->getMessage()) . ' <a href="community.php">Back to Community</a>');
} catch (PDOException $error) {
    if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
    error_log($error->getMessage());
    http_response_code(503);
    exit('Community is unavailable. Check that community.sql has been imported into the FitLife database.');
}

function communityEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function communityInitial(string $name): string
{
    preg_match('/\A./u', trim($name), $match);
    return strtoupper($match[0] ?? 'F');
}

function communityPhotoField(): void
{
    ?>
    <label class="photo-field">Photo (optional)
        <input name="photo" type="file" accept="image/jpeg,image/png,image/webp">
    </label>
    <div class="upload-preview" hidden><img alt="Selected photo"><button class="remove-photo" type="button">Remove photo</button></div>
    <p class="upload-status" role="status"></p>
    <?php
}

function communityAvatar(array $member, int $viewer, string $style = 'member-avatar', bool $friendContext = false): void
{
    $userId = (int) ($member['user_id'] ?? $viewer);
    $avatar = (string) ($member['avatar'] ?? '');
    $allowed = $userId === $viewer || $friendContext || (isset($member['private_profile']) && (int) $member['private_profile'] === 0);
    $hasPhoto = $allowed && preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|gif|webp)\z/', $avatar)
            && is_file(__DIR__ . '/../../includes/profile_avatars/' . $avatar . '.php');
    ?>
    <span class="<?= communityEscape($style) ?>" aria-hidden="true">
        <?php if ($hasPhoto): ?>
            <img src="community.php?avatar=<?= $userId ?><?= $friendContext ? '&amp;friends=1' : '' ?>&amp;v=<?= communityEscape(rawurlencode($avatar)) ?>" alt="" loading="lazy">
        <?php else: ?>
            <?= communityEscape(communityInitial($member['full_name'])) ?>
        <?php endif; ?>
    </span>
    <?php
}

function communityButton(string $label, string $action, string $csrf, array $data, string $class = '', ?bool $pressed = null): void
{
    ?>
    <form class="inline-action" action="community.php" method="post">
        <input type="hidden" name="action" value="<?= communityEscape($action) ?>">
        <input type="hidden" name="csrf" value="<?= communityEscape($csrf) ?>">
        <?php foreach ($data as $key => $value): ?>
            <input type="hidden" name="<?= communityEscape($key) ?>" value="<?= communityEscape($value) ?>">
        <?php endforeach; ?>
        <button type="submit" class="<?= communityEscape($class) ?>"<?= $pressed === null ? '' : ' aria-pressed="' . ($pressed ? 'true' : 'false') . '"' ?>><?= communityEscape($label) ?></button>
    </form>
    <?php
}

function communityMember(array $member, int $viewer, string $csrf): void
{
    $target = ['member' => $member['user_id']];
    $requester = (int) ($member['requested_by'] ?? 0);
    ?>
    <li class="member">
        <strong dir="auto"><?= communityEscape($member['full_name']) ?></strong>
        <div class="community-actions">
            <?php if (!empty($member['accepted_at'])): ?>
                <span class="muted">Friends</span>
                <?php communityButton('Remove', 'friend_remove', $csrf, $target); ?>
            <?php elseif ($requester === $viewer): ?>
                <span class="muted">Requested</span>
                <?php communityButton('Cancel', 'friend_remove', $csrf, $target); ?>
            <?php elseif ($requester): ?>
                <?php communityButton('Accept', 'friend_accept', $csrf, $target, 'accent'); ?>
                <?php communityButton('Decline', 'friend_remove', $csrf, $target); ?>
            <?php else: ?>
                <?php communityButton('Add friend', 'friend_request', $csrf, $target, 'accent'); ?>
            <?php endif; ?>
            <?php communityButton('Block', 'block', $csrf, $target); ?>
        </div>
    </li>
    <?php
}
?>
<!doctype html>
<html lang="en">
<head>
    <script src="../js/fitlife-appearance.js"></script>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>FitLife | Community</title>
    <link rel="stylesheet" href="../css/community.css?v=chat-avatars">
    <link rel="stylesheet" href="../css/sidebar.css?v=3">
    <script src="../js/community.js?v=chat-avatars" defer></script>
    <link rel="stylesheet" href="../css/fitlife-appearance.css">
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <a href="index.php" class="logo">✦ Fit<span>Life</span></a>
        <div class="small-label">MAIN MENU</div>
        <nav aria-label="Main menu">
            <a class="nav-item" href="index.php">◫ &nbsp; Dashboard</a>
            <a class="nav-item" href="welcome.php">◈ &nbsp; Workouts</a>
            <a class="nav-item" href="schedule.php">▦ &nbsp; Schedule</a>
            <a class="nav-item" href="nutrition.php">♡ &nbsp; Nutrition</a>
            <a class="nav-item" href="progress.php">▥ &nbsp; Progress</a>
            <a class="nav-item active" href="community.php" aria-current="page">✦ &nbsp; Community</a>
        </nav>
        <div class="small-label second">ACCOUNT</div>
        <nav aria-label="Account">
            <a class="nav-item" href="profile.php">♙ &nbsp; Profile</a>
            <a class="nav-item" href="settings.php">⚙ &nbsp; Settings</a>
        </nav>
        <?php require __DIR__ . '/../../includes/sidebar_identity.php'; ?>
    </aside>

    <main class="community-main" data-photo-normalize="<?= function_exists('imagecreatefromstring') ? '0' : '1' ?>">
        <header class="community-header">
            <div>
                <h1>FitLife <span>Community</span></h1>
                <p>Share updates and keep in touch with friends.</p>
            </div>
            <div class="community-header-actions">
                <?php if (!$chat): ?>
                    <a class="community-shortcut" href="#community-people">Friends</a>
                    <?php if (!$postId): ?><a class="community-shortcut" href="#post-composer">New post</a><?php endif; ?>
                <?php endif; ?>
                <details class="chat-notifications">
                    <summary class="chat-launch"><span aria-hidden="true">🔔</span> Notifications
                        <strong id="notification-count" aria-live="polite" aria-label="Unread messages"<?= $unreadCount ? '' : ' hidden' ?>><?= (int) $unreadCount ?></strong>
                    </summary>
                    <div class="notification-panel" id="notification-panel">
                        <?php if (!$notifications): ?><p>No new messages.</p><?php endif; ?>
                        <?php foreach ($notifications as $notification): ?>
                            <a href="community.php?chat=1&amp;friend=<?= (int) $notification['user_id'] ?>" dir="auto"><?= communityEscape($notification['full_name']) ?> · <?= (int) $notification['unread'] ?> unread</a>
                        <?php endforeach; ?>
                    </div>
                </details>
                <a class="chat-launch" href="community.php?chat=1" aria-label="Open chats">
                    <span aria-hidden="true">💬</span> Chats
                    <strong<?= $unreadCount ? '' : ' hidden' ?>><?= (int) $unreadCount ?></strong>
                </a>
            </div>
        </header>
        <?php if ($flash !== ''): ?>
            <p class="community-flash" role="status"><?= communityEscape($flash) ?></p>
        <?php endif; ?>

        <?php if ($chat): ?>
            <a class="text-link back-feed" href="community.php">← Back to Community</a>
            <div class="chat-layout<?= $chatPartner ? ' chat-selected' : '' ?>">
                <section class="community-card stack chat-friends" aria-label="Chat friends">
                    <h2>Your friends</h2>
                    <?php if (!$chatFriends): ?>
                        <p class="muted">Add a friend in Community to start chatting.</p>
                    <?php else: ?>
                        <?php foreach ($chatFriends as $contact): ?>
                            <a class="contact<?= (int) $contact['user_id'] === $friendId ? ' current' : '' ?>"
                               href="community.php?chat=1&amp;friend=<?= (int) $contact['user_id'] ?>">
                                <?php communityAvatar($contact, $viewer, 'member-avatar', true); ?>
                                <span dir="auto"><?= communityEscape($contact['full_name']) ?></span>
                                <?php if ($contact['muted']): ?><small>Muted</small><?php endif; ?>
                                <?php if ($contact['unread'] && (int) $contact['user_id'] !== $friendId): ?><strong><?= (int) $contact['unread'] ?></strong><?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </section>
                <section class="community-card conversation" aria-label="Conversation">
                    <?php if ($chatPartner): ?>
                        <div class="conversation-heading">
                            <a class="text-link chat-back" href="community.php?chat=1">← Friends</a>
                            <?php communityAvatar($chatPartner, $viewer, 'member-avatar chat-partner-avatar', true); ?>
                            <h2 dir="auto"><?= communityEscape($chatPartner['full_name']) ?></h2>
                            <form class="mute-chat" action="community.php" method="post">
                                <input type="hidden" name="csrf" value="<?= communityEscape($csrf) ?>">
                                <input type="hidden" name="friend" value="<?= $friendId ?>">
                                <input type="hidden" name="action" value="<?= $chatMuted ? 'unmute_chat' : 'mute_chat' ?>">
                                <button type="submit"><?= $chatMuted ? 'Unmute' : 'Mute' ?></button>
                            </form>
                            <?php if ($beforeMessage): ?>
                                <a class="text-link" href="community.php?chat=1&amp;friend=<?= $friendId ?>">Latest messages</a>
                            <?php endif; ?>
                        </div>
                        <div class="message-list" id="message-list" role="log" aria-live="polite"
                             data-viewer="<?= $viewer ?>" data-friend="<?= $friendId ?>" data-live="<?= $beforeMessage ? '0' : '1' ?>">
                            <?php if ($olderMessage): ?>
                                <a class="text-link" href="community.php?chat=1&amp;friend=<?= $friendId ?>&amp;message_before=<?= (int) $olderMessage ?>">Older messages</a>
                            <?php endif; ?>
                            <?php if (!$messages): ?><p id="empty-chat" class="muted">Start the conversation.</p><?php endif; ?>
                            <?php foreach ($messages as $message): ?>
                                <?php $mine = (int) $message['sender_id'] === $viewer; ?>
                                <div class="message-row<?= $mine ? ' mine' : '' ?>" data-message-id="<?= (int) $message['message_id'] ?>">
                                    <?php if (!$mine): ?><?php communityAvatar($chatPartner, $viewer, 'member-avatar', true); ?><?php endif; ?>
                                    <div class="message<?= $mine ? ' mine' : '' ?>">
                                        <?php if ($message['story_reply']): ?>
                                            <div class="story-reply-preview">
                                                <strong>Story reply</strong>
                                                <?php if ($message['story_id']): ?>
                                                    <?php if ($message['story_has_image']): ?>
                                                        <img src="community.php?story_image=<?= (int) $message['story_id'] ?>" alt="Story photo" loading="lazy">
                                                    <?php endif; ?>
                                                    <?php if ($message['story_body'] !== ''): ?>
                                                        <span dir="auto"><?= communityEscape($message['story_body']) ?></span>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span>Story expired or unavailable.</span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                        <p dir="auto"><?= communityEscape($message['body']) ?></p>
                                        <time><?= communityEscape(substr($message['created_at'], 11, 5)) ?></time>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if (!$beforeMessage): ?>
                            <form class="message-form" action="community.php" method="post">
                                <input type="hidden" name="csrf" value="<?= communityEscape($csrf) ?>">
                                <input type="hidden" name="action" value="message">
                                <input type="hidden" name="friend" value="<?= $friendId ?>">
                                <textarea aria-label="Message" name="body" maxlength="2000" placeholder="Write a message…" rows="1" dir="auto" required></textarea>
                                <button class="accent" type="submit">Send</button>
                            </form>
                            <p id="chat-status" class="muted" role="status"></p>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="muted">Choose a friend to open a conversation.</p>
                    <?php endif; ?>
                </section>
            </div>
        <?php else: ?>

            <div class="community-layout">
                <section class="feed" aria-label="Community feed">
                    <?php if (!$postId): ?>
                        <section class="community-card stories-panel">
                            <div class="panel-title"><h2>Stories</h2><small class="muted">Friends · 24 hours</small></div>
                            <div class="story-strip">
                                <a class="story-tile add-story" href="#story-editor" id="add-story">
                                    <span class="story-circle" aria-hidden="true">＋</span><strong>Add story</strong>
                                </a>
                                <?php foreach ($storyGroups as $group): ?>
                                    <?php $story = $group[count($group) - 1]; ?>
                                    <a class="story-tile" href="community.php?story=<?= (int) $story['story_id'] ?>#story-view"
                                       aria-label="<?= communityEscape($story['full_name'] . ' stories') ?>">
                                        <?php communityAvatar($story, $viewer, 'story-circle', true); ?>
                                        <strong dir="auto"><?= communityEscape($story['full_name']) ?></strong>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                            <details id="story-editor">
                                <summary>Share a story</summary>
                                <form class="stack" action="community.php" method="post" enctype="multipart/form-data">
                                    <input type="hidden" name="action" value="story">
                                    <input type="hidden" name="csrf" value="<?= communityEscape($csrf) ?>">
                                    <label for="story-body">Visible to your accepted friends</label>
                                    <textarea id="story-body" name="body" maxlength="500" rows="2" dir="auto"></textarea>
                                    <?php communityPhotoField(); ?>
                                    <button class="accent" type="submit">Share story</button>
                                </form>
                            </details>
                            <?php if ($activeStory): ?>
                                <?php
                                $storyIds = array_reverse(array_map('intval', array_column($storyGroups[(int) $activeStory['user_id']], 'story_id')));
                                $index = array_search((int) $activeStory['story_id'], $storyIds, true);
                                $previous = is_int($index) && $index > 0 ? $storyIds[$index - 1] : null;
                                $next = is_int($index) ? ($storyIds[$index + 1] ?? null) : null;
                                $ownStory = (int) $activeStory['user_id'] === $viewer;
                                ?>
                                <dialog id="story-view" class="story-dialog" open aria-labelledby="story-view-name">
                                    <div class="story-frame<?= $activeStory['has_image'] ? ' has-photo' : '' ?>">
                                        <?php if ($activeStory['has_image']): ?>
                                            <img class="story-backdrop" src="community.php?story_image=<?= (int) $activeStory['story_id'] ?>" alt="">
                                            <img class="story-picture" src="community.php?story_image=<?= (int) $activeStory['story_id'] ?>" alt="Photo in story">
                                        <?php endif; ?>
                                        <header class="story-view-header">
                                            <nav class="story-progress" aria-label="Stories by this member">
                                                <?php foreach ($storyIds as $position => $segment): ?>
                                                    <a class="<?= $position < $index ? 'seen' : '' ?>" href="?story=<?= $segment ?>#story-view"
                                                       aria-label="Story <?= $position + 1 ?> of <?= count($storyIds) ?>"<?= $position === $index ? ' aria-current="step"' : '' ?>></a>
                                                <?php endforeach; ?>
                                            </nav>
                                            <div class="story-view-person">
                                                <?php communityAvatar($activeStory, $viewer, 'member-avatar', true); ?>
                                                <strong id="story-view-name" dir="auto"><?= communityEscape($activeStory['full_name']) ?></strong>
                                                <a href="community.php" class="story-close" aria-label="Close story">×</a>
                                            </div>
                                        </header>
                                        <?php if ($activeStory['body'] !== ''): ?>
                                            <p class="story-caption" dir="auto"><?= communityEscape($activeStory['body']) ?></p>
                                        <?php endif; ?>
                                        <nav class="story-navigation" aria-label="Story navigation">
                                            <?php if ($previous): ?><a data-story-previous href="?story=<?= $previous ?>#story-view" aria-label="Previous story">‹</a><?php endif; ?>
                                            <?php if ($next): ?><a data-story-next href="?story=<?= $next ?>#story-view" aria-label="Next story">›</a><?php endif; ?>
                                        </nav>
                                        <div class="story-options">
                                            <?php if (!$ownStory): ?>
                                                <form class="story-reply" action="community.php" method="post">
                                                    <input type="hidden" name="action" value="reply_story">
                                                    <input type="hidden" name="story" value="<?= $storyId ?>">
                                                    <input type="hidden" name="csrf" value="<?= communityEscape($csrf) ?>">
                                                    <input type="text" name="body" maxlength="2000" aria-label="Reply to story" placeholder="Reply to story…" dir="auto" required>
                                                    <button type="submit">Send</button>
                                                </form>
                                                <?php $liked = (bool) $storyLikes['liked']; ?>
                                                <?php communityButton($liked ? '♥ Unlike' : '♡ Like', $liked ? 'unlike_story' : 'like_story',
                                                        $csrf, ['story' => $storyId], 'story-like', $liked); ?>
                                            <?php endif; ?>
                                            <?php if ($ownStory): ?><span><?= (int) $storyLikes['total'] ?> likes</span><?php endif; ?>
                                            <?php communityButton($ownStory ? 'Delete story' : 'Report story', $ownStory ? 'delete_story' : 'report_story',
                                                    $csrf, ['story' => $storyId]); ?>
                                        </div>
                                    </div>
                                </dialog>
                            <?php endif; ?>
                        </section>
                    <?php endif; ?>

                    <?php if (!$postId): ?>
                        <form class="community-card stack" id="post-composer" action="community.php" method="post" enctype="multipart/form-data">
                            <h2>Create a post</h2>
                            <input type="hidden" name="action" value="post">
                            <input type="hidden" name="csrf" value="<?= communityEscape($csrf) ?>">
                            <textarea name="body" aria-label="Post text" aria-describedby="post-visibility"
                                      placeholder="Share something with the community…" maxlength="3000" rows="2" dir="auto"></textarea>
                            <div class="composer-actions">
                                <small class="muted" id="post-visibility">Visible to signed-in members</small>
                                <?php communityPhotoField(); ?>
                                <button class="accent" type="submit">Publish</button>
                            </div>
                        </form>
                    <?php endif; ?>
                    <?php if (!$postId): ?>
                        <form class="feed-search" action="community.php" method="get">
                            <input type="search" name="q" aria-label="Search the feed" placeholder="Search posts…" maxlength="100"
                                   value="<?= communityEscape($feedSearch) ?>" dir="auto">
                            <button type="submit">Search posts</button>
                        </form>
                    <?php else: ?>
                        <a class="text-link" href="community.php">← Back to feed</a>
                    <?php endif; ?>

                    <?php if ($posts === []): ?>
                        <div class="community-card empty-feed stack">
                            <?php if ($feedSearch === ''): ?>
                                <h2>Start the conversation</h2>
                                <p class="muted">Share a recent workout, ask for tips or celebrate a small win.</p>
                            <?php else: ?>
                                <h2>No matching posts</h2>
                                <a href="community.php" class="text-link">Clear search</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <?php foreach ($posts as $post): ?>
                        <?php
                        $postKey = (int) $post['post_id'];
                        $actionData = ['post' => $postKey, 'return_post' => $postId ?? ''];
                        $mine = (int) $post['user_id'] === $viewer;
                        ?>
                        <article class="community-card stack">
                            <header class="post-header">
                                <?php communityAvatar($post, $viewer); ?>
                                <div class="post-author">
                                    <h2 dir="auto"><?= communityEscape($post['full_name']) ?></h2>
                                    <time class="muted"><?= communityEscape($post['created_at']) ?></time>
                                </div>
                                <details class="post-menu">
                                    <summary aria-label="Post actions">⋯</summary>
                                    <div class="community-actions">
                                        <?php if ($mine): ?>
                                            <?php communityButton('Delete post', 'delete_post', $csrf, $actionData); ?>
                                        <?php else: ?>
                                            <?php communityButton('Report post', 'report_post', $csrf, $actionData); ?>
                                            <?php communityButton('Block member', 'block', $csrf, ['member' => $post['user_id']]); ?>
                                        <?php endif; ?>
                                    </div>
                                </details>
                            </header>
                            <?php if ($post['body'] !== ''): ?>
                                <p class="post-body" dir="auto"><?= communityEscape($post['body']) ?></p>
                            <?php endif; ?>
                            <?php if ($post['has_image']): ?>
                                <img class="post-photo" src="community.php?image=<?= $postKey ?>" alt="Photo attached to post" loading="lazy">
                            <?php endif; ?>
                            <div class="community-actions">
                                <?php communityButton(($post['liked'] ? '♥ Unlike' : '♡ Like') . ' · ' . $post['likes'],
                                        $post['liked'] ? 'unlike' : 'like', $csrf, $actionData); ?>
                                <a class="text-link" href="community.php?post=<?= $postKey ?>#comments">Comments · <?= (int) $post['comments'] ?></a>
                            </div>

                            <?php if ($postId): ?>
                                <section class="comment-list stack" id="comments" aria-label="Comments">
                                    <?php if ($olderComments): ?>
                                        <a class="text-link" href="community.php?post=<?= $postKey ?>&amp;comment_before=<?= (int) $olderComments ?>#comments">Older comments</a>
                                    <?php endif; ?>
                                    <?php foreach ($comments as $comment): ?>
                                        <div class="comment">
                                            <strong dir="auto"><?= communityEscape($comment['full_name']) ?></strong>
                                            <p class="post-body" dir="auto"><?= communityEscape($comment['body']) ?></p>
                                            <?php
                                            $reactions = $commentReactions[$comment['comment_id']] ?? [];
                                            $commentData = $actionData + ['comment' => $comment['comment_id']];
                                            ?>
                                            <div class="comment-actions">
                                                <?php if ($commentReactionsAvailable): ?>
                                                    <div class="reaction-list" aria-label="Comment reactions">
                                                        <?php foreach (['like' => '👍 Like', 'love' => '❤️ Love', 'fire' => '🔥 Fire'] as $reaction => $label): ?>
                                                            <?php
                                                            $selected = (bool) ($reactions[$reaction]['mine'] ?? false);
                                                            $total = (int) ($reactions[$reaction]['total'] ?? 0);
                                                            communityButton($label . ($total ? " · $total" : ''), 'react_comment', $csrf,
                                                                    $commentData + ['reaction' => $selected ? 'remove' : $reaction], 'reaction', $selected);
                                                            ?>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php endif; ?>
                                                <?php
                                                $commentMine = (int) $comment['user_id'] === $viewer;
                                                communityButton($commentMine ? 'Delete comment' : 'Report comment',
                                                        $commentMine ? 'delete_comment' : 'report_comment', $csrf,
                                                        $commentData);
                                                ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                    <form class="stack" action="community.php" method="post">
                                        <input type="hidden" name="action" value="comment">
                                        <input type="hidden" name="csrf" value="<?= communityEscape($csrf) ?>">
                                        <input type="hidden" name="post" value="<?= $postKey ?>">
                                        <input type="hidden" name="return_post" value="<?= $postKey ?>">
                                        <label for="comment-body">Write a comment</label>
                                        <textarea id="comment-body" name="body" maxlength="1000" rows="2" dir="auto" required></textarea>
                                        <button class="accent" type="submit">Post comment</button>
                                    </form>
                                </section>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>

                    <?php if ($olderPosts): ?>
                        <a class="text-link" href="community.php?<?= communityEscape(http_build_query(['before' => $olderPosts, 'q' => $feedSearch])) ?>">Older posts →</a>
                    <?php endif; ?>
                </section>

                <aside class="people stack" id="community-people" aria-label="Members">
                    <section class="community-card stack">
                        <h2>Find people</h2>
                        <form class="stack" action="community.php" method="get">
                            <label for="people-search">Search by name</label>
                            <input id="people-search" type="search" name="people" maxlength="80" dir="auto" value="<?= communityEscape($search) ?>" required>
                            <button class="accent" type="submit">Search people</button>
                        </form>
                        <?php if ($search !== ''): ?>
                            <?php if ($members === []): ?>
                                <p class="muted">No matching members.</p>
                            <?php else: ?>
                                <ul class="member-list">
                                    <?php foreach ($members as $member) communityMember($member, $viewer, $csrf); ?>
                                </ul>
                            <?php endif; ?>
                        <?php endif; ?>
                    </section>

                    <section class="community-card stack">
                        <h2>Friends and requests</h2>
                        <?php if ($connections === []): ?>
                            <p class="muted">No friends or requests yet.</p>
                        <?php else: ?>
                            <ul class="member-list">
                                <?php foreach ($connections as $member) communityMember($member, $viewer, $csrf); ?>
                            </ul>
                        <?php endif; ?>
                    </section>

                    <?php if ($blocked): ?>
                        <section class="community-card stack">
                            <h2>Blocked members</h2>
                            <ul class="member-list">
                                <?php foreach ($blocked as $member): ?>
                                    <li class="member">
                                        <strong dir="auto"><?= communityEscape($member['full_name']) ?></strong>
                                        <?php communityButton('Unblock', 'unblock', $csrf, ['member' => $member['user_id']]); ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </section>
                    <?php endif; ?>
                </aside>
                <aside class="community-rail stack">
                    <section class="community-card rail-card stack">
                        <?php communityAvatar($self, $viewer, 'rail-avatar member-avatar'); ?>
                        <h2 dir="auto"><?= communityEscape($self['full_name']) ?></h2>
                        <div class="friend-count"><strong><?= count($chatFriends) ?></strong> friends</div>
                        <a class="text-link" href="community.php?chat=1">Open chats →</a>
                    </section>
                </aside>
            </div>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
