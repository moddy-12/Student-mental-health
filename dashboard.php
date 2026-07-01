<?php
include 'includes/auth.php';
include 'includes/db.php';
requireRole('counselor'); // Only counselors and admins can access
if ($_SESSION['role'] !== 'counselor' && $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

// Load students with latest assessments
$stmt = $pdo->query("
    SELECT u.id, u.full_name, 
           (SELECT a.score FROM assessments a WHERE a.student_id = u.id ORDER BY a.created_at DESC LIMIT 1) as last_score,
           (SELECT a.severity FROM assessments a WHERE a.student_id = u.id ORDER BY a.created_at DESC LIMIT 1) as status
    FROM users u WHERE u.role = 'student' ORDER BY u.full_name
");
$students = $stmt->fetchAll();

$totalStudents = count($students);
$highRisk = array_filter($students, fn($s) => ($s['last_score'] ?? 0) >= 15);
$improving = 0; // TODO: Calculate from assessment trends

// Count unread messages
$pendingMessages = 0;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmt->execute([$_SESSION['user_id']]);
    $pendingMessages = $stmt->fetch()['cnt'];
}

include 'includes/header.php';
?>

<div class="page-container">
    <h1 class="section-title mb-8">Counselor Dashboard</h1>

    <!-- Summary Cards -->
    <div class="grid grid-4 mb-8">
        <div class="card text-center">
            <div style="font-size: 1.5rem; font-weight: 700;"><?= $totalStudents ?></div>
            <div class="text-xs text-muted">Total Students</div>
        </div>
        <div class="card text-center">
            <div style="font-size: 1.5rem; font-weight: 700; color: var(--destructive);"><?= count($highRisk) ?></div>
            <div class="text-xs text-muted">High Risk</div>
        </div>
        <div class="card text-center">
            <div style="font-size: 1.5rem; font-weight: 700; color: var(--success);"><?= $improving ?></div>
            <div class="text-xs text-muted">Improving</div>
        </div>
        <div class="card text-center">
            <div style="font-size: 1.5rem; font-weight: 700; color: var(--warning);"><?= $pendingMessages ?></div>
            <div class="text-xs text-muted">Pending Messages</div>
        </div>
    </div>

    <!-- High Risk Alerts -->
    <?php if (!empty($highRisk)): ?>
        <div class="alert-danger-box mb-8">
            <h2 class="font-bold text-danger mb-2">⚠ High Risk Alerts</h2>
            <p class="text-sm text-muted mb-4">The following students have scored above the threshold and may need immediate attention:</p>
            <?php foreach ($highRisk as $s): ?>
                <div class="card" style="padding: 0.75rem 1rem; margin-bottom: 0.5rem;">
                    <div class="flex" style="justify-content: space-between; align-items: center;">
                        <span class="font-semibold"><?= htmlspecialchars($s['full_name']) ?></span>
                        <span class="text-sm text-muted">Score: <?= $s['last_score'] ?>/27</span>
                        <a href="#" class="btn btn-outline btn-sm">View Case</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Student Table -->
    <div class="card">
        <h2 style="font-size: 1.125rem; font-weight: 700; margin-bottom: 1rem;">All Students</h2>
        <table>
            <thead>
                <tr><th>Name</th><th>Last Score</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($students as $s): ?>
                    <?php
                        $score = $s['last_score'] ?? '-';
                        $status = $s['status'] ?? 'No assessment';
                        $badgeClass = 'badge-safe';
                        if (($s['last_score'] ?? 0) > 14) $badgeClass = 'badge-danger';
                        elseif (($s['last_score'] ?? 0) > 9) $badgeClass = 'badge-warning';
                    ?>
                    <tr>
                        <td class="font-semibold"><?= htmlspecialchars($s['full_name']) ?></td>
                        <td><?= $score !== '-' ? "$score/27" : '-' ?></td>
                        <td><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($status) ?></span></td>
                        <td>
                            <a href="#" class="btn btn-outline btn-sm">View</a>
                            <a href="#" class="btn btn-outline btn-sm">Message</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($students)): ?>
                    <tr><td colspan="4" class="text-muted text-center">No students registered yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
