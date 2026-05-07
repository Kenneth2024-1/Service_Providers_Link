<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../Includes/messaging_helpers.php';

if (($_SESSION['role'] ?? '') !== 'client') {
    header('Location: ../dashboard.php');
    exit;
}

$current_user = (int) $_SESSION['user_id'];
$current_role = $_SESSION['role'];
$error = '';

$allowed_contacts = messaging_get_allowed_contacts($pdo, $current_user, $current_role);
$allowed_contact_ids = array_map('intval', array_column($allowed_contacts, 'id'));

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
$existing_conversations = $stmt->fetchAll();

$conversations_map = [];
foreach ($existing_conversations as $conversation) {
    $conversation_id = (int) $conversation['id'];
    if (in_array($conversation_id, $allowed_contact_ids, true)) {
        $conversations_map[$conversation_id] = $conversation;
    }
}
foreach ($allowed_contacts as $contact) {
    $conversations_map[(int) $contact['id']] = $contact;
}
$conversations = array_values($conversations_map);
usort($conversations, static function ($a, $b) {
    return strcasecmp($a['full_name'], $b['full_name']);
});

$selected_user = isset($_GET['with']) ? (int) $_GET['with'] : 0;
$selected_user_name = null;
$messages = [];

if ($selected_user && !messaging_can_contact($pdo, $current_user, $current_role, $selected_user)) {
    $error = 'You can only message providers linked to your bookings or job applications.';
    $selected_user = 0;
}

// Handle sending message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['receiver_id'], $_POST['message'])) {
    $receiver_id = (int) $_POST['receiver_id'];
    $message = trim($_POST['message']);

    if (!messaging_can_contact($pdo, $current_user, $current_role, $receiver_id)) {
        $error = 'You are not allowed to message this provider.';
        $selected_user = 0;
    } elseif ($message !== '') {
        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
        $stmt->execute([$current_user, $receiver_id, $message]);
        header("Location: messages.php?with=" . $receiver_id);
        exit;
    }
}

if ($selected_user) {
    $stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ? AND role = 'provider'");
    $stmt->execute([$selected_user]);
    $selected_user_name = $stmt->fetchColumn();

    if ($selected_user_name) {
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
    } else {
        $error = 'Selected provider could not be found.';
        $selected_user = 0;
    }
}
?>
<?php include '../Includes/header.php'; ?>
<?php include '../Includes/client_sidebar.php'; ?>
<div class="container mt-4">
    <?php if ($error): ?>
        <div class="alert alert-warning"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
<div class="row">
    <div class="col-md-4">
        <h4>Providers</h4>
        <ul class="list-group">
            <?php if ($conversations): ?>
                <?php foreach ($conversations as $conv): ?>
                <li class="list-group-item <?= $selected_user == $conv['id'] ? 'active' : '' ?>">
                    <a href="?with=<?= $conv['id'] ?>" class="text-decoration-none <?= $selected_user == $conv['id'] ? 'text-white' : '' ?>">
                        <?= htmlspecialchars($conv['full_name']) ?> (<?= htmlspecialchars($conv['role']) ?>)
                    </a>
                </li>
                <?php endforeach; ?>
            <?php else: ?>
                <li class="list-group-item text-muted">No providers available for messaging yet.</li>
            <?php endif; ?>
        </ul>
    </div>
    <div class="col-md-8">
        <?php if ($selected_user): ?>
            <h4>Chat with <?= htmlspecialchars($selected_user_name ?? 'User') ?></h4>
            <div class="border p-3 mb-3" style="height: 400px; overflow-y: scroll;">
                <?php if ($messages): ?>
                    <?php foreach ($messages as $msg): ?>
                        <div class="mb-2 <?= $msg['sender_id'] == $current_user ? 'text-end' : '' ?>">
                            <strong><?= $msg['sender_id'] == $current_user ? 'You' : htmlspecialchars($msg['sender_name']) ?>:</strong>
                            <p><?= nl2br(htmlspecialchars($msg['message'])) ?></p>
                            <small class="text-muted"><?= $msg['created_at'] ?></small>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted mb-0">No messages yet. Start the conversation with this provider.</p>
                <?php endif; ?>
            </div>
            <form method="POST">
                <input type="hidden" name="receiver_id" value="<?= $selected_user ?>">
                <div class="input-group">
                    <textarea name="message" class="form-control" placeholder="Type your message..." rows="2" required></textarea>
                    <button class="btn btn-primary" type="submit">Send</button>
                </div>
            </form>
        <?php else: ?>
            <p>Select a provider to start messaging.</p>
        <?php endif; ?>
    </div>
</div>
<?php include '../Includes/footer.php'; ?>
