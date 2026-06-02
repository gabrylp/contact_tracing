<?php
require 'includes/db.php';
require 'includes/header.php';

$errors = [];
$success = false;
$formData = [];

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function generateGuestId(PDO $pdo) {
    do {
        $guestId = 'GUEST-' . date('Ymd') . '-' . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);

        $check = $pdo->prepare("SELECT COUNT(*) FROM visitors WHERE id_number = ?");
        $check->execute([$guestId]);
        $exists = $check->fetchColumn() > 0;
    } while ($exists);

    return $guestId;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = array_map('trim', [
        'id_number'      => $_POST['id_number'] ?? '',
        'first_name'     => $_POST['first_name'] ?? '',
        'middle_name'    => $_POST['middle_name'] ?? '',
        'last_name'      => $_POST['last_name'] ?? '',
        'barangay'       => $_POST['barangay'] ?? '',
        'city'           => $_POST['city'] ?? '',
        'province'       => $_POST['province'] ?? '',
        'contact_number' => $_POST['contact_number'] ?? '',
        'email'          => $_POST['email'] ?? '',
    ]);

    if (empty($formData['first_name'])) $errors[] = 'First name is required.';
    if (empty($formData['last_name'])) $errors[] = 'Last name is required.';
    if (empty($formData['barangay'])) $errors[] = 'Barangay is required.';
    if (empty($formData['city'])) $errors[] = 'City/Town is required.';
    if (empty($formData['province'])) $errors[] = 'Province is required.';
    if (empty($formData['contact_number'])) $errors[] = 'Contact number is required.';

    if (empty($formData['email'])) {
        $errors[] = 'Email address is required.';
    } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (!empty($formData['id_number'])) {
        $chk = $pdo->prepare("SELECT COUNT(*) FROM visitors WHERE id_number = ?");
        $chk->execute([$formData['id_number']]);
        if ($chk->fetchColumn() > 0) {
            $errors[] = 'That ID number is already registered. Please use the Sign In page instead.';
        }
    }

    if (empty($errors)) {
        if (empty($formData['id_number'])) {
            $formData['id_number'] = generateGuestId($pdo);
            $generatedGuestId = true;
        } else {
            $generatedGuestId = false;
        }

        $stmt = $pdo->prepare("
            INSERT INTO visitors (id_number, first_name, middle_name, last_name, barangay, city, province, contact_number, email)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $formData['id_number'],
            $formData['first_name'],
            $formData['middle_name'] ?: null,
            $formData['last_name'],
            $formData['barangay'],
            $formData['city'],
            $formData['province'],
            $formData['contact_number'],
            $formData['email'],
        ]);

        $visitorId = $pdo->lastInsertId();

        $now = new DateTime('now', new DateTimeZone('Asia/Manila'));
        $logStmt = $pdo->prepare("
            INSERT INTO visit_logs (visitor_id, time_in, log_date)
            VALUES (?, ?, ?)
        ");
        $logStmt->execute([
            $visitorId,
            $now->format('Y-m-d H:i:s'),
            $now->format('Y-m-d')
        ]);

        $success = true;
        $timeIn = $now->format('F j, Y - g:i A');
        $fullName = trim($formData['first_name'] . ' ' . $formData['last_name']);
        $assignedId = $formData['id_number'];
        $formData = [];
    }
}

$val = fn($key) => e($formData[$key] ?? '');
?>

<div class="window-shell">
    <div class="window-bar">
        <span>Register Visitor</span>
        <div class="window-controls">
            <span></span><span></span><span></span>
        </div>
    </div>

    <div class="window-content">
        <div class="eyebrow">New Entry Record</div>
        <h2 class="section-title">Visitor Registration Form</h2>
        <p class="muted mb-3">Complete the required information below to register and sign in.</p>

        <?php if ($success): ?>
            <div class="notice notice-success">
                <strong>Registration successful.</strong><br>
                Visitor: <?= e($fullName) ?><br>
                Assigned ID: <?= e($assignedId) ?><br>
                Time In: <?= e($timeIn) ?>
                <?php if (!empty($generatedGuestId)): ?>
                    <p style="margin-top:10px;">
                        Please remember your assigned guest ID. You will use this ID the next time you sign in or sign out.
                    </p>
                <?php endif; ?>
                <div class="mt-2">
                    <a href="index.php" class="btn btn-secondary">Return to Home</a>
                </div>
            </div>
        <?php endif; ?>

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

        <?php if (!$success): ?>
        <form method="POST" class="form-card" novalidate>
            <div class="panel-titlebar" style="margin: -14px -14px 14px -14px;">
                <span>Visitor Information</span>
                <div class="window-controls"><span></span></div>
            </div>

            <div class="form-group">
                <label for="id_number">USC ID Number (optional)</label>
                <input type="text" id="id_number" name="id_number" value="<?= $val('id_number') ?>">
                <small class="muted">If left blank, the system will automatically assign a Guest ID.</small>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="first_name">First Name *</label>
                    <input type="text" id="first_name" name="first_name" value="<?= $val('first_name') ?>" required>
                </div>
                <div class="form-group">
                    <label for="middle_name">Middle Name</label>
                    <input type="text" id="middle_name" name="middle_name" value="<?= $val('middle_name') ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="last_name">Last Name *</label>
                <input type="text" id="last_name" name="last_name" value="<?= $val('last_name') ?>" required>
            </div>

            <hr>

            <div class="form-row">
                <div class="form-group">
                    <label for="barangay">Barangay *</label>
                    <input type="text" id="barangay" name="barangay" value="<?= $val('barangay') ?>" required>
                </div>
                <div class="form-group">
                    <label for="city">City / Town *</label>
                    <input type="text" id="city" name="city" value="<?= $val('city') ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label for="province">Province *</label>
                <input type="text" id="province" name="province" value="<?= $val('province') ?>" required>
            </div>

            <hr>

            <div class="form-row">
                <div class="form-group">
                    <label for="contact_number">Contact Number *</label>
                    <input type="text" id="contact_number" name="contact_number" value="<?= $val('contact_number') ?>" required>
                </div>
                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email" value="<?= $val('email') ?>" required>
                </div>
            </div>

            <div class="mt-2" style="display:flex; gap:10px; flex-wrap:wrap;">
                <button type="submit" class="btn btn-primary">Save and Sign In</button>
                <a href="index.php" class="btn btn-ghost">Cancel</a>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>

<?php require 'includes/footer.php'; ?>