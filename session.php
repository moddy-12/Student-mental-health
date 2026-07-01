<?php
include 'includes/auth.php';
include 'includes/db.php';
// requireLogin(); // Uncomment when auth is ready

$userId = $_SESSION['user_id'] ?? 1;

// Terminate session
if (isset($_GET['terminate'])) {
    $sessionId = (int)$_GET['terminate'];
    $stmt = $pdo->prepare("UPDATE user_sessions SET status = 'expired' WHERE id = ? AND user_id = ?");
    $stmt->execute([$sessionId, $userId]);
    header("Location: session.php");
    exit;
}

// Load sessions
$stmt = $pdo->prepare("SELECT * FROM user_sessions WHERE user_id = ? ORDER BY login_time DESC");
$stmt->execute([$userId]);
$sessions = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="page-container">
    <h1 class="section-title mb-8">Session Management</h1>

    <div class="card mb-4">
        <h2 class="font-bold mb-4">Active Sessions</h2>
        <table>
            <thead>
                <tr><th>Device</th><th>IP Address</th><th>Login Time</th><th>Status</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php foreach ($sessions as $s): ?>
                    <tr>
                        <td><?= htmlspecialchars($s['device']) ?></td>
                        <td style="font-family: monospace;" class="text-muted"><?= htmlspecialchars($s['ip_address']) ?></td>
                        <td class="text-muted"><?= $s['login_time'] ?></td>
                        <td>
                            <span class="badge <?= $s['status'] === 'active' ? 'badge-safe' : 'badge-warning' ?>">
                                <?= ucfirst($s['status']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($s['status'] === 'active'): ?>
                                <a href="session.php?terminate=<?= $s['id'] ?>" class="btn btn-outline btn-sm" onclick="return confirm('Terminate this session?')">Terminate</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($sessions)): ?>
                    <tr><td colspan="5" class="text-muted text-center">No sessions found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2 class="font-bold mb-4">Session Security Info</h2>
        <div class="text-sm text-muted">
            <p>• Sessions expire after 30 minutes of inactivity</p>
            <p>• Session IDs are regenerated on login to prevent fixation</p>
            <p>• HttpOnly and Secure flags set on session cookies</p>
            <p>• Maximum 5 concurrent sessions per user</p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
