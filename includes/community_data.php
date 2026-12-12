<?php

function communityRows(PDO $db, string $sql, array $params = []): array
{
    $query = $db->prepare($sql);
    $query->execute($params);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

function communityId($value): int
{
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
    if ($id === false) {
        throw new DomainException('That item is unavailable.');
    }
    return $id;
}

function communityUnblocked(string $column): string
{
    return "NOT EXISTS (
        SELECT 1 FROM community_blocks b
        WHERE (b.blocker_id = ? AND b.blocked_id = $column)
           OR (b.blocked_id = ? AND b.blocker_id = $column)
    )";
}

function communityPost(PDO $db, int $viewer, int $postId, bool $includeImage = false): array
{
    $fields = $includeImage ? 'p.image_mime, p.image_data' : 'p.post_id, p.user_id';
    $visible = communityUnblocked('p.user_id');
    $rows = communityRows($db, "SELECT $fields FROM community_posts p WHERE p.post_id = ? AND $visible", [$postId, $viewer, $viewer]);
    if ($rows === []) {
        throw new DomainException('That post is unavailable.');
    }
    return $rows[0];
}

function communityText($value, int $max): string
{
    if (!is_string($value) || !preg_match('/\A.{0,' . $max . '}\z/us', trim($value))) {
        throw new DomainException("Use up to $max characters.");
    }
    return trim($value);
}

function communityPhoto(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])
        || $file['size'] < 1 || $file['size'] > 2 * 1024 * 1024) {
        throw new DomainException('Choose an image up to 2 MB.');
    }
    $image = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'image/jpeg', IMAGETYPE_PNG => 'image/png', IMAGETYPE_WEBP => 'image/webp'];
    $mime = $types[$image[2] ?? 0] ?? null;
    if (!$mime || $image[0] > 4096 || $image[1] > 4096) {
        throw new DomainException('Choose a JPEG, PNG or WebP up to 4096 pixels per side.');
    }
    $upload = file_get_contents($file['tmp_name']);
    if ($upload === false) {
        throw new DomainException('The photo could not be read.');
    }
    if (!function_exists('imagecreatefromstring')) {
        // The browser normalizes JPEG/PNG/WebP to a baseline JPEG when GD is unavailable.
        $clean = $mime === 'image/jpeg' ? communityCleanJpeg($upload) : null;
        if ($clean === null) {
            throw new DomainException('This photo could not be prepared. Reload the page and choose a JPG, PNG or WebP.');
        }
        return ['image/jpeg', $clean];
    }
    $bitmap = @imagecreatefromstring($upload);
    if ($bitmap === false) {
        throw new DomainException('The image could not be read.');
    }
    imagesavealpha($bitmap, true);
    // Re-encode uploaded pixels without carrying over EXIF, GPS or other metadata.
    ob_start();
    $saved = match ($mime) {
        'image/jpeg' => imagejpeg($bitmap, null, 85),
        'image/png' => imagepng($bitmap),
        'image/webp' => function_exists('imagewebp') && imagewebp($bitmap, null, 85),
    };
    $bytes = ob_get_clean();
    imagedestroy($bitmap);
    if (!$saved || !$bytes || strlen($bytes) > 2 * 1024 * 1024) {
        throw new DomainException('Choose a smaller image or upload it as JPEG.');
    }
    return [$mime, $bytes];
}

