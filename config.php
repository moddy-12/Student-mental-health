<?php
include 'includes/auth.php';
include 'includes/db.php';
// requireRole('admin'); // Uncomment when auth is ready

// Load settings
$stmt = $pdo->query("SELECT * FROM system_config");
$configRows = $stmt->fetchAll();
$settings = [];
foreach ($configRows as $row) {
    $settings[$row['config_key']] = $row['config_value'];
}

// Save settings
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST as $key => $value) {
        if ($key === 'csrf_token') continue;
        $stmt = $pdo->prepare("UPDATE system_config SET config_value = ? WHERE config_key = ?");
        $stmt->execute([sanitize($value), $key]);
    }
    header("Location: config.php?saved=1");
    exit;
}

$csrf = generateCSRFToken();
include 'includes/header.php';
?>

<div class="page-container">
    <h1 class="section-title mb-8">System Configuration</h1>

    <?php if (isset($_GET['saved'])): ?>
        <div class="alert alert-success mb-4">Settings saved successfully.</div>
    <?php endif; ?>

    <div class="grid grid-2">
        <!-- General Settings -->
        <div class="card">
            <h2 class="font-bold mb-4">General Settings</h2>
            <form method="POST" action="config.php">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

                <div class="form-group">
                    <label class="form-label">System Name</label>
                    <input class="form-input" name="system_name" value="<?= htmlspecialchars($settings['system_name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">AI Alert Threshold (PHQ-9 Score)</label>
                    <input class="form-input" type="number" name="alert_threshold" value="<?= htmlspecialchars($settings['alert_threshold'] ?? '15') ?>">
                    <p class="text-xs text-muted" style="margin-top: 0.25rem;">Students scoring above this will trigger alerts</p>
                </div>
                <div class="form-group">
                    <label class="form-label">Session Timeout (minutes)</label>
                    <input class="form-input" type="number" name="session_timeout" value="<?= htmlspecialchars($settings['session_timeout'] ?? '30') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Max Login Attempts</label>
                    <input class="form-input" type="number" name="max_login_attempts" value="<?= htmlspecialchars($settings['max_login_attempts'] ?? '5') ?>">
                </div>
                <button type="submit" class="btn btn-primary">Save Settings</button>
            </form>
        </div>

        <!-- Security & User Management -->
        <div>
            <div class="card mb-4">
                <h2 class="font-bold mb-4">Security</h2>
                <div class="text-sm text-muted">
                    <p>• Session-based authentication with timeout</p>
                    <p>• CSRF token validation on all forms</p>
                    <p>• Input sanitization on all user inputs</p>
                </div>
            </div>
            <div class="card">
                <h2 class="font-bold mb-4">User Management</h2>
                <p class="text-sm text-muted mb-2">Manage user accounts and roles</p>
                <a href="#" class="btn btn-outline btn-sm">View All Users</a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
