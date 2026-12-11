<?php

if (empty($_SESSION['user_id'])) {
    return;
}

$accountName = $_SESSION['full_name'] ?? 'FitLife Member';
?>

<div class="sidebar-account">
    <div class="sidebar-account-avatar" aria-hidden="true">FL</div>

    <div class="sidebar-account-info">
        <strong dir="auto"><?= e($accountName) ?></strong>
        <small>Personal account</small>
    </div>
</div>