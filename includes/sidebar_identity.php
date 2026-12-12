<?php
// Include inside the sidebar after the page has authenticated the user.
(static function (): void {
    $userId = (int) ($_SESSION['user_id'] ?? 0);
    if ($userId < 1) {
        return;
    }

    $name = (string) ($_SESSION['full_name'] ?? 'FitLife Member');
    $avatarUrl = '';
    try {
        $db = require __DIR__ . '/db.php';
        $query = $db->prepare('SELECT full_name, avatar FROM users WHERE user_id = ?');
        $query->execute([$userId]);
        $account = $query->fetch(PDO::FETCH_ASSOC);
        if ($account) {
            $name = $account['full_name'];
            $_SESSION['full_name'] = $name;

            $avatar = (string) ($account['avatar'] ?? '');
            if (preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|gif|webp)\z/', $avatar)
                    && is_file(__DIR__ . '/profile_avatars/' . $avatar . '.php')) {
                $avatarUrl = 'profile.php?profile_avatar=1&v=' . rawurlencode($avatar);
            }
        }
    } catch (PDOException $error) {
        error_log($error->getMessage());
    }
    ?>
    <div class="sidebar-bottom">
        <div class="avatar" aria-hidden="true">
            <?php if ($avatarUrl !== ''): ?>
                <img src="<?= htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8') ?>" alt=""
                     style="display:block;width:100%;height:100%;object-fit:cover;border-radius:inherit">
            <?php else: ?>
                FL
            <?php endif; ?>
        </div>
        <div>
            <strong dir="auto"><?= htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>
            <small>Personal account</small>
        </div>
    </div>
    <?php
})();
