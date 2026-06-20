<?php
// bugs.php — Bug board: list, filter, delete, status update

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/config.php';
require_login();

$user = current_user();

// POST actions

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare('DELETE FROM bugs WHERE id = ?')->execute([$id]);
        }
        header('Location: /bugs.php?deleted=1');
        exit;
    }

    if ($action === 'status') {
        $id     = (int) ($_POST['id']     ?? 0);
        $status = $_POST['status'] ?? '';
        $allowed = ['Open', 'In Progress', 'Resolved'];
        if ($id > 0 && in_array($status, $allowed, true)) {
            $pdo->prepare('UPDATE bugs SET status = ? WHERE id = ?')->execute([$status, $id]);
        }
        $qs = http_build_query(array_filter([
            'status'   => $_POST['filter_status']   ?? '',
            'severity' => $_POST['filter_severity'] ?? '',
        ]));
        header('Location: /bugs.php' . ($qs ? "?{$qs}" : ''));
        exit;
    }
}

// GET filters

$filter_status   = $_GET['status']   ?? '';
$filter_severity = $_GET['severity'] ?? '';

$where  = [];
$params = [];

$valid_statuses   = ['Open', 'In Progress', 'Resolved'];
$valid_severities = ['Low', 'Medium', 'High', 'Critical'];

if (in_array($filter_status, $valid_statuses, true)) {
    $where[]  = 'b.status = ?';
    $params[] = $filter_status;
}
if (in_array($filter_severity, $valid_severities, true)) {
    $where[]  = 'b.severity = ?';
    $params[] = $filter_severity;
}

$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare(
    "SELECT b.id, b.title, b.description, b.severity, b.status, b.created_at,
            u1.name AS reporter, u2.name AS assignee
     FROM bugs b
     JOIN users u1 ON u1.id = b.reported_by
     LEFT JOIN users u2 ON u2.id = b.assigned_to
     {$where_sql}
     ORDER BY
         FIELD(b.severity, 'Critical','High','Medium','Low'),
         b.created_at DESC"
);
$stmt->execute($params);
$bugs = $stmt->fetchAll();

$page_title       = 'Bug Board — Bug Bounty Board';
$page_description = 'View, filter, and manage all reported bugs.';
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<div class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title">Bug Board</h1>
            <p class="page-subtitle"><?= count($bugs) ?> bug<?= count($bugs) !== 1 ? 's' : '' ?> found<?= ($filter_status || $filter_severity) ? ' (filtered)' : '' ?></p>
        </div>
        <a href="/bug_form.php" class="btn btn-primary">+ Report Bug</a>
    </div>

    <?php if (!empty($_GET['deleted'])): ?>
        <div class="alert alert-success">Bug deleted successfully.</div>
    <?php endif; ?>
    <?php if (!empty($_GET['saved'])): ?>
        <div class="alert alert-success">Bug saved successfully.</div>
    <?php endif; ?>

    <!-- Filter Form -->
    <form method="GET" action="" class="filter-form card">
        <div class="filter-row">
            <div class="filter-group">
                <label for="filter-status">Status</label>
                <select id="filter-status" name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <?php foreach (['Open', 'In Progress', 'Resolved'] as $s): ?>
                        <option value="<?= $s ?>" <?= $filter_status === $s ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label for="filter-severity">Severity</label>
                <select id="filter-severity" name="severity" class="form-select">
                    <option value="">All Severities</option>
                    <?php foreach (['Critical', 'High', 'Medium', 'Low'] as $sv): ?>
                        <option value="<?= $sv ?>" <?= $filter_severity === $sv ? 'selected' : '' ?>><?= $sv ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="/bugs.php" class="btn btn-outline">Clear</a>
            </div>
        </div>
    </form>

    <!-- Bugs Table -->
    <div class="card">
        <?php if (empty($bugs)): ?>
            <div class="empty-state">
                <p>No bugs match your filters. <a href="/bugs.php">Clear filters</a> or <a href="/bug_form.php">report one.</a></p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Title</th>
                            <th>Severity</th>
                            <th>Status</th>
                            <th>Reporter</th>
                            <th>Assignee</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bugs as $bug): ?>
                        <tr>
                            <td class="text-muted">#<?= $bug['id'] ?></td>
                            <td>
                                <a href="/bug_form.php?id=<?= $bug['id'] ?>" class="bug-link">
                                    <?= htmlspecialchars($bug['title']) ?>
                                </a>
                                <?php if ($bug['description']): ?>
                                    <?php 
                                        $desc = $bug['description'];
                                        $preview = (strlen($desc) > 80) ? substr($desc, 0, 77) . '…' : $desc;
                                    ?>
                                    <p class="bug-desc-preview text-muted"><?= htmlspecialchars($preview) ?></p>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-severity-<?= strtolower($bug['severity']) ?>">
                                    <?= $bug['severity'] ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" action="?action=status" class="inline-form">
                                    <input type="hidden" name="id" value="<?= $bug['id'] ?>">
                                    <input type="hidden" name="filter_status"   value="<?= htmlspecialchars($filter_status) ?>">
                                    <input type="hidden" name="filter_severity" value="<?= htmlspecialchars($filter_severity) ?>">
                                    <select name="status" class="status-select badge badge-status-<?= strtolower(str_replace(' ', '-', $bug['status'])) ?>" onchange="this.form.submit()" title="Change status">
                                        <?php foreach (['Open', 'In Progress', 'Resolved'] as $s): ?>
                                            <option value="<?= $s ?>" <?= $bug['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <noscript><button type="submit" class="btn btn-sm">Update</button></noscript>
                                </form>
                            </td>
                            <td><?= htmlspecialchars($bug['reporter']) ?></td>
                            <td><?= $bug['assignee'] ? htmlspecialchars($bug['assignee']) : '<span class="text-muted">—</span>' ?></td>
                            <td class="text-muted nowrap"><?= date('d M Y', strtotime($bug['created_at'])) ?></td>
                            <td class="actions-cell">
                                <a href="/bug_form.php?id=<?= $bug['id'] ?>" class="btn btn-sm btn-outline" title="Edit">Edit</a>
                                <form method="POST" action="?action=delete" class="inline-form" onsubmit="return confirm('Delete this bug? This cannot be undone.');">
                                    <input type="hidden" name="id" value="<?= $bug['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" title="Delete">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
