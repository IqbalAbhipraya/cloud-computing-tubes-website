<?php
// includes/header.php — Opens HTML, nav bar, instance badge
// Block direct access
defined('INSTANCE_LABEL') || die(http_response_code(403));

$user = current_user();
$instance_label = htmlspecialchars(defined('INSTANCE_LABEL') ? INSTANCE_LABEL : 'Unknown Instance');
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title ?? 'Bug Bounty Board') ?></title>
    <meta name="description" content="<?= htmlspecialchars($page_description ?? 'Bug Bounty Board — track and manage bugs.') ?>">
    <link rel="icon" type="image/png" href="/assets/logo.png">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,1,0">
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<nav class="navbar">
    <div class="nav-container">
        <a href="/dashboard.php" class="nav-brand">
            <img src="/assets/logo.png" alt="Bug Bounty Board" class="nav-brand-img">
            Bug Bounty Board
        </a>

        <div class="nav-links">
            <a href="/dashboard.php" class="nav-link <?= $current_page === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
            <a href="/bugs.php" class="nav-link <?= $current_page === 'bugs' || $current_page === 'bug_form' ? 'active' : '' ?>">Bug Board</a>
        </div>

        <div class="nav-right">
            <span class="instance-badge"><?= $instance_label ?></span>
            <span class="nav-user"><?= htmlspecialchars($user['username']) ?></span>
            <a href="/logout.php" class="btn btn-sm btn-outline">Logout</a>
        </div>
    </div>
</nav>
<main class="main-content">
