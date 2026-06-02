<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

require '../includes/db.php';
require '../includes/header.php';

$id = $_GET['id'] ?? $_POST['id'] ?? null;
if (!$id) {
    header('Location: dashboard.php');
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update') {
        $id_number = trim($_POST['id_number'] ?? '');
        $first_name = trim($_POST['first_name'] ?? '');
        $middle_name = trim($_POST['middle_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $barangay = trim($_POST['barangay'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $province = trim($_POST['province'] ?? '');
        $contact_number = trim($_POST['contact_number'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($first_name === '' || $last_name === '' || $barangay === '' || $city === '' || $province === '' || $contact_number === '' || $email === '') {
            $error = 'All required fields must be completed.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            $stmt = $pdo->prepare("
                UPDATE visitors
                SET id_number = ?, first_name = ?, middle_name = ?, last_name = ?, barangay = ?, city = ?, province = ?, contact_number = ?, email = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $id_number ?: null,
                $first_name,
                $middle_name ?: null,
                $last_name,
                $barangay,
                $city,
                $province,
                $contact_number,
                $email,
                $id
            ]);
            $message = 'Visitor record updated successfully.';
        }
    }

    if ($action === 'delete') {
        $pdo->prepare("DELETE FROM visit_logs WHERE visitor_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM visitors WHERE id = ?")->execute([$id]);
        header('Location: dashboard.php');
        exit;
    }
}

$stmt = $pdo->prepare("SELECT * FROM visitors WHERE id = ?");
$stmt->execute([$id]);
$visitor = $stmt->fetch();

if (!$visitor) {
    header('Location: dashboard.php');
    exit;
}
?>

<div class="window-shell">
    <div class="window-bar">
        <span>Edit Visitor Record</span>
        <div class="window-controls">
            <span></span><span></span><span></span>
        </div>
    </div>

    <div class="window-content">
        <div class="eyebrow">Record Management</div>
        <h2 class="section-title">Update or Delete Visitor</h2>
        <p class="muted mb-3">Use this page to modify stored visitor information.</p>

        <?php if ($message): ?>
            <div class="notice notice-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="notice notice-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="form-card mb-3">
            <div class="panel-titlebar" style="margin: -14px -14px 14px -14px;">
                <span>Visitor Details</span>
                <div class="window-controls"><span></span></div>
            </div>

            <input type="hidden" name="id" value="<?= htmlspecialchars($visitor['id']) ?>">
            <input type="hidden" name="action" value="update">

            <div class="form-group">
                <label for="id_number">ID Number</label>
                <input type="text" id="id_number" name="id_number" value="<?= htmlspecialchars($visitor['id_number']) ?>">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="first_name">First Name</label>
                    <input type="text" id="first_name" name="first_name" value="<?= htmlspecialchars($visitor['first_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="middle_name">Middle Name</label>
                    <input type="text" id="middle_name" name="middle_name" value="<?= htmlspecialchars($visitor['middle_name']) ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="last_name">Last Name</label>
                <input type="text" id="last_name" name="last_name" value="<?= htmlspecialchars($visitor['last_name']) ?>" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="barangay">Barangay</label>
                    <input type="text" id="barangay" name="barangay" value="<?= htmlspecialchars($visitor['barangay']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="city">City</label>
                    <input type="text" id="city" name="city" value="<?= htmlspecialchars($visitor['city']) ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label for="province">Province</label>
                <input type="text" id="province" name="province" value="<?= htmlspecialchars($visitor['province']) ?>" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="contact_number">Contact Number</label>
                    <input type="text" id="contact_number" name="contact_number" value="<?= htmlspecialchars($visitor['contact_number']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($visitor['email']) ?>" required>
                </div>
            </div>

            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <button type="submit" class="btn btn-primary">Update Record</button>
            </div>
        </form>

        <form method="POST" class="form-card" onsubmit="return confirm('Are you sure you want to delete this visitor and all related visit logs?');">
            <div class="panel-titlebar" style="margin: -14px -14px 14px -14px;">
                <span>Delete Record</span>
                <div class="window-controls"><span></span></div>
            </div>

            <input type="hidden" name="id" value="<?= htmlspecialchars($visitor['id']) ?>">
            <input type="hidden" name="action" value="delete">

            <p class="mb-2">This action will permanently remove the visitor and all associated visit logs.</p>
            <button type="submit" class="btn btn-ghost">Delete Visitor</button>
        </form>
    </div>
</div>

<?php require '../includes/footer.php'; ?>