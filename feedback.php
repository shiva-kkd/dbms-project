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

// Verify user can leave feedback for this completed exchange
$verify_sql = "
    SELECT 
        m.*,
        CASE 
            WHEN m.user1_id = ? THEN u2.name
            ELSE u1.name
        END as partner_name,
        CASE 
            WHEN m.user1_id = ? THEN u2.user_id
            ELSE u1.user_id
        END as partner_id,
        s1.skill_name as skill_learned,
        s2.skill_name as skill_taught
    FROM matches m
    JOIN users u1 ON m.user1_id = u1.user_id
    JOIN users u2 ON m.user2_id = u2.user_id
    JOIN skills s1 ON m.skill_offered_by_user1 = s1.skill_id
    JOIN skills s2 ON m.skill_offered_by_user2 = s2.skill_id
    WHERE m.match_id = ? 
    AND m.status = 'Completed'
    AND (m.user1_id = ? OR m.user2_id = ?)
";
$verify_stmt = $conn->prepare($verify_sql);
$verify_stmt->execute([$user_id, $user_id, $match_id, $user_id, $user_id]);
$exchange = $verify_stmt->fetch();

if (!$exchange) {
    header("Location: exchanges.php");
    exit;
}

// Check if feedback already given
$check_feedback_sql = "SELECT * FROM feedback WHERE match_id = ? AND from_user_id = ?";
$check_feedback_stmt = $conn->prepare($check_feedback_sql);
$check_feedback_stmt->execute([$match_id, $user_id]);
$existing_feedback = $check_feedback_stmt->fetch();

if ($_POST && isset($_POST['submit_feedback'])) {
    $rating = $_POST['rating'];
    $comment = trim($_POST['comment']);
    
    if (!$existing_feedback) {
        $sql = "INSERT INTO feedback (match_id, from_user_id, to_user_id, rating, comment) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$match_id, $user_id, $exchange['partner_id'], $rating, $comment]);
        $success = "Thank you for your feedback!";
        $existing_feedback = ['rating' => $rating, 'comment' => $comment];
    }
}
?>

<?php include 'partials/header.php'; ?>
<?php include 'partials/navigation.php'; ?>

<div class="container">
    <div class="feedback-header">
        <a href="exchanges.php" class="btn btn-secondary btn-small">← Back to Exchanges</a>
        <h2>⭐ Leave Feedback</h2>
    </div>

    <div class="feedback-container">
        <div class="card">
            <div class="exchange-summary">
                <h3>Exchange with <?php echo htmlspecialchars($exchange['partner_name']); ?></h3>
                <div class="exchange-details">
                    <div class="detail-item">
                        <span class="emoji">🎓</span>
                        <strong>You learned:</strong>
                        <span class="skill-highlight"><?php echo htmlspecialchars($exchange['skill_learned']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="emoji">👨‍🏫</span>
                        <strong>You taught:</strong>
                        <span class="skill-highlight"><?php echo htmlspecialchars($exchange['skill_taught']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="emoji">📅</span>
                        <strong>Completed:</strong>
                        <span><?php echo date('F j, Y', strtotime($exchange['completed_at'])); ?></span>
                    </div>
                </div>
            </div>

            <?php if (isset($success)): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>

            <?php if (!$existing_feedback): ?>
                <form method="POST" class="feedback-form">
                    <div class="rating-section">
                        <h4>How was your experience?</h4>
                        <div class="star-rating">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <input type="radio" id="star<?php echo $i; ?>" name="rating" value="<?php echo $i; ?>" required>
                                <label for="star<?php echo $i; ?>">⭐</label>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <div class="comment-section">
                        <h4>Additional comments (optional)</h4>
                        <textarea name="comment" placeholder="Share your experience with this skill exchange..." rows="4" maxlength="1000"></textarea>
                    </div>

                    <button type="submit" name="submit_feedback" class="btn btn-primary">
                        <span class="emoji">📝</span> Submit Feedback
                    </button>
                </form>
            <?php else: ?>
                <div class="feedback-submitted">
                    <div class="success-message">
                        <p class="emoji">✅</p>
                        <h4>Feedback Submitted!</h4>
                        <div class="your-feedback">
                            <p><strong>Your Rating:</strong> 
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <span class="star <?php echo $i <= $existing_feedback['rating'] ? 'filled' : ''; ?>">⭐</span>
                                <?php endfor; ?>
                                (<?php echo $existing_feedback['rating']; ?>/5)
                            </p>
                            <?php if ($existing_feedback['comment']): ?>
                                <p><strong>Your Comment:</strong> "<?php echo htmlspecialchars($existing_feedback['comment']); ?>"</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'partials/footer.php'; ?>