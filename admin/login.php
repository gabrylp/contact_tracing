<?php
session_start();

if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: dashboard.php');
    exit;
}

require '../includes/header.php';

$error = '';

$valid_username = 'admin';
$valid_password = 'admin123';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === $valid_username && $password === $valid_password) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $username;
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Invalid admin username or password.';
    }
}
?>

<div class="window-shell" style="max-width: 540px; margin: 0 auto;">
    <div class="window-bar">
        <span>Administrator Login</span>
        <div class="window-controls">
            <span></span><span></span><span></span>
        </div>
    </div>

    <div class="window-content">
        <div class="eyebrow">Restricted Access</div>
        <h2 class="section-title">Admin Sign In</h2>
        <p class="muted mb-3">Only authorized personnel may access the administration module.</p>

        <?php if (!empty($error)): ?>
            <div class="notice notice-error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="form-card">
            <div class="panel-titlebar" style="margin: -14px -14px 14px -14px;">
                <span>Credentials</span>
                <div class="window-controls"><span></span></div>
            </div>

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>

            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <button type="submit" class="btn btn-primary">Login</button>
            </div>
        </form>
    </div>
</div>

<?php require '../includes/footer.php'; ?>