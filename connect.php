<?php
include 'includes/auth.php';
include 'includes/db.php';
requireLogin(); // User must be logged in

$userId = $_SESSION['user_id'];

// Send message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['message'])) {
    $receiverId = (int)($_POST['receiver_id'] ?? 2); // Default counselor ID
    $message = sanitize($_POST['message']);
    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
    $stmt->execute([$userId, $receiverId, $message]);
    header("Location: connect.php");
    exit;
}

// Load messages
$stmt = $pdo->prepare("SELECT m.*, u.full_name as sender_name FROM messages m JOIN users u ON m.sender_id = u.id WHERE m.sender_id = ? OR m.receiver_id = ? ORDER BY m.created_at ASC");
$stmt->execute([$userId, $userId]);
$messages = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="page-container">
    <div class="text-center mb-8">
        <h1 class="section-title">Connect with Support</h1>
        <p class="text-muted">Securely communicate with a counselor</p>
    </div>

    <div class="grid" style="grid-template-columns: 1fr 2fr; gap: 1.5rem;">
        <!-- Contact Info -->
        <div>
            <div class="card mb-4">
                <h2 class="font-bold mb-2">Contact Information</h2>
                <div class="text-sm text-muted">
                    <p class="mb-2">📞 Campus Helpline: 1-800-XXX-XXXX</p>
                    <p>✉ counselor@university.edu</p>
                </div>
            </div>
            <div class="card">
                <h3 class="font-semibold mb-2">Crisis?</h3>
                <p class="text-sm text-muted mb-2">If you're in immediate danger, please call emergency services.</p>
                <p class="font-bold text-danger">Emergency: 911</p>
            </div>
        </div>

        <!-- Chat Window -->
        <div class="card chat-window">
            <h2 class="font-bold mb-2" style="border-bottom: 1px solid var(--border); padding-bottom: 0.5rem;">Chat with Counselor</h2>

            <div class="chat-messages" style="flex: 1; overflow-y: auto; padding: 0.5rem; max-height: 300px;">
                <?php if (empty($messages)): ?>
                    <p class="text-muted text-center text-sm">No messages yet. Start the conversation!</p>
                <?php else: ?>
                    <?php foreach ($messages as $msg): ?>
                        <div class="chat-bubble <?= $msg['sender_id'] == $userId ? 'chat-sent' : 'chat-received' ?>">
                            <p><?= htmlspecialchars($msg['message']) ?></p>
                            <div class="chat-time"><?= date('h:i A', strtotime($msg['created_at'])) ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <form method="POST" action="connect.php" class="chat-input-row" style="margin-top: 0.5rem;">
                <input type="hidden" name="receiver_id" value="2">
                <input class="form-input" name="message" placeholder="Type your message..." required>
                <button type="submit" class="btn btn-primary">Send</button>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
