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

// Handle exchange actions
if ($_POST) {
    if (isset($_POST['accept_request'])) {
        $match_id = $_POST['match_id'];
        $sql = "UPDATE matches SET status = 'Accepted', accepted_at = CURRENT_TIMESTAMP WHERE match_id = ? AND user2_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$match_id, $user_id]);
        $success = "Exchange request accepted!";
    }
    
    if (isset($_POST['decline_request'])) {
        $match_id = $_POST['match_id'];
        $sql = "UPDATE matches SET status = 'Rejected' WHERE match_id = ? AND user2_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$match_id, $user_id]);
        $success = "Exchange request declined.";
    }
    
    if (isset($_POST['complete_exchange'])) {
        $match_id = $_POST['match_id'];
        $sql = "UPDATE matches SET status = 'Completed', completed_at = CURRENT_TIMESTAMP WHERE match_id = ? AND (user1_id = ? OR user2_id = ?)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$match_id, $user_id, $user_id]);
        $success = "Exchange marked as completed!";
    }
}

// Get incoming requests (where user is user2 and status is Pending)
$incoming_sql = "
    SELECT 
        m.match_id,
        m.created_at,
        u1.name as requester_name,
        u1.location as requester_location,
        s_offered.skill_name as skill_offered,
        s_wanted.skill_name as skill_wanted
    FROM matches m
    JOIN users u1 ON m.user1_id = u1.user_id
    JOIN skills s_offered ON m.skill_offered_by_user1 = s_offered.skill_id
    JOIN skills s_wanted ON m.skill_offered_by_user2 = s_wanted.skill_id
    WHERE m.user2_id = ? AND m.status = 'Pending'
    ORDER BY m.created_at DESC
";
$incoming_stmt = $conn->prepare($incoming_sql);
$incoming_stmt->execute([$user_id]);
$incoming_requests = $incoming_stmt->fetchAll();

// Get active exchanges (where user is involved and status is Accepted)
$active_sql = "
    SELECT 
        m.match_id,
        m.created_at,
        m.accepted_at,
        CASE 
            WHEN m.user1_id = ? THEN u2.name
            ELSE u1.name
        END as partner_name,
        CASE 
            WHEN m.user1_id = ? THEN u2.location
            ELSE u1.location
        END as partner_location,
        s_offered.skill_name as skill_you_learn,
        s_wanted.skill_name as skill_you_teach
    FROM matches m
    JOIN users u1 ON m.user1_id = u1.user_id
    JOIN users u2 ON m.user2_id = u2.user_id
    JOIN skills s_offered ON m.skill_offered_by_user1 = s_offered.skill_id
    JOIN skills s_wanted ON m.skill_offered_by_user2 = s_wanted.skill_id
    WHERE (m.user1_id = ? OR m.user2_id = ?) AND m.status = 'Accepted'
    ORDER BY m.accepted_at DESC
";
$active_stmt = $conn->prepare($active_sql);
$active_stmt->execute([$user_id, $user_id, $user_id, $user_id]);
$active_exchanges = $active_stmt->fetchAll();

// Get completed exchanges
$completed_sql = "
    SELECT 
        m.match_id,
        m.created_at,
        m.completed_at,
        CASE 
            WHEN m.user1_id = ? THEN u2.name
            ELSE u1.name
        END as partner_name,
        s_offered.skill_name as skill_you_learned,
        s_wanted.skill_name as skill_you_taught
    FROM matches m
    JOIN users u1 ON m.user1_id = u1.user_id
    JOIN users u2 ON m.user2_id = u2.user_id
    JOIN skills s_offered ON m.skill_offered_by_user1 = s_offered.skill_id
    JOIN skills s_wanted ON m.skill_offered_by_user2 = s_wanted.skill_id
    WHERE (m.user1_id = ? OR m.user2_id = ?) AND m.status = 'Completed'
    ORDER BY m.completed_at DESC
