<?php
include 'includes/auth.php';
include 'includes/db.php';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = "Invalid form submission.";
    } else {
        $fullName = sanitize($_POST['full_name'] ?? '');
        $studentId = sanitize($_POST['student_id'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $role = in_array($_POST['role'] ?? '', ['student', 'counselor', 'admin']) ? $_POST['role'] : 'student';

        if (empty($fullName)) $errors[] = "Full name is required.";
        if (empty($studentId)) $errors[] = "Student ID is required.";
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required.";

        $pwErrors = validatePassword($password);
        if (!empty($pwErrors)) $errors = array_merge($errors, $pwErrors);
        if ($password !== $confirmPassword) $errors[] = "Passwords do not match.";

        // Check if email already exists
        if (empty($errors)) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) $errors[] = "Email already registered.";
        }

        if (empty($errors)) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (full_name, student_id, email, password_hash, role) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$fullName, $studentId, $email, $hash, $role]);
            $success = true;
        }
    }
}

$csrf = generateCSRFToken();
include 'includes/header.php';
?>

<div style="min-height: 80vh;" class="flex-center" style="padding: 2rem 0;">
    <div class="card" style="width: 100%; max-width: 32rem; margin: 2rem;">
        <div class="text-center mb-4">
            <h1 class="section-title">Create Account</h1>
            <p class="text-sm text-muted">Register to access mental health support</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success">Registration successful! <a href="login.php" style="color: var(--primary); font-weight: 600;">Login here</a></div>
        <?php else: ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error mb-4">
                    <?php foreach ($errors as $err): ?>
                        <p><?= htmlspecialchars($err) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="registration.php">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

                <div class="grid grid-2" style="gap: 1rem; margin-bottom: 1rem;">
                    <div class="form-group">
                        <label class="form-label" for="full_name">Full Name</label>
                        <input class="form-input" id="full_name" name="full_name" placeholder="John Doe" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="student_id">Student ID</label>
                        <input class="form-input" id="student_id" name="student_id" placeholder="STU-2026-001" value="<?= htmlspecialchars($_POST['student_id'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Email Address</label>
                    <input class="form-input" id="email" name="email" type="email" placeholder="student@university.edu" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="role">Role</label>
                    <select class="form-select" id="role" name="role">
                        <option value="student" <?= ($_POST['role'] ?? '') === 'student' ? 'selected' : '' ?>>Student</option>
                        <option value="counselor" <?= ($_POST['role'] ?? '') === 'counselor' ? 'selected' : '' ?>>Counselor</option>
                        <option value="admin" <?= ($_POST['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrator</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input class="form-input" id="password" name="password" type="password" placeholder="Create a strong password">
                    <div style="margin-top: 0.5rem;">
                        <div class="pw-check" id="pw-len">&#x2716; At least 8 characters</div>
                        <div class="pw-check" id="pw-upper">&#x2716; One uppercase letter (A-Z)</div>
                        <div class="pw-check" id="pw-lower">&#x2716; One lowercase letter (a-z)</div>
                        <div class="pw-check" id="pw-num">&#x2716; One number (0-9)</div>
                        <div class="pw-check" id="pw-special">&#x2716; One special character (!@#$%^&*)</div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="confirm_password">Confirm Password</label>
                    <input class="form-input" id="confirm_password" name="confirm_password" type="password" placeholder="Re-enter your password">
                </div>

                <button type="submit" class="btn btn-primary btn-full">Register</button>
            </form>

            <script>
            document.getElementById('password').addEventListener('input', function() {
                const p = this.value;
                const checks = [
                    { id: 'pw-len', test: p.length >= 8 },
                    { id: 'pw-upper', test: /[A-Z]/.test(p) },
                    { id: 'pw-lower', test: /[a-z]/.test(p) },
                    { id: 'pw-num', test: /[0-9]/.test(p) },
                    { id: 'pw-special', test: /[!@#$%^&*]/.test(p) },
                ];
                checks.forEach(c => {
                    const el = document.getElementById(c.id);
                    el.classList.toggle('pass', c.test);
                    el.innerHTML = (c.test ? '&#x2714; ' : '&#x2716; ') + el.textContent.substring(2);
                });
            });
            </script>

        <?php endif; ?>

        <p class="text-center text-sm text-muted mt-4">
            Already have an account? <a href="login.php" style="color: var(--primary); font-weight: 600;">Login here</a>
        </p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
