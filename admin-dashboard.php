<?php
include 'includes/auth.php';
include 'includes/db.php';
requireLogin();
if ($_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

// Load dashboard statistics
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role='student'");
$studentCount = $stmt->fetch()['count'];

$stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role='counselor'");
$counselorCount = $stmt->fetch()['count'];

$stmt = $pdo->query("SELECT COUNT(*) as count FROM assessments");
$assessmentCount = $stmt->fetch()['count'];

$stmt = $pdo->query("SELECT COUNT(*) as count FROM bookings WHERE status='pending'");
$pendingBookings = $stmt->fetch()['count'];

// Get recent registrations
$stmt = $pdo->query("SELECT id, full_name, email, role, created_at FROM users ORDER BY created_at DESC LIMIT 10");
$recentUsers = $stmt->fetchAll();

// Get all users
$stmt = $pdo->query("SELECT id, full_name, email, role, created_at FROM users ORDER BY created_at DESC");
$allUsers = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="page-container">
    <h1 class="section-title mb-8">Administrator Dashboard</h1>

    <!-- Summary Cards -->
    <div class="grid grid-4 mb-8">
        <div class="card text-center">
            <div style="font-size: 1.5rem; font-weight: 700;"><?= $studentCount ?></div>
            <div class="text-xs text-muted">Total Students</div>
        </div>
        <div class="card text-center">
            <div style="font-size: 1.5rem; font-weight: 700;"><?= $counselorCount ?></div>
            <div class="text-xs text-muted">Counselors</div>
        </div>
        <div class="card text-center">
            <div style="font-size: 1.5rem; font-weight: 700;"><?= $assessmentCount ?></div>
            <div class="text-xs text-muted">Assessments Completed</div>
        </div>
        <div class="card text-center">
            <div style="font-size: 1.5rem; font-weight: 700; color: var(--warning);"><?= $pendingBookings ?></div>
            <div class="text-xs text-muted">Pending Bookings</div>
        </div>
    </div>

    <!-- Recent Registrations -->
    <div class="card mb-8">
        <h2 style="font-size: 1.125rem; font-weight: 700; margin-bottom: 1rem;">Recent Registrations</h2>
        <table>
            <thead>
                <tr><th>Name</th><th>Email</th><th>Role</th><th>Registered</th></tr>
            </thead>
            <tbody>
                <?php foreach ($recentUsers as $user): ?>
                    <tr>
                        <td class="font-semibold"><?= htmlspecialchars($user['full_name']) ?></td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td><span class="badge" style="background: <?= $user['role'] === 'admin' ? '#dc2626' : ($user['role'] === 'counselor' ? '#2563eb' : '#059669') ?>; color: white; padding: 0.25rem 0.75rem; border-radius: 0.25rem;"><?= ucfirst($user['role']) ?></span></td>
                        <td class="text-sm text-muted"><?= date('Y-m-d H:i', strtotime($user['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- All Users Management -->
    <div class="card">
        <h2 style="font-size: 1.125rem; font-weight: 700; margin-bottom: 1rem;">All Users (<?= count($allUsers) ?>)</h2>
        <table>
            <thead>
                <tr><th>Name</th><th>Email</th><th>Role</th><th>Member Since</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($allUsers as $user): ?>
                    <tr>
                        <td class="font-semibold"><?= htmlspecialchars($user['full_name']) ?></td>
                        <td class="text-sm"><?= htmlspecialchars($user['email']) ?></td>
                        <td>
                            <span class="badge" style="background: <?= $user['role'] === 'admin' ? '#dc2626' : ($user['role'] === 'counselor' ? '#2563eb' : '#059669') ?>; color: white; padding: 0.25rem 0.75rem; border-radius: 0.25rem;">
                                <?= ucfirst($user['role']) ?>
                            </span>
                        </td>
                        <td class="text-sm text-muted"><?= date('Y-m-d', strtotime($user['created_at'])) ?></td>
                        <td>
                            <a href="#" class="btn btn-outline btn-sm">View</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($allUsers)): ?>
                    <tr><td colspan="5" class="text-muted text-center">No users registered.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
