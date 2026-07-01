<?php
include 'includes/auth.php';
include 'includes/db.php';
requireLogin(); // User must be logged in

$submitted = false;
$score = 0;
$severity = '';

$questions = [
    "Little interest or pleasure in doing things",
    "Feeling down, depressed, or hopeless",
    "Trouble falling or staying asleep, or sleeping too much",
    "Feeling tired or having little energy",
    "Poor appetite or overeating",
    "Feeling bad about yourself — or that you are a failure",
    "Trouble concentrating on things",
    "Moving or speaking so slowly that others noticed, or being fidgety",
    "Thoughts that you would be better off dead, or of hurting yourself",
];

$options = [
    ['value' => 0, 'label' => 'Not at all'],
    ['value' => 1, 'label' => 'Several days'],
    ['value' => 2, 'label' => 'More than half the days'],
    ['value' => 3, 'label' => 'Nearly every day'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $answers = [];
    $allAnswered = true;
    for ($i = 0; $i < count($questions); $i++) {
        if (isset($_POST["q$i"])) {
            $answers[] = (int)$_POST["q$i"];
        } else {
            $allAnswered = false;
        }
    }

    if ($allAnswered) {
        $score = array_sum($answers);
        $submitted = true;

        if ($score <= 4) $severity = 'Minimal';
        elseif ($score <= 9) $severity = 'Mild';
        elseif ($score <= 14) $severity = 'Moderate';
        elseif ($score <= 19) $severity = 'Moderately Severe';
        else $severity = 'Severe';

        // Save to database
        if (isset($_SESSION['user_id'])) {
            $stmt = $pdo->prepare("INSERT INTO assessments (student_id, questionnaire_type, score, answers, severity) VALUES (?, 'PHQ-9', ?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $score, json_encode($answers), $severity]);

            // AI Alert: if score >= 15, create alert
            if ($score >= 15) {
                $assessmentId = $pdo->lastInsertId();
                $alertType = $score >= 20 ? 'critical' : 'high_risk';
                $stmt = $pdo->prepare("INSERT INTO alerts (student_id, assessment_id, alert_type) VALUES (?, ?, ?)");
                $stmt->execute([$_SESSION['user_id'], $assessmentId, $alertType]);
            }
        }
    }
}

$csrf = generateCSRFToken();
include 'includes/header.php';
?>

<div class="page-container">
    <div style="max-width: 48rem; margin: 0 auto;">

        <?php if ($submitted): ?>
            <div class="card text-center">
                <h1 class="section-title">Assessment Results</h1>
                <div style="font-size: 3rem; font-weight: 700; color: var(--primary); margin: 1rem 0;"><?= $score ?>/27</div>
                <?php
                    $badgeClass = 'badge-safe';
                    if ($score > 14) $badgeClass = 'badge-danger';
                    elseif ($score > 9) $badgeClass = 'badge-warning';
                ?>
                <span class="badge <?= $badgeClass ?>"><?= $severity ?> Depression</span>
                <p class="text-muted mt-4 text-sm">
                    This is a screening tool, not a diagnosis. Please consult a mental health professional for proper evaluation.
                </p>
                <a href="assessment.php" class="btn btn-primary mt-8" style="margin-top: 1.5rem; display: inline-block;">Take Again</a>
            </div>

        <?php else: ?>
            <div class="text-center mb-8">
                <h1 class="section-title">Mental Health Self-Assessment</h1>
                <p class="text-muted">PHQ-9: Over the last 2 weeks, how often have you been bothered by the following?</p>
            </div>

            <form method="POST" action="assessment.php">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

                <?php foreach ($questions as $i => $question): ?>
                    <div class="card mb-4">
                        <p class="font-semibold mb-2"><?= ($i + 1) . '. ' . htmlspecialchars($question) ?></p>
                        <div class="grid grid-4" style="gap: 0.5rem;">
                            <?php foreach ($options as $opt): ?>
                                <label class="option-btn" style="cursor: pointer; text-align: center;">
                                    <input type="radio" name="q<?= $i ?>" value="<?= $opt['value'] ?>" style="display: none;" 
                                        onchange="this.parentElement.parentElement.querySelectorAll('.option-btn').forEach(b=>b.classList.remove('selected')); this.parentElement.classList.add('selected');">
                                    <?= $opt['label'] ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="text-center mt-8">
                    <button type="submit" class="btn btn-primary" style="padding: 0.75rem 2rem; font-size: 1rem;">Submit Assessment</button>
                </div>
            </form>
        <?php endif; ?>

    </div>
</div>

<?php include 'includes/footer.php'; ?>