// Keep only the baseline image stream, excluding APP/COM metadata and bytes after the image.
function communityCleanJpeg(string $bytes): ?string
{
    if (substr($bytes, 0, 2) !== "\xFF\xD8") return null;
    $clean = substr($bytes, 0, 2);
    $limit = strlen($bytes);
    $offset = 2;
    $baseline = false;
    while ($offset + 4 <= $limit && ord($bytes[$offset]) === 255) {
        $marker = ord($bytes[$offset + 1]);
        $length = unpack('n', substr($bytes, $offset + 2, 2))[1];
        if ($length < 2 || $offset + 2 + $length > $limit) return null;
        $segment = substr($bytes, $offset, 2 + $length);
        $offset += 2 + $length;
        if (($marker >= 0xE0 && $marker <= 0xEF) || $marker === 0xFE) continue;
        if (!in_array($marker, [0xC0, 0xC4, 0xDB, 0xDD, 0xDA], true)) return null;
        $baseline = $baseline || $marker === 0xC0;
        $clean .= $segment;
        if ($marker !== 0xDA) continue;
        if (!$baseline) return null;

        $scan = $offset;
        while (($next = strpos($bytes, "\xFF", $scan)) !== false && $next + 1 < $limit) {
            $code = ord($bytes[$next + 1]);
            if ($code === 0xD9) {
                return $clean . substr($bytes, $offset, $next + 2 - $offset);
            }
            if ($code !== 0 && ($code < 0xD0 || $code > 0xD7)) return null;
            $scan = $next + 2;
        }
        return null;
    }
    return null;
}

function communityAvatarImage(PDO $db, int $viewer, int $owner, bool $allowFriends = false): void
{
    $visible = communityUnblocked('u.user_id');
    $friends = '';
    $params = [$owner, $viewer];
    if ($allowFriends) {
        $friends = ' OR EXISTS (SELECT 1 FROM community_friendships f
            WHERE f.user_low = ? AND f.user_high = ? AND f.accepted_at IS NOT NULL)';
        $params[] = min($viewer, $owner);
        $params[] = max($viewer, $owner);
    }
    $params[] = $viewer;
    $params[] = $viewer;
    $rows = communityRows($db, "SELECT u.avatar FROM users u LEFT JOIN settings s ON s.user_id = u.user_id
        WHERE u.user_id = ? AND (u.user_id = ? OR s.private_profile = 0 $friends) AND $visible", $params);
    $name = (string) ($rows[0]['avatar'] ?? '');
    if (!preg_match('/\A[a-f0-9]{32}\.(jpg|png|gif|webp)\z/', $name, $match)) {
        throw new DomainException('Image unavailable.');
    }
    $path = __DIR__ . '/profile_avatars/' . $name . '.php';
    $header = '<?php http_response_code(404); exit; __halt_compiler();';
    $file = is_file($path) ? @fopen($path, 'rb') : false;
    if (!$file || fread($file, strlen($header)) !== $header) {
        if ($file) fclose($file);
        throw new DomainException('Image unavailable.');
    }
    header('Content-Type: image/' . ($match[1] === 'jpg' ? 'jpeg' : $match[1]));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    fpassthru($file);
    fclose($file);
}

function communityImage(PDO $db, int $viewer, int $postId): void
{
    $image = communityPost($db, $viewer, $postId, true);
    if (!in_array($image['image_mime'], ['image/jpeg', 'image/png', 'image/webp'], true) || !$image['image_data']) {
        throw new DomainException('Image unavailable.');
    }
    header('Content-Type: ' . $image['image_mime']);
    header('Content-Length: ' . strlen($image['image_data']));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    echo $image['image_data'];
}

function communityWrite(PDO $db, string $sql, array $params): int
{
    $query = $db->prepare($sql);
    $query->execute($params);
    return $query->rowCount();
}

