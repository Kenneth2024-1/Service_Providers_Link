<?php
require_once '../config.php';
require_once '../auth.php';

if ($_SESSION['role'] !== 'admin') {
    header('Location: ../dashboard.php');
    exit;
}

$current_user = $_SESSION['user_id'];

// Handle sending message
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['receiver_id'], $_POST['message'])) {
    $receiver_id = $_POST['receiver_id'];
    $message = trim($_POST['message']);
    if ($message != '') {
        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
        $stmt->execute([$current_user, $receiver_id, $message]);
    }
    header("Location: messages.php?with=" . $receiver_id);
    exit;
}

// Get conversations
$stmt = $pdo->prepare("
    SELECT DISTINCT u.id, u.full_name, u.role
    FROM users u
    WHERE u.id IN (
        SELECT receiver_id FROM messages WHERE sender_id = ?
        UNION
        SELECT sender_id FROM messages WHERE receiver_id = ?
    ) AND u.id != ?
");
$stmt->execute([$current_user, $current_user, $current_user]);
$conversations = $stmt->fetchAll();

$selected_user = $_GET['with'] ?? null;
$selected_user_name = null;
$messages = [];
if ($selected_user) {
    $stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
    $stmt->execute([$selected_user]);
    $selected_user_name = $stmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT m.*, u.full_name as sender_name
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?)
        ORDER BY m.created_at ASC
    ");
    $stmt->execute([$current_user, $selected_user, $selected_user, $current_user]);
    $messages = $stmt->fetchAll();

    $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?");
    $stmt->execute([$selected_user, $current_user]);
}
?>
<?php include '../Includes/header.php'; ?>
<div class="container mt-4">
<h2>Admin Messages</h2>
<div class="row">
    <div class="col-md-4">
        <h4>Conversations</h4>
        <ul class="list-group">
            <?php foreach ($conversations as $conv): ?>
            <li class="list-group-item <?= $selected_user == $conv['id'] ? 'active' : '' ?>">
                <a href="?with=<?= $conv['id'] ?>" class="text-decoration-none <?= $selected_user == $conv['id'] ? 'text-white' : '' ?>">
                    <?= htmlspecialchars($conv['full_name']) ?> (<?= $conv['role'] ?>)
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <div class="col-md-8">
        <?php if ($selected_user): ?>
            <h4>Chat with <?= htmlspecialchars($selected_user_name ?? 'User') ?></h4>
            <div class="border p-3 mb-3" style="height: 400px; overflow-y: scroll;">
                <?php foreach ($messages as $msg): ?>
                    <div class="mb-2 <?= $msg['sender_id'] == $current_user ? 'text-end' : '' ?>">
                        <strong><?= $msg['sender_id'] == $current_user ? 'You' : htmlspecialchars($msg['sender_name']) ?>:</strong>
                        <p><?= nl2br(htmlspecialchars($msg['message'])) ?></p>
                        <small class="text-muted"><?= $msg['created_at'] ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
            <form method="POST">
                <input type="hidden" name="receiver_id" value="<?= $selected_user ?>">
                <div class="input-group">
                    <textarea name="message" class="form-control" placeholder="Type your message..." rows="2" required></textarea>
                    <button class="btn btn-primary" type="submit">Send</button>
                </div>
            </form>
        <?php else: ?>
            <p>Select a conversation to start messaging.</p>
        <?php endif; ?>
    </div>
</div>
<?php include '../Includes/footer.php'; ?>
