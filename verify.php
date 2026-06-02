<?php
require 'includes/db.php';
require 'includes/header.php';

$errors = [];
$success = false;
$visitor = null;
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
            $errors[] = 'Please enter your ID number.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM visitors WHERE id_number = ?");
            $stmt->execute([$idNumber]);
            $visitor = $stmt->fetch();

            if ($visitor) {
                $step = 'confirm';
            } else {
                $errors[] = 'No record found for that ID number. Please register first.';
            }
        }
    }

    if ($action === 'signin') {
        $idNumber = trim($_POST['id_number'] ?? '');

        if ($idNumber === '') {
            $errors[] = 'Invalid sign-in request.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM visitors WHERE id_number = ?");
            $stmt->execute([$idNumber]);
            $visitor = $stmt->fetch();

            if ($visitor) {
                $visitorPk = getVisitorPrimaryKey($visitor);

                if (!$visitorPk) {
                    $errors[] = 'Visitor primary key was not found. Please check your database structure.';
                    $step = 'confirm';
                } else {
                    $openLog = $pdo->prepare("
                        SELECT * FROM visit_logs
                        WHERE visitor_id = ? AND time_out IS NULL
                        ORDER BY time_in DESC
                        LIMIT 1
                    ");
                    $openLog->execute([$visitorPk]);
                    $existingLog = $openLog->fetch();

                    if ($existingLog) {
                        $errors[] = 'You are already signed in. Please sign out first before signing in again.';
                        $step = 'confirm';
                    } else {
                        $now = new DateTime('now', new DateTimeZone('Asia/Manila'));
                        $logStmt = $pdo->prepare("
                            INSERT INTO visit_logs (visitor_id, time_in, log_date)
                            VALUES (?, ?, ?)
                        ");
                        $logStmt->execute([
                            $visitorPk,
                            $now->format('Y-m-d H:i:s'),
                            $now->format('Y-m-d')
                        ]);

                        $success = true;
                        $timeIn = $now->format('F j, Y - g:i A');
                        $step = 'done';
                    }
                }
            } else {
                $errors[] = 'Visitor record not found.';
            }
        }
    }
}
?>

<div class="window-shell">
    <div class="window-bar">
        <span>Returning Visitor Sign In</span>
        <div class="window-controls">
            <span></span><span></span><span></span>
        </div>
    </div>

    <div class="window-content">
        <div class="eyebrow">Returning User Access</div>
        <h2 class="section-title">Retrieve Record and Sign In</h2>
        <p class="muted mb-3">Enter your ID number to load your saved information.</p>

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
                <strong>Sign in successful.</strong><br>
                Welcome back, <?= e(($visitor['first_name'] ?? '') . ' ' . ($visitor['last_name'] ?? '')) ?><br>
                Time In: <?= e($timeIn ?? '') ?>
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
                    <label for="id_number">ID Number</label>
                    <input type="text" id="id_number" name="id_number" placeholder="Enter your ID number" required>
                </div>

                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                    <button type="submit" class="btn btn-primary">Retrieve Record</button>
                    <a href="index.php" class="btn btn-ghost">Cancel</a>
                </div>
            </form>
        <?php endif; ?>

        <?php if ($step === 'confirm' && $visitor): ?>
            <div class="table-card mb-3">
                <div class="panel-titlebar" style="margin: -14px -14px 14px -14px;">
                    <span>Retrieved Visitor Information</span>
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
                        <th>Address</th>
                        <td><?= e(($visitor['barangay'] ?? '') . ', ' . ($visitor['city'] ?? '') . ', ' . ($visitor['province'] ?? '')) ?></td>
                    </tr>
                    <tr>
                        <th>Contact Number</th>
                        <td><?= e($visitor['contact_number'] ?? '') ?></td>
                    </tr>
                    <tr>
                        <th>Email</th>
                        <td><?= e($visitor['email'] ?? '') ?></td>
                    </tr>
                </table>
            </div>

            <form method="POST" class="form-card">
                <div class="panel-titlebar" style="margin: -14px -14px 14px -14px;">
                    <span>Confirmation</span>
                    <div class="window-controls"><span></span></div>
                </div>

                <input type="hidden" name="action" value="signin">
                <input type="hidden" name="id_number" value="<?= e($visitor['id_number'] ?? '') ?>">

                <p class="mb-2">Please confirm that the information displayed above is correct before signing in.</p>

                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                    <button type="submit" class="btn btn-primary">Confirm and Sign In</button>
                    <a href="verify.php" class="btn btn-ghost">Search Again</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require 'includes/footer.php'; ?>