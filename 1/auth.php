<?php
require_once __DIR__ . '/config.php';
function require_login(): array
{
    $u = current_user();
    if (!$u) {
        header('Location: login.php');
        exit;
    }
    return $u;
}
function require_admin(): array
{
    $u = require_login();
    if (($u['role'] ?? '') !== 'admin') {
        header('Location: index.php');
        exit;
    }
    return $u;
}