<?php
include 'includes/db.php';
session_start();

// Mark session as expired in database
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("UPDATE user_sessions SET status = 'expired' WHERE user_id = ? AND session_token = ?");
    $stmt->execute([$_SESSION['user_id'], session_id()]);
}

// Destroy session
session_unset();
session_destroy();

// Clear session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logged Out</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div style="min-height: 80vh;" class="flex-center">
    <div class="card text-center" style="max-width: 24rem; margin: 2rem;">
        <h1 class="section-title">Logged Out</h1>
        <p class="text-muted" style="margin-bottom: 1.5rem;">
            You have been safely logged out. Your session has been destroyed.
        </p>
        <a href="login.php" class="btn btn-primary">Login Again</a>
    </div>
</div>
</body>
</html>
