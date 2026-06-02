<?php
require 'includes/db.php';
require 'includes/header.php';

$errors = [];
$success = false;
$visitor = null;
$logRecord = null;
$step = 'lookup';

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function getVisitorPrimaryKey(array $visitor) {
    if (isset($visitor['id']) && $visitor['id'] !== '') return $visitor['id'];
    if (isset($visitor['visitor_id']) && $visitor['visitor_id'] !== '') return $visitor['visitor_id'];
    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'lookup') {
        $idNumber = trim($_POST['id_number'] ?? '');

        if ($idNumber === '') {
            $errors[] = 'Please enter your USC ID number.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM visitors WHERE id_number = ?");
            $stmt->execute([$idNumber]);
            $visitor = $stmt->fetch();

            if (!$visitor) {
                $errors[] = 'No visitor record found for that ID number.';
            } else {
                $visitorPk = getVisitorPrimaryKey($visitor);

                if (!$visitorPk) {
                    $errors[] = 'Visitor primary key was not found. Please check your database structure.';
                } else {
                    $logStmt = $pdo->prepare("
                        SELECT * FROM visit_logs
                        WHERE visitor_id = ? AND time_out IS NULL
                        ORDER BY time_in DESC
                        LIMIT 1
                    ");
                    $logStmt->execute([$visitorPk]);
                    $logRecord = $logStmt->fetch();

                    if (!$logRecord) {
                        $errors[] = 'No active sign-in record found. You may already be signed out.';
                    } else {
                        $step = 'confirm';
                    }
                }
            }
        }
    }

    if ($action === 'signout') {
        $idNumber = trim($_POST['id_number'] ?? '');

        if ($idNumber === '') {
            $errors[] = 'Invalid sign-out request.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM visitors WHERE id_number = ?");
            $stmt->execute([$idNumber]);
            $visitor = $stmt->fetch();

            if (!$visitor) {
                $errors[] = 'Visitor record not found.';
            } else {
                $visitorPk = getVisitorPrimaryKey($visitor);

                if (!$visitorPk) {
                    $errors[] = 'Visitor primary key was not found. Please check your database structure.';
                } else {
                    $logStmt = $pdo->prepare("
                        SELECT * FROM visit_logs
                        WHERE visitor_id = ? AND time_out IS NULL
                        ORDER BY time_in DESC
                        LIMIT 1
                    ");
                    $logStmt->execute([$visitorPk]);
                    $logRecord = $logStmt->fetch();

                    if (!$logRecord) {
                        $errors[] = 'No active log record found for sign out.';
                    } else {
                        $logPk = $logRecord['id'] ?? $logRecord['log_id'] ?? null;

                        if (!$logPk) {
                            $errors[] = 'Visit log primary key was not found. Please check your visit_logs table.';
                        } else {
                            $now = new DateTime('now', new DateTimeZone('Asia/Manila'));

                            $update = $pdo->prepare("
                                UPDATE visit_logs
                                SET time_out = ?
                                WHERE " . (isset($logRecord['id']) ? "id" : "log_id") . " = ?
                            ");
                            $update->execute([$now->format('Y-m-d H:i:s'), $logPk]);

                            $success = true;
                            $timeOut = $now->format('F j, Y - g:i A');
                            $step = 'done';
                        }
                    }
                }
            }
        }
    }
}
?>

<div class="window-shell">
    <div class="window-bar">
        <span>Visitor Sign Out</span>
        <div class="window-controls">
            <span></span><span></span><span></span>
        </div>
    </div>

    <div class="window-content">
        <div class="eyebrow">Office Exit Logging</div>
        <h2 class="section-title">Sign Out Form</h2>
        <p class="muted mb-3">Enter your USC ID number to complete your exit record.</p>

        <?php if (!empty($errors)): ?>
            <div class="notice notice-error">
                <strong>Please correct the following:</strong>
                <ul style="padding-left: 18px; margin-top: 8px;">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($success && $visitor): ?>
            <div class="notice notice-success">
                <strong>Sign out successful.</strong><br>
                Goodbye, <?= e(trim(($visitor['first_name'] ?? '') . ' ' . ($visitor['last_name'] ?? ''))) ?><br>
                Time Out: <?= e($timeOut ?? '') ?>
                <div class="mt-2">
                    <a href="index.php" class="btn btn-secondary">Return to Home</a>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($step === 'lookup'): ?>
            <form method="POST" class="form-card">
                <div class="panel-titlebar" style="margin: -14px -14px 14px -14px;">
                    <span>ID Lookup</span>
                    <div class="window-controls"><span></span></div>
                </div>

                <input type="hidden" name="action" value="lookup">

                <div class="form-group">
                    <label for="id_number">USC ID Number</label>
                    <input type="text" id="id_number" name="id_number" placeholder="Enter your USC ID number" required>
                </div>

                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                    <button type="submit" class="btn btn-primary">Find Active Visit</button>
                    <a href="index.php" class="btn btn-ghost">Cancel</a>
                </div>
            </form>
        <?php endif; ?>

        <?php if ($step === 'confirm' && $visitor && $logRecord): ?>
            <div class="table-card mb-3">
                <div class="panel-titlebar" style="margin: -14px -14px 14px -14px;">
                    <span>Active Visit Record</span>
                    <div class="window-controls"><span></span></div>
                </div>

                <table>
                    <tr>
                        <th>ID Number</th>
                        <td><?= e($visitor['id_number'] ?? 'N/A') ?: 'N/A' ?></td>
                    </tr>
                    <tr>
                        <th>Complete Name</th>
                        <td><?= e(trim(($visitor['first_name'] ?? '') . ' ' . ($visitor['middle_name'] ?? '') . ' ' . ($visitor['last_name'] ?? ''))) ?></td>
                    </tr>
                    <tr>
                        <th>Time In</th>
                        <td><?= e(isset($logRecord['time_in']) ? date('F j, Y - g:i A', strtotime($logRecord['time_in'])) : '') ?></td>
                    </tr>
                    <tr>
                        <th>Log Date</th>
                        <td><?= e($logRecord['log_date'] ?? '') ?></td>
                    </tr>
                </table>
            </div>

            <form method="POST" class="form-card">
                <div class="panel-titlebar" style="margin: -14px -14px 14px -14px;">
                    <span>Confirmation</span>
                    <div class="window-controls"><span></span></div>
                </div>

                <input type="hidden" name="action" value="signout">
                <input type="hidden" name="id_number" value="<?= e($visitor['id_number'] ?? '') ?>">

                <p class="mb-2">Click the button below to confirm that you are leaving the office now.</p>

                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                    <button type="submit" class="btn btn-primary">Confirm Sign Out</button>
                    <a href="signout.php" class="btn btn-ghost">Search Again</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require 'includes/footer.php'; ?>