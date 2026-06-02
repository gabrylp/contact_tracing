<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$currentPage = basename($_SERVER['PHP_SELF']);
$isAdminArea = strpos($_SERVER['PHP_SELF'], '/admin/') !== false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>USC CpE Contact Tracing System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/contact-tracing/assets/styles.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a href="/contact-tracing/index.php" class="brand" aria-label="USC Contact Tracing home">
            <div class="brand-mark"><span>C</span></div>
            <div class="brand-text">
                <h1>USC Contact Tracing</h1>
                <p>Department of Computer Engineering</p>
            </div>
        </a>
        <nav class="nav-links" aria-label="Main navigation">
            <?php if ($isAdminArea && isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true): ?>
                <a href="/contact-tracing/admin/dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : ''; ?>">Dashboard</a>
                <a href="/contact-tracing/index.php">Visitor Portal</a>
                <a href="/contact-tracing/admin/logout.php">Logout</a>
            <?php else: ?>
                <a href="/contact-tracing/index.php" class="<?= $currentPage === 'index.php' ? 'active' : ''; ?>">Home</a>
                <a href="/contact-tracing/register.php" class="<?= $currentPage === 'register.php' ? 'active' : ''; ?>">Register</a>
                <a href="/contact-tracing/verify.php" class="<?= $currentPage === 'verify.php' ? 'active' : ''; ?>">Sign In</a>
                <a href="/contact-tracing/signout.php" class="<?= $currentPage === 'signout.php' ? 'active' : ''; ?>">Sign Out</a>
                <a href="/contact-tracing/admin/login.php" class="<?= $currentPage === 'login.php' ? 'active' : ''; ?>">Admin</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="main-content">
    <div class="container">