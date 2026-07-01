<?php
include 'includes/auth.php';
include 'includes/db.php';
requireLogin(); // Must be logged in
if ($_SESSION['role'] !== 'student') {
    header('Location: index.php');
    exit;
}

// Load assessment history
$userId = $_SESSION['user_id']; // User must be logged in
$stmt = $pdo->prepare("SELECT * FROM assessments WHERE student_id = ? ORDER BY created_at DESC LIMIT 10");
$stmt->execute([$userId]);
$history = $stmt->fetchAll();

$latestScore = $history[0]['score'] ?? 0;
$previousScore = $history[1]['score'] ?? 0;
if ($latestScore < $previousScore) $trend = 'Improving';
elseif ($latestScore > $previousScore) $trend = 'Needs Attention';
else $trend = 'Stable';

include 'includes/header.php';
?>

<div class="page-container">
    <div class="flex gap-2 mb-8" style="align-items: center;">
        <div>
            <h1 class="section-title" style="margin-bottom: 0;">My Dashboard</h1>
            <p class="text-sm text-muted">Welcome back, <?= htmlspecialchars($_SESSION['user_name'] ?? 'Student') ?></p>
        </div>
        <button id="printReport" class="btn btn-secondary" style="margin-left: auto;">Print Report</button>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-3 mb-8">
        <div class="card text-center">
            <div style="font-size: 1.5rem; font-weight: 700;"><?= $latestScore ?>/27</div>
            <div class="text-xs text-muted">Latest PHQ-9 Score</div>
        </div>
        <div class="card text-center">
            <div style="font-size: 1.125rem; font-weight: 700;"><?= $trend ?></div>
            <div class="text-xs text-muted">Current Trend</div>
        </div>
        <div class="card text-center">
            <div style="font-size: 1.125rem; font-weight: 700;"><?= count($history) ?></div>
            <div class="text-xs text-muted">Assessments Taken</div>
        </div>
    </div>

    <!-- Assessment History -->
    <div class="card mb-8">
        <h2 style="font-size: 1.125rem; font-weight: 700; margin-bottom: 1rem;">Assessment History</h2>

        <!-- Simple bar chart -->
        <div style="display: flex; align-items: flex-end; gap: 0.5rem; height: 8rem; margin-bottom: 1rem;">
            <?php foreach (array_reverse($history) as $a): ?>
                <div style="flex: 1; text-align: center;">
                    <div style="height: <?= round(($a['score'] / 27) * 100) ?>%; background: var(--primary); border-radius: 0.25rem 0.25rem 0 0; opacity: 0.8;"></div>
                    <span class="text-xs text-muted"><?= date('m-d', strtotime($a['created_at'])) ?></span>
                </div>
            <?php endforeach; ?>
        </div>

        <table>
            <thead>
                <tr><th>Date</th><th>Type</th><th>Score</th></tr>
            </thead>
            <tbody>
                <?php foreach ($history as $a): ?>
                    <tr>
                        <td><?= date('Y-m-d', strtotime($a['created_at'])) ?></td>
                        <td class="text-muted"><?= $a['questionnaire_type'] ?></td>
                        <td class="font-semibold"><?= $a['score'] ?>/27</td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($history)): ?>
                    <tr><td colspan="3" class="text-muted text-center">No assessments yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Quick Actions -->
    <div class="flex gap-4">
        <a href="assessment.php" class="btn btn-primary">Take New Assessment</a>
        <a href="resources.php" class="btn btn-outline">Browse Resources</a>
        <a href="connect.php" class="btn btn-outline">Contact Counselor</a>
        <button id="triggerMpesa" class="btn btn-secondary" style="margin-left: auto;">Donate via M-Pesa</button>
    </div>
</div>

<div id="mpesaModal" class="modal" style="display:none; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.6); backdrop-filter:blur(4px);">
    <div style="background:white; margin:8% auto; padding:20px; border-radius:12px; width:90%; max-width:420px; box-shadow:0 10px 25px rgba(0,0,0,0.2);">
        <div style="margin-bottom:16px; display:flex; justify-content:space-between; align-items:center;">
            <h3 style="margin:0;">Donate via M-Pesa</h3>
            <button id="closeMpesa" style="border:none;background:transparent;font-size:1.5rem;color:#333;cursor:pointer;">&times;</button>
        </div>
        <div id="paymentStatus" style="display:none;padding:10px;margin-bottom:12px;border-radius:6px;text-align:center;font-size:0.95rem;"></div>
        <div style="margin-bottom:12px;">
            <label for="mpesaPhone">M-Pesa Phone (2547XXXXXXXX)</label>
            <input type="text" id="mpesaPhone" placeholder="2547XXXXXXXX" value="2547" style="width:100%; padding:10px; margin-top:4px; border:1px solid #ccc; border-radius:4px;">
        </div>
        <div style="margin-bottom:16px;">
            <label for="mpesaAmount">Amount (KES)</label>
            <input type="number" id="mpesaAmount" value="1" min="1" style="width:100%; padding:10px; margin-top:4px; border:1px solid #ccc; border-radius:4px;">
        </div>
        <button id="initiateStk" class="btn btn-primary" style="width:100%;">Send STK Prompt</button>
    </div>
</div>

<script>
(function(){
    const modal = document.getElementById('mpesaModal');
    const openBtn = document.getElementById('triggerMpesa');
    const closeBtn = document.getElementById('closeMpesa');
    const initiateBtn = document.getElementById('initiateStk');
    const statusDiv = document.getElementById('paymentStatus');

    openBtn.onclick = () => { modal.style.display = 'block'; statusDiv.style.display = 'none'; };
    closeBtn.onclick = () => { modal.style.display = 'none'; };
    window.onclick = (e) => { if (e.target === modal) modal.style.display = 'none'; };

    initiateBtn.onclick = async () => {
        const phone = document.getElementById('mpesaPhone').value.trim();
        const amount = parseInt(document.getElementById('mpesaAmount').value, 10);

        if (!/^2547\d{8}$/.test(phone)) {
            alert('Enter number in 2547XXXXXXXX format.');
            return;
        }
        if (isNaN(amount) || amount < 1) {
            alert('Enter a valid amount (>=1).');
            return;
        }

        initiateBtn.disabled = true;
        initiateBtn.innerText = 'Processing...';

        try {
            const response = await fetch('mpesa_gateway.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `initiate_mpesa=1&phone=${encodeURIComponent(phone)}&amount=${encodeURIComponent(amount)}`
            });

            const data = await response.json();
            statusDiv.style.display = 'block';
            statusDiv.innerText = data.message;
            if (data.status === 'success') {
                statusDiv.style.background = '#d4edda';
                statusDiv.style.color = '#155724';
            } else {
                statusDiv.style.background = '#f8d7da';
                statusDiv.style.color = '#721c24';
            }
        } catch (err) {
            statusDiv.style.display = 'block';
            statusDiv.innerText = 'Network error: could not reach MPESA gateway.';
            statusDiv.style.background = '#f8d7da';
            statusDiv.style.color = '#721c24';
        } finally {
            initiateBtn.disabled = false;
            initiateBtn.innerText = 'Send STK Prompt';
        }
    };
})();
</script>

<?php include 'includes/footer.php'; ?>
