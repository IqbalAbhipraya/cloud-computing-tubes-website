<?php
// dashboard.php — Main menu after login

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/config.php';
require_login();

$user = current_user();

// All team members for the cards section
$team_stmt = $pdo->query('SELECT username, name, nim FROM users ORDER BY id');
$team = $team_stmt->fetchAll();

// Quick stats
$stats = [];
foreach (['Open', 'In Progress', 'Resolved'] as $status) {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM bugs WHERE status = ?');
    $stmt->execute([$status]);
    $stats[$status] = (int) $stmt->fetchColumn();
}
$total = array_sum($stats);

// Recent bugs (last 5)
$recent_stmt = $pdo->query(
    'SELECT b.id, b.title, b.severity, b.status, b.created_at, u.name AS reporter
     FROM bugs b
     JOIN users u ON u.id = b.reported_by
     ORDER BY b.created_at DESC
     LIMIT 5'
);
$recent_bugs = $recent_stmt->fetchAll();

$page_title       = 'Dashboard — Bug Bounty Board';
$page_description = 'Overview of all bug reports and quick stats.';
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<div class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title">Dashboard</h1>
            <p class="page-subtitle">Welcome back, <?= htmlspecialchars($user['username']) ?></p>
        </div>
        <a href="/bug_form.php" class="btn btn-primary">+ New Bug</a>
    </div>

    <!-- Team Cards -->
    <div class="team-section">
        <p class="team-section-title">Team Members</p>
        <div class="team-grid">
            <?php foreach ($team as $member): ?>
            <div class="team-card">
                <span class="team-card-watermark"><?= htmlspecialchars($member['username']) ?></span>
                <div class="team-card-name"><?= htmlspecialchars($member['name']) ?></div>
                <div class="team-card-meta">
                    <span class="team-card-username"><?= htmlspecialchars($member['username']) ?></span>
                    <span class="team-card-nim"><?= htmlspecialchars($member['nim']) ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card stat-total">
            <span class="material-symbols-rounded stat-icon">dataset</span>
            <div class="stat-label">Total</div>
            <div class="stat-number"><?= $total ?></div>
        </div>
        <div class="stat-card stat-open">
            <span class="material-symbols-rounded stat-icon">bug_report</span>
            <div class="stat-label">Open</div>
            <div class="stat-number"><?= $stats['Open'] ?></div>
        </div>
        <div class="stat-card stat-progress">
            <span class="material-symbols-rounded stat-icon">pending</span>
            <div class="stat-label">In Progress</div>
            <div class="stat-number"><?= $stats['In Progress'] ?></div>
        </div>
        <div class="stat-card stat-resolved">
            <span class="material-symbols-rounded stat-icon">task_alt</span>
            <div class="stat-label">Resolved</div>
            <div class="stat-number"><?= $stats['Resolved'] ?></div>
        </div>
    </div>

    <!-- Recent Bugs -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Recent Bugs</span>
            <a href="/bugs.php" class="btn btn-sm btn-outline">View All</a>
        </div>
        <?php if (empty($recent_bugs)): ?>
            <div class="empty-state">
                <p>No bugs reported yet. <a href="/bug_form.php">Report the first one.</a></p>
            </div>
        <?php else: ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Title</th>
                        <th>Severity</th>
                        <th>Status</th>
                        <th>Reporter</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_bugs as $bug): ?>
                    <tr>
                        <td class="text-muted"><?= $bug['id'] ?></td>
                        <td>
                            <a href="/bug_form.php?id=<?= $bug['id'] ?>" class="bug-link">
                                <?= htmlspecialchars($bug['title']) ?>
                            </a>
                        </td>
                        <td><span class="badge badge-severity-<?= strtolower($bug['severity']) ?>"><?= $bug['severity'] ?></span></td>
                        <td><span class="badge badge-status-<?= strtolower(str_replace(' ', '-', $bug['status'])) ?>"><?= $bug['status'] ?></span></td>
                        <td class="text-muted"><?= htmlspecialchars($bug['reporter']) ?></td>
                        <td class="text-muted"><?= date('d M Y', strtotime($bug['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- Quick Nav -->
    <div class="quick-nav-grid">
        <a href="/bugs.php" class="quick-nav-card">
            <span class="quick-nav-label">Bug Board</span>
            <span class="quick-nav-desc">View and manage all reports</span>
        </a>
        <a href="/bug_form.php" class="quick-nav-card">
            <span class="quick-nav-label">Report a Bug</span>
            <span class="quick-nav-desc">Submit a new issue</span>
        </a>
        <a href="/bugs.php?status=Open" class="quick-nav-card">
            <span class="quick-nav-label">Open Issues</span>
            <span class="quick-nav-desc"><?= $stats['Open'] ?> bug<?= $stats['Open'] !== 1 ? 's' : '' ?> need attention</span>
        </a>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
