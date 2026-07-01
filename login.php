<?php
include 'includes/auth.php';
include 'includes/db.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = "Invalid form submission.";
    } else {
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email)) $errors[] = "Email is required.";
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Enter a valid email address.";
        if (empty($password)) $errors[] = "Password is required.";
        if (strlen($password) < 8) $errors[] = "Password must be at least 8 characters.";

        if (empty($errors)) {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['login_time'] = time();
                session_regenerate_id(true);

                // Log session
                $stmt = $pdo->prepare("INSERT INTO user_sessions (user_id, session_token, device, ip_address) VALUES (?, ?, ?, ?)");
                $stmt->execute([$user['id'], session_id(), $_SERVER['HTTP_USER_AGENT'] ?? '', $_SERVER['REMOTE_ADDR']]);

                // Redirect based on role
                if ($user['role'] === 'counselor' || $user['role'] === 'admin') {
                    header('Location: dashboard.php');
                } else {
                    header('Location: student-dashboard.php');
                }
                exit;
            } else {
                $errors[] = "Invalid email or password.";
            }
        }
    }
}

$csrf = generateCSRFToken();
include 'includes/header.php';
?>

<div style="min-height: 80vh;" class="flex-center">
    <div class="card" style="width: 100%; max-width: 28rem; margin: 2rem;">
        <div class="text-center mb-4">
            <h1 class="section-title">Login</h1>
            <p class="text-sm text-muted">Access your mental health dashboard</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error mb-4">
                <?php foreach ($errors as $err): ?>
                    <p><?= htmlspecialchars($err) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

            <div class="form-group">
                <label class="form-label" for="email">Email Address</label>
                <input class="form-input" id="email" name="email" type="email" placeholder="student@university.edu" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input class="form-input" id="password" name="password" type="password" placeholder="Enter your password">
            </div>

            <button type="submit" class="btn btn-primary btn-full">Login</button>
        </form>

        <p class="text-center text-sm text-muted mt-4">
            Don't have an account? <a href="registration.php" style="color: var(--primary); font-weight: 600;">Register here</a>
        </p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
