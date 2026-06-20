<?php
// logout.php — Destroys session and redirects to login

require_once __DIR__ . '/session.php';
$_SESSION = [];
session_destroy();
header('Location: /login.php');
exit;

