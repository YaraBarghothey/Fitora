<?php

function fitlifeCleanIdentifier(string $value): string
{
    // Strip formatting that can come from copying an identifier out of a chat.
    return preg_replace('/\A[\s\p{Z}\p{Cf}]+|[\s\p{Z}\p{Cf}]+\z/u', '', $value) ?? trim($value);
}

function fitlifeAccountIdentity(string $input): ?array
{
    $identifier = fitlifeCleanIdentifier($input);
    if (strlen($identifier) <= 150 && filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false) {
        return ['type' => 'email', 'value' => $identifier];
    }

    $username = str_starts_with($identifier, '@')
        ? fitlifeCleanIdentifier(substr($identifier, 1))
        : $identifier;
    if (preg_match('/\A[^@\p{Cc}\p{Cf}]{1,30}\z/u', $username) !== 1) {
        return null;
    }

    return ['type' => 'username', 'value' => $username];
}

function fitlifeFindAccount(PDO $db, array $identity, bool $forUpdate = false): ?array
{
    $condition = $identity['type'] === 'email'
        ? 'email = ?'
        : 'LOWER(TRIM(username)) = LOWER(?)';
    $sql = "SELECT user_id, full_name, email, username, password_hash FROM users WHERE $condition LIMIT 2";
    $query = $db->prepare($sql . ($forUpdate ? ' FOR UPDATE' : ''));
    $query->execute([$identity['value']]);
    $matches = $query->fetchAll(PDO::FETCH_ASSOC);

    // A duplicate identifier cannot be used to choose a different account.
    return count($matches) === 1 ? $matches[0] : null;
}
