<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/fitlife_account_lookup.php';

$email = $argv[1] ?? '';
$typed = $argv[2] ?? '';
$emailIdentity = fitlifeAccountIdentity($email);
$typedIdentity = fitlifeAccountIdentity($typed);
if (($emailIdentity['type'] ?? null) !== 'email' || ($typedIdentity['type'] ?? null) !== 'username') {
    fwrite(STDERR, "Usage: php scripts/check_fitlife_username.php REGISTERED_EMAIL TYPED_USERNAME\n");
    exit(1);
}

try {
    $db = require __DIR__ . '/../includes/db.php';
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $database = $db->query('SELECT DATABASE()')->fetchColumn();
    fwrite(STDOUT, "Database: $database\n");
    $account = fitlifeFindAccount($db, $emailIdentity);
    if ($account === null) {
        fwrite(STDOUT, "The registered email did not match a single account in this database.\n");
        exit(2);
    }

    $candidate = fitlifeFindAccount($db, $typedIdentity);
    $matchesAccount = $candidate !== null && (int) $candidate['user_id'] === (int) $account['user_id'];
    fwrite(STDOUT, 'Account ID: ' . (int) $account['user_id'] . PHP_EOL);
    fwrite(STDOUT, 'Stored username: ' . json_encode($account['username'], JSON_UNESCAPED_UNICODE) . PHP_EOL);
    fwrite(STDOUT, 'Typed username matches this account: ' . ($matchesAccount ? 'yes' : 'no') . PHP_EOL);
} catch (Throwable $error) {
    fwrite(STDERR, 'FitLife username check: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
