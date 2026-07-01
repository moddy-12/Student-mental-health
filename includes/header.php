<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$current_page = basename($_SERVER['PHP_SELF']);
$is_logged_in = isset($_SESSION['user_id']);
$user_role = $_SESSION['role'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Mental Health Support</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="navbar-inner">
        <a href="index.php" class="brand">🏥 MH Support</a>
        <div class="nav-links flex gap-2">
            <a href="index.php" class="<?= $current_page === 'index.php' ? 'active' : '' ?>">Home</a>
            
            <?php if (!$is_logged_in): ?>
                <a href="login.php" class="<?= $current_page === 'login.php' ? 'active' : '' ?>">Login</a>
                <a href="registration.php" class="<?= $current_page === 'registration.php' ? 'active' : '' ?>">Register</a>
            <?php endif; ?>

            <?php if ($is_logged_in && $user_role === 'student'): ?>
                <a href="student-dashboard.php" class="<?= $current_page === 'student-dashboard.php' ? 'active' : '' ?>">Dashboard</a>
                <a href="assessment.php" class="<?= $current_page === 'assessment.php' ? 'active' : '' ?>">Assessment</a>
                <a href="resources.php" class="<?= $current_page === 'resources.php' ? 'active' : '' ?>">Resources</a>
                <a href="connect.php" class="<?= $current_page === 'connect.php' ? 'active' : '' ?>">Contact Counselor</a>
                <a href="logout.php" style="color: var(--destructive);">Logout</a>
            <?php endif; ?>

            <?php if ($is_logged_in && ($user_role === 'counselor' || $user_role === 'admin')): ?>
                <a href="dashboard.php" class="<?= $current_page === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a>
                <?php if ($user_role === 'admin'): ?>
                    <a href="admin-dashboard.php" class="<?= $current_page === 'admin-dashboard.php' ? 'active' : '' ?>">Admin Panel</a>
                <?php endif; ?>
                <a href="logout.php" style="color: var(--destructive);">Logout (<?= htmlspecialchars($_SESSION['user_name']) ?>)</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
