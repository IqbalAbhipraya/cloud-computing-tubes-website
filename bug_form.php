<?php
// bug_form.php — Create + Edit bug (same form; ?id= for edit)

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/config.php';
require_login();

$user = current_user();

$id  = isset($_GET['id']) ? (int) $_GET['id'] : null;
$bug = null;

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM bugs WHERE id = ?');
    $stmt->execute([$id]);
    $bug = $stmt->fetch();
    if (!$bug) {
        header('Location: /bugs.php');
        exit;
    }
}

// Fetch users for "Assigned To" dropdown — display full name
$users_stmt = $pdo->query('SELECT id, name FROM users ORDER BY name');
$all_users  = $users_stmt->fetchAll();

// POST handler

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title']       ?? '');
    $description = trim($_POST['description'] ?? '');
    $severity    = $_POST['severity']    ?? '';
    $status      = $_POST['status']      ?? 'Open';
    $assigned_to = ($_POST['assigned_to'] ?? '') !== '' ? (int) $_POST['assigned_to'] : null;

    $valid_severities = ['Low', 'Medium', 'High', 'Critical'];
    $valid_statuses   = ['Open', 'In Progress', 'Resolved'];

    if ($title === '') {
        $errors[] = 'Title is required.';
    }
    if (!in_array($severity, $valid_severities, true)) {
        $errors[] = 'Please select a valid severity.';
    }
    if (!in_array($status, $valid_statuses, true)) {
        $errors[] = 'Please select a valid status.';
    }

    if (empty($errors)) {
        if ($id) {
            $pdo->prepare(
                'UPDATE bugs SET title=?, description=?, severity=?, status=?, assigned_to=? WHERE id=?'
            )->execute([$title, $description, $severity, $status, $assigned_to, $id]);
        } else {
            $pdo->prepare(
                'INSERT INTO bugs (title, description, severity, status, reported_by, assigned_to) VALUES (?,?,?,?,?,?)'
            )->execute([$title, $description, $severity, $status, $user['id'], $assigned_to]);
        }
        header('Location: /bugs.php?saved=1');
        exit;
    }

    $bug = [
        'id'          => $id,
        'title'       => $title,
        'description' => $description,
        'severity'    => $severity,
        'status'      => $status,
        'assigned_to' => $assigned_to,
    ];
}

$is_edit          = (bool) $id;
$page_title       = ($is_edit ? 'Edit Bug' : 'Report New Bug') . ' — Bug Bounty Board';
$page_description = $is_edit ? 'Edit an existing bug report.' : 'Submit a new bug to the board.';
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<div class="container container-narrow">
    <div class="page-header">
        <div>
            <a href="/bugs.php" class="back-link">← Back to Bug Board</a>
            <h1 class="page-title"><?= $is_edit ? 'Edit Bug #' . $id : 'Report New Bug' ?></h1>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <strong>⚠️ Please fix the following:</strong>
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?= htmlspecialchars($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="card">
        <form method="POST" action="" class="bug-form">
            <div class="form-group">
                <label for="bug-title">Title <span class="required">*</span></label>
                <input
                    type="text"
                    id="bug-title"
                    name="title"
                    required
                    maxlength="150"
                    placeholder="Short, descriptive bug title…"
                    value="<?= htmlspecialchars($bug['title'] ?? '') ?>"
                >
            </div>

            <div class="form-group">
                <label for="bug-description">Description</label>
                <textarea
                    id="bug-description"
                    name="description"
                    rows="5"
                    placeholder="Steps to reproduce, expected vs actual behaviour…"
                ><?= htmlspecialchars($bug['description'] ?? '') ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="bug-severity">Severity <span class="required">*</span></label>
                    <select id="bug-severity" name="severity" required class="form-select">
                        <option value="">— Select Severity —</option>
                        <?php foreach (['Low', 'Medium', 'High', 'Critical'] as $sv): ?>
                            <option value="<?= $sv ?>" <?= ($bug['severity'] ?? '') === $sv ? 'selected' : '' ?>><?= $sv ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="bug-status">Status <span class="required">*</span></label>
                    <select id="bug-status" name="status" required class="form-select">
                        <?php foreach (['Open', 'In Progress', 'Resolved'] as $s): ?>
                            <option value="<?= $s ?>" <?= ($bug['status'] ?? 'Open') === $s ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="bug-assigned">Assigned To</label>
                <select id="bug-assigned" name="assigned_to" class="form-select">
                    <option value="">— Unassigned —</option>
                    <?php foreach ($all_users as $u): ?>
                        <option value="<?= $u['id'] ?>" <?= ($bug['assigned_to'] ?? null) == $u['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($u['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-actions">
                <a href="/bugs.php" class="btn btn-outline">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <?= $is_edit ? 'Save Changes' : 'Submit Bug' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
