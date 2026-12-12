<?php

require_once __DIR__ . '/fitlife_account_lookup.php';

function fitlifeNormalizeResetCode(string $input): ?string
{
    $digits = strtr($input, [
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
    ]);
    $digits = preg_replace('/[\s\p{Cf}]+/u', '', $digits);
    if ($digits === null || !preg_match('/\A[0-9]{7,8}\z/', $digits)) {
        return null;
    }

    // Older codes can start with zero, which some tools drop from copied numbers.
    return str_pad($digits, 8, '0', STR_PAD_LEFT);
}

function fitlifeResetDigest(array $user, string $code, string $secret): string
{
    return hash_hmac('sha256', $user['user_id'] . ':' . $user['email'] . ':' . $user['password_hash'] . ':' . $code, $secret);
}

function fitlifeLimitResetRequests(PDO $db, string $secret, int $now): bool
{
    $client = hash_hmac('sha256', $_SERVER['REMOTE_ADDR'] ?? 'unknown', $secret);
    $bucket = intdiv($now, 900);

    $write = $db->prepare('INSERT INTO fitlife_reset_limits (client_digest, time_bucket, requests)
        VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE requests = LEAST(requests + 1, 100)');
    $write->execute([$client, $bucket]);
    $read = $db->prepare('SELECT requests FROM fitlife_reset_limits WHERE client_digest = ? AND time_bucket = ?');
    $read->execute([$client, $bucket]);

    if (random_int(1, 100) === 1) {
        $cleanup = $db->prepare('DELETE FROM fitlife_reset_limits WHERE time_bucket < ?');
        $cleanup->execute([$bucket - 96]);
    }
    return (int) $read->fetchColumn() <= 10;
}

function fitlifeRequestReset(PDO $db, array $identifier, string $secret): void
{
    $now = time();
    if (!fitlifeLimitResetRequests($db, $secret, $now)) {
        return;
    }

    $db->beginTransaction();
    $user = fitlifeFindAccount($db, $identifier, true);
    if ($user === null || !filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
        $db->commit();
        return;
    }

    $find = $db->prepare('SELECT requested_at FROM fitlife_password_resets WHERE user_id = ? FOR UPDATE');
    $find->execute([$user['user_id']]);
    $previous = (int) $find->fetchColumn();
    if ($previous > $now - 90) {
        $db->commit();
        return;
    }

    $code = (string) random_int(10000000, 99999999);
    $digest = fitlifeResetDigest($user, $code, $secret);
    $store = $db->prepare('INSERT INTO fitlife_password_resets (user_id, code_digest, requested_at, expires_at)
        VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE
        code_digest = VALUES(code_digest), requested_at = VALUES(requested_at),
        expires_at = VALUES(expires_at), attempts = 0');
    $store->execute([$user['user_id'], $digest, $now, $now + 600]);
    $db->commit();

    try {
        fitlifeSendMail($user['email'], 'Your FitLife password reset code',
            "Your FitLife password reset code is: $code\n\nIt expires in 10 minutes. If you didn't request it, you can ignore this email.");
    } catch (Throwable $error) {
        // Invalidate only this request, in case a newer code has already been issued.
        $failed = $db->prepare('UPDATE fitlife_password_resets SET expires_at = 0 WHERE user_id = ? AND code_digest = ?');
        $failed->execute([$user['user_id'], $digest]);
        error_log('FitLife reset email delivery failed: ' . $error->getMessage());
    }
}

function fitlifeApplyPasswordReset(PDO $db, array $identifier, string $code, string $password, string $secret): bool
{
    $db->beginTransaction();
    $user = fitlifeFindAccount($db, $identifier, true);
    if ($user === null) {
        $db->commit();
        return false;
    }

    $read = $db->prepare('SELECT code_digest, expires_at, attempts FROM fitlife_password_resets WHERE user_id = ? FOR UPDATE');
    $read->execute([$user['user_id']]);
    $reset = $read->fetch(PDO::FETCH_ASSOC);
    if (!$reset || (int) $reset['expires_at'] <= time() || (int) $reset['attempts'] >= 5) {
        $db->commit();
        return false;
    }

    if (!hash_equals($reset['code_digest'], fitlifeResetDigest($user, $code, $secret))) {
        $attempt = $db->prepare('UPDATE fitlife_password_resets SET attempts = attempts + 1 WHERE user_id = ?');
        $attempt->execute([$user['user_id']]);
        $db->commit();
        return false;
    }

    $update = $db->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?');
    $update->execute([password_hash($password, PASSWORD_DEFAULT), $user['user_id']]);
    $consume = $db->prepare('DELETE FROM fitlife_password_resets WHERE user_id = ?');
    $consume->execute([$user['user_id']]);
    $db->commit();
    return true;
}
