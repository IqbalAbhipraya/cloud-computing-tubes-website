<?php
// auth.php — Session helpers

function require_login(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['user_id'])) {
        header('Location: /login.php');
        exit;
    }
}

function current_user(): array {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return [
        'id'       => $_SESSION['user_id']       ?? null,
        'name'     => $_SESSION['user_name']     ?? 'Unknown',
        'username' => $_SESSION['user_username'] ?? 'unknown',
    ];
}
