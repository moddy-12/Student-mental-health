<?php
include 'includes/auth.php';
include 'includes/db.php';

// Redirect logged-in users to their dashboard
if (isLoggedIn()) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: admin-dashboard.php');
    } elseif ($_SESSION['role'] === 'counselor') {
        header('Location: dashboard.php');
    } else {
        header('Location: student-dashboard.php');
    }
    exit;
}

include 'includes/header.php';
?>

<!-- Hero Section -->
<section style="background: var(--secondary); padding: 4rem 0;">
    <div class="page-container text-center">
        <h1 style="font-size: 2.25rem; margin-bottom: 1rem;">Student Mental Health Monitoring &amp; Support System</h1>
        <p class="text-muted" style="max-width: 40rem; margin: 0 auto 2rem; font-size: 1.125rem;">
            A safe, confidential platform for students to self-assess their mental well-being,
            access resources, and connect with professional counselors.
        </p>
        <div class="flex-center gap-4">
            <a href="login.php" class="btn btn-primary">Login</a>
            <a href="registration.php" class="btn btn-outline">Register</a>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="page-container">
    <h2 class="section-title text-center mb-8">System Features</h2>
    <div class="grid grid-4">
        <div class="card text-center">
            <h3 class="font-semibold mb-2">Self-Assessment</h3>
            <p class="text-sm text-muted">Take standardized mental health questionnaires (PHQ-9, GAD-7) to monitor your well-being over time.</p>
        </div>
        <div class="card text-center">
            <h3 class="font-semibold mb-2">Resources</h3>
            <p class="text-sm text-muted">Access curated educational materials on stress management, anxiety, depression, and more.</p>
        </div>
        <div class="card text-center">
            <h3 class="font-semibold mb-2">Counselor Connect</h3>
            <p class="text-sm text-muted">Securely communicate with professional counselors for guidance and support.</p>
        </div>
        <div class="card text-center">
            <h3 class="font-semibold mb-2">Data Privacy</h3>
            <p class="text-sm text-muted">Your data is encrypted and confidential. Only authorized personnel can access anonymized reports.</p>
        </div>
    </div>
</section>

<!-- Stats Section -->
<section style="background: var(--muted); padding: 3rem 0;">
    <div class="page-container">
        <h2 class="section-title text-center mb-8">Platform Overview</h2>
        <?php
        // TODO: Replace with dynamic stats from database
        // $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role='student'");
        // $studentCount = $stmt->fetch()['count'];
        ?>
        <div class="grid grid-3 text-center">
            <div class="card">
                <div style="font-size: 1.875rem; font-weight: 700; color: var(--primary);">500+</div>
                <div class="text-sm text-muted">Students Registered</div>
            </div>
            <div class="card">
                <div style="font-size: 1.875rem; font-weight: 700; color: var(--primary);">50+</div>
                <div class="text-sm text-muted">Resources Available</div>
            </div>
            <div class="card">
                <div style="font-size: 1.875rem; font-weight: 700; color: var(--primary);">10</div>
                <div class="text-sm text-muted">Licensed Counselors</div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
