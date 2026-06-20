<?php
// auth.php — Session helpers

function require_login(): void {
    require_once __DIR__ . '/session.php';
    if (empty($_SESSION['user_id'])) {
        header('Location: /login.php');
        exit;
    }
}

function current_user(): array {
    require_once __DIR__ . '/session.php';
    return [
        'id'       => $_SESSION['user_id']       ?? null,
        'name'     => $_SESSION['user_name']     ?? 'Unknown',
        'username' => $_SESSION['user_username'] ?? 'unknown',
    ];
}

