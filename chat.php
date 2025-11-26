<?php
require_once 'config/constants.php';
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$db = new Database();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

$match_id = $_GET['match_id'] ?? 0;

// Verify user has access to this chat
$access_sql = "SELECT * FROM matches WHERE match_id = ? AND (user1_id = ? OR user2_id = ?)";
$access_stmt = $conn->prepare($access_sql);
$access_stmt->execute([$match_id, $user_id, $user_id]);
$match = $access_stmt->fetch();

if (!$match) {
    header("Location: exchanges.php");
    exit;
}

// Check if messages table exists
$table_exists = false;
try {
    $conn->query("SELECT 1 FROM messages LIMIT 1");
    $table_exists = true;
} catch (PDOException $e) {
    $table_exists = false;
}

// Get partner info
$partner_id = ($match['user1_id'] == $user_id) ? $match['user2_id'] : $match['user1_id'];
$partner_sql = "SELECT name FROM users WHERE user_id = ?";
$partner_stmt = $conn->prepare($partner_sql);
$partner_stmt->execute([$partner_id]);
$partner = $partner_stmt->fetch();

// Get skills being exchanged
$skills_sql = "
    SELECT 
        u1.name as user1_name,
        u2.name as user2_name,
        s1.skill_name as skill1_name,
        s2.skill_name as skill2_name
    FROM matches m
    JOIN users u1 ON m.user1_id = u1.user_id
    JOIN users u2 ON m.user2_id = u2.user_id
    JOIN skills s1 ON m.skill_offered_by_user1 = s1.skill_id
    JOIN skills s2 ON m.skill_offered_by_user2 = s2.skill_id
    WHERE m.match_id = ?
";
$skills_stmt = $conn->prepare($skills_sql);
$skills_stmt->execute([$match_id]);
$exchange_info = $skills_stmt->fetch();

// Handle new message
if ($_POST && isset($_POST['send_message']) && $table_exists) {
    $message = trim($_POST['message']);
    if (!empty($message)) {
        $sql = "INSERT INTO messages (match_id, from_user_id, to_user_id, message) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$match_id, $user_id, $partner_id, $message]);
        
        header("Location: chat.php?match_id=" . $match_id);
        exit;
    }
}

// Get messages if table exists
$messages = [];
if ($table_exists) {
    // Mark messages as read
    $read_sql = "UPDATE messages SET is_read = TRUE WHERE match_id = ? AND to_user_id = ? AND is_read = FALSE";
    $read_stmt = $conn->prepare($read_sql);
    $read_stmt->execute([$match_id, $user_id]);

    // Get messages
    $messages_sql = "
        SELECT 
            m.*,
            u.name as sender_name,
            CASE 
                WHEN m.from_user_id = ? THEN 'outgoing'
                ELSE 'incoming'
            END as message_type
        FROM messages m
        JOIN users u ON m.from_user_id = u.user_id
        WHERE m.match_id = ?
        ORDER BY m.created_at ASC
    ";
    $messages_stmt = $conn->prepare($messages_sql);
    $messages_stmt->execute([$user_id, $match_id]);
    $messages = $messages_stmt->fetchAll();
}
?>

<?php include 'partials/header.php'; ?>
<?php include 'partials/navigation.php'; ?>

<div class="container">
    <div class="chat-header">
        <a href="exchanges.php" class="btn btn-secondary btn-small">← Back to Exchanges</a>
        <h2>💬 Chat with <?php echo htmlspecialchars($partner['name']); ?></h2>
        
        <?php if (!$table_exists): ?>
            <div class="error" style="margin: 20px 0;">
                <p>⚠️ Chat system is being set up. Messages will be available soon.</p>
                <p><a href="fix_messages_table.php" style="color: white; text-decoration: underline;">Click here to fix immediately</a></p>
            </div>
        <?php endif; ?>
        
        <div class="exchange-info">
            <p>
                <strong>Exchange:</strong> 
                <?php echo htmlspecialchars($exchange_info['user1_name']); ?> teaches 
                <span class="skill-highlight"><?php echo htmlspecialchars($exchange_info['skill1_name']); ?></span> 
                ↔ 
                <?php echo htmlspecialchars($exchange_info['user2_name']); ?> teaches 
                <span class="skill-highlight"><?php echo htmlspecialchars($exchange_info['skill2_name']); ?></span>
            </p>
        </div>
    </div>

    <div class="chat-container">
        <div class="messages-container" id="messagesContainer">
            <?php if (!$table_exists): ?>
                <div class="no-messages">
                    <p class="emoji">🔧</p>
                    <p>Chat system is being set up...</p>
                    <p><a href="fix_messages_table.php" class="btn btn-primary">Fix Now</a></p>
                </div>
            <?php elseif ($messages): ?>
                <?php foreach ($messages as $message): ?>
                    <div class="message <?php echo $message['message_type']; ?>">
                        <div class="message-bubble">
                            <p><?php echo htmlspecialchars($message['message']); ?></p>
                            <span class="message-time">
                                <?php echo date('M j, g:i A', strtotime($message['created_at'])); ?>
                                <?php if ($message['message_type'] == 'outgoing'): ?>
                                    <?php if ($message['is_read']): ?>
                                        <span class="read-status">✓✓</span>
                                    <?php else: ?>
                                        <span class="read-status">✓</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-messages">
                    <p class="emoji">💭</p>
                    <p>No messages yet. Start the conversation!</p>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($table_exists): ?>
            <form method="POST" class="message-form">
                <div class="message-input-group">
                    <input type="text" name="message" placeholder="Type your message..." required maxlength="500">
                    <button type="submit" name="send_message" class="btn btn-primary">
                        <span class="emoji">📤</span> Send
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<script>
// Auto-scroll to bottom of messages
document.addEventListener('DOMContentLoaded', function() {
    const messagesContainer = document.getElementById('messagesContainer');
    if (messagesContainer) {
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }
});
</script>

<?php include 'partials/footer.php'; ?>