function communityFriendAction(PDO $db, int $viewer, string $action, int $member): string
{
    if ($viewer === $member) {
        throw new DomainException('Choose another member.');
    }
    $low = min($viewer, $member);
    $high = max($viewer, $member);
    // Lock the same pair in a consistent order for requests, acceptance and blocking.
    $db->beginTransaction();
    $found = communityRows($db, 'SELECT user_id FROM users WHERE user_id IN (?, ?) ORDER BY user_id FOR UPDATE', [$low, $high]);
    if (count($found) !== 2) {
        throw new DomainException('That member is unavailable.');
    }
    if ($action === 'unblock') {
        communityWrite($db, 'DELETE FROM community_blocks WHERE blocker_id = ? AND blocked_id = ?', [$viewer, $member]);
        $message = 'Member unblocked.';
    } elseif ($action === 'block') {
        communityWrite($db, 'INSERT INTO community_blocks VALUES (?, ?) ON DUPLICATE KEY UPDATE blocked_id = blocked_id', [$viewer, $member]);
        communityWrite($db, 'DELETE FROM community_friendships WHERE user_low = ? AND user_high = ?', [$low, $high]);
        $message = 'Member blocked.';
    } else {
        $visible = communityUnblocked('u.user_id');
        if (communityRows($db, "SELECT u.user_id FROM users u WHERE u.user_id = ? AND $visible", [$member, $viewer, $viewer]) === []) {
            throw new DomainException('That member is unavailable.');
        }
        if ($action === 'friend_request') {
            communityWrite($db, 'INSERT INTO community_friendships (user_low, user_high, requested_by) VALUES (?, ?, ?)
                                 ON DUPLICATE KEY UPDATE requested_by = requested_by', [$low, $high, $viewer]);
            $message = 'Friend request saved.';
        } elseif ($action === 'friend_accept') {
            if (!communityWrite($db, 'UPDATE community_friendships SET accepted_at = CURRENT_TIMESTAMP
                                      WHERE user_low = ? AND user_high = ? AND requested_by = ? AND accepted_at IS NULL',
                [$low, $high, $member])) {
                throw new DomainException('That incoming request is unavailable.');
            }
            $message = 'Friend request accepted.';
        } else {
            communityWrite($db, 'DELETE FROM community_friendships WHERE user_low = ? AND user_high = ?', [$low, $high]);
            $message = 'Friendship or request removed.';
        }
    }
    $db->commit();
    return $message;
}

function communityAction(PDO $db, int $viewer, array $input, array $files): string
{
    $action = $input['action'] ?? null;
    if (in_array($action, ['friend_request', 'friend_accept', 'friend_remove', 'block', 'unblock'], true)) {
        return communityFriendAction($db, $viewer, $action, communityId($input['member'] ?? null));
    }
    if ($action === 'post') {
        $body = communityText($input['body'] ?? '', 3000);
        [$mime, $image] = communityPhoto($files['photo'] ?? []);
        if ($body === '' && $image === null) {
            throw new DomainException('Write something or choose a photo.');
        }
        $write = $db->prepare('INSERT INTO community_posts (user_id, body, image_mime, image_data) VALUES (?, ?, ?, ?)');
        $write->bindValue(1, $viewer, PDO::PARAM_INT);
        $write->bindValue(2, $body);
        $write->bindValue(3, $mime);
        $write->bindValue(4, $image, $image === null ? PDO::PARAM_NULL : PDO::PARAM_LOB);
        $write->execute();
        return 'Post published.';
    }
    if (!in_array($action, ['comment', 'like', 'unlike', 'delete_post', 'delete_comment', 'report_post', 'report_comment', 'react_comment'], true)) {
        throw new DomainException('Unknown community action.');
    }

    $postId = communityId($input['post'] ?? null);
    $post = communityPost($db, $viewer, $postId);

    if ($action === 'comment') {
        $body = communityText($input['body'] ?? '', 1000);
        if ($body === '') {
            throw new DomainException('Write a comment first.');
        }
        communityWrite($db, 'INSERT INTO community_comments (post_id, user_id, body) VALUES (?, ?, ?)', [$postId, $viewer, $body]);
        return 'Comment posted.';
    }
    if ($action === 'like' || $action === 'unlike') {
        $sql = $action === 'like'
            ? 'INSERT INTO community_likes (post_id, user_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE user_id = user_id'
            : 'DELETE FROM community_likes WHERE post_id = ? AND user_id = ?';
        communityWrite($db, $sql, [$postId, $viewer]);
        return $action === 'like' ? 'Post liked.' : 'Like removed.';
    }
    if ($action === 'delete_post') {
        if (!communityWrite($db, 'DELETE FROM community_posts WHERE post_id = ? AND user_id = ?', [$postId, $viewer])) {
            throw new DomainException('That post is unavailable.');
        }
        return 'Post deleted.';
    }
    if ($action === 'report_post') {
        if ((int) $post['user_id'] === $viewer) {
            throw new DomainException('You can delete your own posts.');
        }
        communityWrite($db, 'INSERT INTO community_reports (reporter_id, post_id) VALUES (?, ?)
                             ON DUPLICATE KEY UPDATE reporter_id = reporter_id', [$viewer, $postId]);
        return 'Report saved.';
    }

    $commentId = communityId($input['comment'] ?? null);
    if ($action === 'delete_comment') {
        if (!communityWrite($db, 'DELETE FROM community_comments WHERE comment_id = ? AND post_id = ? AND user_id = ?',
            [$commentId, $postId, $viewer])) {
            throw new DomainException('That comment is unavailable.');
        }
        return 'Comment deleted.';
    }
    $visible = communityUnblocked('c.user_id');
    $comments = communityRows($db, "SELECT c.user_id FROM community_comments c WHERE c.comment_id = ? AND c.post_id = ? AND $visible",
        [$commentId, $postId, $viewer, $viewer]);
    if ($action === 'react_comment') {
        if ($comments === []) {
            throw new DomainException('That comment is unavailable.');
        }
        $reaction = $input['reaction'] ?? '';
        if ($reaction === 'remove') {
            communityWrite($db, 'DELETE FROM community_comment_reactions WHERE comment_id = ? AND user_id = ?', [$commentId, $viewer]);
        } elseif (in_array($reaction, ['like', 'love', 'fire'], true)) {
            communityWrite($db, 'INSERT INTO community_comment_reactions (comment_id, user_id, reaction) VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE reaction = VALUES(reaction)', [$commentId, $viewer, $reaction]);
        } else {
            throw new DomainException('Choose a valid reaction.');
        }
        return '';
    }
    if ($comments === [] || (int) $comments[0]['user_id'] === $viewer) {
        throw new DomainException('That comment is unavailable.');
    }
    communityWrite($db, 'INSERT INTO community_reports (reporter_id, comment_id) VALUES (?, ?)
                         ON DUPLICATE KEY UPDATE reporter_id = reporter_id', [$viewer, $commentId]);
    return 'Report saved.';
}

function communityFriend(PDO $db, int $viewer, int $friend, bool $lock = false): array
{
    if ($viewer === $friend) {
        throw new DomainException('Choose one of your friends.');
    }
    $low = min($viewer, $friend);
    $high = max($viewer, $friend);
    if ($lock) {
        $db->beginTransaction();
        communityRows($db, 'SELECT user_id FROM users WHERE user_id IN (?, ?) ORDER BY user_id FOR UPDATE', [$low, $high]);
    }
    $visible = communityUnblocked('u.user_id');
    $rows = communityRows($db, "SELECT u.user_id, u.full_name, u.avatar, s.private_profile FROM users u
        LEFT JOIN settings s ON s.user_id = u.user_id
        JOIN community_friendships f ON f.user_low = ? AND f.user_high = ? AND f.accepted_at IS NOT NULL
        WHERE u.user_id = ? AND $visible", [$low, $high, $friend, $viewer, $viewer]);
    if (!$rows) {
        throw new DomainException('This chat is available only between current friends.');
    }
    return $rows[0];
}

function communityChatFriends(PDO $db, int $viewer): array
{
    $visible = communityUnblocked('u.user_id');
    return communityRows($db, "SELECT u.user_id, u.full_name, u.avatar, s.private_profile, mute.user_id IS NOT NULL AS muted,
          (SELECT COUNT(*) FROM community_messages m
           WHERE m.sender_id = u.user_id AND m.recipient_id = ? AND m.read_at IS NULL) AS unread
        FROM community_friendships f
        JOIN users u ON u.user_id = CASE WHEN f.user_low = ? THEN f.user_high ELSE f.user_low END
        LEFT JOIN settings s ON s.user_id = u.user_id
        LEFT JOIN community_chat_mutes mute ON mute.friend_id = u.user_id AND mute.user_id = ?
        WHERE (f.user_low = ? OR f.user_high = ?) AND f.accepted_at IS NOT NULL AND $visible
        ORDER BY unread DESC, u.full_name, u.user_id", [$viewer, $viewer, $viewer, $viewer, $viewer, $viewer, $viewer]);
}

function communityChatNotifications(array $friends): array
{
    $notifications = [];
    foreach ($friends as $friend) {
        if ((int) $friend['unread'] > 0 && !(int) $friend['muted']) {
            $notifications[] = array_intersect_key($friend, array_flip(['user_id', 'full_name', 'unread']));
        }
    }

    return $notifications;
}

function communityMessages(PDO $db, int $viewer, int $friend, ?int $after, ?int $before = null): array
{
    communityFriend($db, $viewer, $friend, true);
    $params = [$viewer, $friend, $friend, $viewer];
    $cursor = $after !== null ? 'AND m.message_id > ?' : ($before !== null ? 'AND m.message_id < ?' : '');
    if ($cursor !== '') {
        $params[] = $after ?? $before;
    }
    $direction = $after === null ? 'DESC' : 'ASC';
    $rows = communityRows($db, "SELECT m.message_id, m.sender_id, m.body, m.created_at,
        r.message_id IS NOT NULL AS story_reply, s.story_id, s.body AS story_body,
        s.image_mime IS NOT NULL AS story_has_image
        FROM community_messages m
        LEFT JOIN community_story_replies r ON r.message_id = m.message_id
        LEFT JOIN community_stories s ON s.story_id = r.story_id AND s.user_id = m.recipient_id
            AND s.expires_at > CURRENT_TIMESTAMP
        WHERE ((m.sender_id = ? AND m.recipient_id = ?) OR (m.sender_id = ? AND m.recipient_id = ?))
        $cursor ORDER BY m.message_id $direction LIMIT 60", $params);
    if ($after === null) {
        $rows = array_reverse($rows);
    }
    if ($rows && $before === null) {
        communityWrite($db, 'UPDATE community_messages SET read_at = CURRENT_TIMESTAMP
            WHERE sender_id = ? AND recipient_id = ? AND message_id <= ? AND read_at IS NULL',
            [$friend, $viewer, $rows[count($rows) - 1]['message_id']]);
    }
    $db->commit();
    return $rows;
}

function communityStoryVisibility(): string
{
    $visible = communityUnblocked('s.user_id');
    return "s.expires_at > CURRENT_TIMESTAMP AND $visible AND (
        s.user_id = ? OR EXISTS (
            SELECT 1 FROM community_friendships f WHERE f.accepted_at IS NOT NULL
            AND f.user_low = LEAST(s.user_id, ?) AND f.user_high = GREATEST(s.user_id, ?)
        )
    )";
}

function communityStories(PDO $db, int $viewer, ?int $storyId = null, bool $image = false, ?int $authorId = null): array
{
    $fields = $image ? 's.image_mime, s.image_data'
        : 's.story_id, s.user_id, s.body, s.image_mime IS NOT NULL AS has_image, u.full_name, u.avatar, sp.private_profile';
    $visible = communityStoryVisibility();
    $filter = $storyId === null ? '' : ' AND s.story_id = ?';
    $params = [$viewer, $viewer, $viewer, $viewer, $viewer];
    if ($storyId !== null) {
        $params[] = $storyId;
    }
    if ($authorId !== null) {
        $filter .= ' AND s.user_id = ?';
        $params[] = $authorId;
    }
    $limit = $authorId === null ? 'LIMIT 40' : '';
    return communityRows($db, "SELECT $fields FROM community_stories s JOIN users u ON u.user_id = s.user_id
        LEFT JOIN settings sp ON sp.user_id = u.user_id
        WHERE $visible $filter ORDER BY s.story_id DESC $limit", $params);
}

function communityStoryInteraction(PDO $db, int $viewer, string $action, int $storyId, array $input): ?int
{
    $story = communityStories($db, $viewer, $storyId)[0] ?? null;
    if (!$story || (int) $story['user_id'] === $viewer) {
        throw new DomainException('This story is unavailable.');
    }
    $author = (int) $story['user_id'];
    communityFriend($db, $viewer, $author, true);
    $active = communityRows($db, 'SELECT story_id FROM community_stories
        WHERE story_id = ? AND user_id = ? AND expires_at > CURRENT_TIMESTAMP FOR UPDATE', [$storyId, $author]);
    if (!$active) {
        throw new DomainException('This story is unavailable.');
    }
    if ($action === 'reply_story') {
        $body = communityText($input['body'] ?? '', 2000);
        if ($body === '') {
            throw new DomainException('Write a reply first.');
        }
        communityWrite($db, 'INSERT INTO community_messages (sender_id, recipient_id, body) VALUES (?, ?, ?)', [$viewer, $author, $body]);
        $messageId = (int) $db->lastInsertId();
        communityWrite($db, 'INSERT INTO community_story_replies (message_id, story_id) VALUES (?, ?)', [$messageId, $storyId]);
    } elseif ($action === 'like_story') {
        communityWrite($db, 'INSERT INTO community_story_likes (story_id, user_id) VALUES (?, ?)
            ON DUPLICATE KEY UPDATE user_id = VALUES(user_id)', [$storyId, $viewer]);
    } else {
        communityWrite($db, 'DELETE FROM community_story_likes WHERE story_id = ? AND user_id = ?', [$storyId, $viewer]);
    }
    $db->commit();

    return $action === 'reply_story' ? $author : null;
}

function communityExtraAction(PDO $db, int $viewer, array $input, array $files): string
{
    $action = $input['action'] ?? '';
    if ($action === 'message') {
        $friend = communityId($input['friend'] ?? null);
        $body = communityText($input['body'] ?? '', 2000);
        if ($body === '') {
            throw new DomainException('Write a message first.');
        }
        communityFriend($db, $viewer, $friend, true);
        communityWrite($db, 'INSERT INTO community_messages (sender_id, recipient_id, body) VALUES (?, ?, ?)', [$viewer, $friend, $body]);
        $db->commit();
        return '';
    }
    if ($action === 'story') {
        $body = communityText($input['body'] ?? '', 500);
        [$mime, $image] = communityPhoto($files['photo'] ?? []);
        if ($body === '' && $image === null) {
            throw new DomainException('Write a story or choose a photo.');
        }
        $write = $db->prepare('INSERT INTO community_stories (user_id, body, image_mime, image_data, expires_at)
            VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP + INTERVAL 24 HOUR)');
        $write->bindValue(1, $viewer, PDO::PARAM_INT);
        $write->bindValue(2, $body);
        $write->bindValue(3, $mime);
        $write->bindValue(4, $image, $image === null ? PDO::PARAM_NULL : PDO::PARAM_LOB);
        $write->execute();
        return 'Story shared with your friends.';
    }
    $id = communityId($input['story'] ?? null);
    if ($action === 'delete_story') {
        if (!communityWrite($db, 'DELETE FROM community_stories WHERE story_id = ? AND user_id = ?', [$id, $viewer])) {
            throw new DomainException('This story is unavailable.');
        }
        return 'Story deleted.';
    }
    $rows = communityStories($db, $viewer, $id);
    if (!$rows || (int) $rows[0]['user_id'] === $viewer) {
        throw new DomainException('This story is unavailable.');
    }
    communityWrite($db, 'INSERT INTO community_story_reports (story_id, reporter_id) VALUES (?, ?)
        ON DUPLICATE KEY UPDATE reporter_id = reporter_id', [$id, $viewer]);
    return 'Story report saved.';
}