";
$completed_stmt = $conn->prepare($completed_sql);
$completed_stmt->execute([$user_id, $user_id, $user_id]);
$completed_exchanges = $completed_stmt->fetchAll();

// Get sent requests (where user is user1 and status is Pending)
$sent_sql = "
    SELECT 
        m.match_id,
        m.created_at,
        u2.name as receiver_name,
        s_offered.skill_name as skill_you_offer,
        s_wanted.skill_name as skill_you_want
    FROM matches m
    JOIN users u2 ON m.user2_id = u2.user_id
    JOIN skills s_offered ON m.skill_offered_by_user1 = s_offered.skill_id
    JOIN skills s_wanted ON m.skill_offered_by_user2 = s_wanted.skill_id
    WHERE m.user1_id = ? AND m.status = 'Pending'
    ORDER BY m.created_at DESC
";
$sent_stmt = $conn->prepare($sent_sql);
$sent_stmt->execute([$user_id]);
$sent_requests = $sent_stmt->fetchAll();
?>

<?php include 'partials/header.php'; ?>
<?php include 'partials/navigation.php'; ?>

<div class="container">
    <h2>🤝 Manage Exchanges</h2>
    <p class="welcome-message">Track your skill exchange requests and active learning sessions!</p>
    
    <?php if (isset($success)): ?>
        <div class="success"><?php echo $success; ?></div>
    <?php endif; ?>

    <!-- Incoming Requests -->
    <div class="exchange-section">
        <h3><span class="emoji">📨</span> Incoming Requests (<?php echo count($incoming_requests); ?>)</h3>
        
        <?php if ($incoming_requests): ?>
            <div class="requests-grid">
                <?php foreach ($incoming_requests as $request): ?>
                    <div class="exchange-card incoming">
                        <div class="exchange-header">
                            <h4>Request from <?php echo htmlspecialchars($request['requester_name']); ?></h4>
                            <span class="request-date"><?php echo date('M j, Y', strtotime($request['created_at'])); ?></span>
                        </div>
                        
                        <div class="exchange-details">
                            <div class="exchange-item">
                                <span class="emoji">🎁</span>
                                <strong>They want to learn:</strong>
                                <span class="skill-highlight"><?php echo htmlspecialchars($request['skill_wanted']); ?></span>
                                <em>(from you)</em>
                            </div>
                            
                            <div class="exchange-item">
                                <span class="emoji">🎯</span>
                                <strong>They offer to teach:</strong>
                                <span class="skill-highlight"><?php echo htmlspecialchars($request['skill_offered']); ?></span>
                                <em>(to you)</em>
                            </div>
                        </div>
                        
                        <div class="exchange-actions">
                            <form method="POST" class="action-form">
                                <input type="hidden" name="match_id" value="<?php echo $request['match_id']; ?>">
                                <button type="submit" name="accept_request" class="btn btn-success">
                                    <span class="emoji">✅</span> Accept
                                </button>
                            </form>
                            <form method="POST" class="action-form">
                                <input type="hidden" name="match_id" value="<?php echo $request['match_id']; ?>">
                                <button type="submit" name="decline_request" class="btn btn-secondary">
                                    <span class="emoji">❌</span> Decline
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p class="emoji">📭</p>
                <p>No incoming requests at the moment.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Active Exchanges -->
    <div class="exchange-section">
        <h3><span class="emoji">🔄</span> Active Exchanges (<?php echo count($active_exchanges); ?>)</h3>
        
        <?php if ($active_exchanges): ?>
            <div class="exchanges-grid">
                <?php foreach ($active_exchanges as $exchange): ?>
                    <div class="exchange-card active">
                        <div class="exchange-header">
                            <h4>Exchange with <?php echo htmlspecialchars($exchange['partner_name']); ?></h4>
                            <span class="exchange-date">Started: <?php echo date('M j, Y', strtotime($exchange['accepted_at'])); ?></span>
                        </div>
                        
                        <div class="exchange-progress">
                            <div class="progress-item">
                                <span class="emoji">🎓</span>
                                <strong>You're learning:</strong>
                                <span class="skill-highlight"><?php echo htmlspecialchars($exchange['skill_you_learn']); ?></span>
                            </div>
                            
                            <div class="progress-item">
                                <span class="emoji">👨‍🏫</span>
                                <strong>You're teaching:</strong>
                                <span class="skill-highlight"><?php echo htmlspecialchars($exchange['skill_you_teach']); ?></span>
                            </div>
                        </div>
                        
                        <div class="exchange-actions">
                            <a href="chat.php?match_id=<?php echo $exchange['match_id']; ?>" class="btn btn-primary">
                                <span class="emoji">💬</span> Chat
                            </a>
                            <form method="POST" class="action-form">
                                <input type="hidden" name="match_id" value="<?php echo $exchange['match_id']; ?>">
                                <button type="submit" name="complete_exchange" class="btn btn-success">
                                    <span class="emoji">🏁</span> Complete
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p class="emoji">⏳</p>
                <p>No active exchanges. Accept a request to get started!</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Sent Requests -->
    <div class="exchange-section">
        <h3><span class="emoji">📤</span> Sent Requests (<?php echo count($sent_requests); ?>)</h3>
        
        <?php if ($sent_requests): ?>
            <div class="requests-grid">
                <?php foreach ($sent_requests as $request): ?>
                    <div class="exchange-card sent">
                        <div class="exchange-header">
                            <h4>Request to <?php echo htmlspecialchars($request['receiver_name']); ?></h4>
                            <span class="request-date">Sent: <?php echo date('M j, Y', strtotime($request['created_at'])); ?></span>
                        </div>
                        
                        <div class="exchange-details">
                            <div class="exchange-item">
                                <span class="emoji">🎁</span>
                                <strong>You offer to teach:</strong>
                                <span class="skill-highlight"><?php echo htmlspecialchars($request['skill_you_offer']); ?></span>
                            </div>
                            
                            <div class="exchange-item">
                                <span class="emoji">🎯</span>
                                <strong>You want to learn:</strong>
                                <span class="skill-highlight"><?php echo htmlspecialchars($request['skill_you_want']); ?></span>
                            </div>
                        </div>
                        
                        <div class="exchange-status">
                            <span class="status pending">⏳ Waiting for response</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p class="emoji">📝</p>
                <p>No sent requests. <a href="matches.php">Find people to exchange with!</a></p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Completed Exchanges -->
    <div class="exchange-section">
        <h3><span class="emoji">🏆</span> Completed Exchanges (<?php echo count($completed_exchanges); ?>)</h3>
        
        <?php if ($completed_exchanges): ?>
            <div class="exchanges-grid">
                <?php foreach ($completed_exchanges as $exchange): ?>
                    <div class="exchange-card completed">
                        <div class="exchange-header">
                            <h4>Exchange with <?php echo htmlspecialchars($exchange['partner_name']); ?></h4>
                            <span class="exchange-date">Completed: <?php echo date('M j, Y', strtotime($exchange['completed_at'])); ?></span>
                        </div>
                        
                        <div class="exchange-progress">
                            <div class="progress-item">
                                <span class="emoji">🎓</span>
                                <strong>You learned:</strong>
                                <span class="skill-highlight"><?php echo htmlspecialchars($exchange['skill_you_learned']); ?></span>
                            </div>
                            
                            <div class="progress-item">
                                <span class="emoji">👨‍🏫</span>
                                <strong>You taught:</strong>
                                <span class="skill-highlight"><?php echo htmlspecialchars($exchange['skill_you_taught']); ?></span>
                            </div>
                        </div>
                        
                        <div class="exchange-actions">
                            <a href="feedback.php?match_id=<?php echo $exchange['match_id']; ?>" class="btn btn-primary">
                                <span class="emoji">⭐</span> Leave Feedback
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p class="emoji">🎯</p>
                <p>No completed exchanges yet. Complete your first exchange to see it here!</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'partials/footer.php'; ?>