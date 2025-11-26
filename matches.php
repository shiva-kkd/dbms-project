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

// Handle connection requests
if ($_POST && isset($_POST['send_request'])) {
    $target_user_id = $_POST['target_user_id'];
    $skill_offered = $_POST['skill_offered'];
    $skill_wanted = $_POST['skill_wanted'];
    
    try {
        // Create a match record
        $sql = "INSERT INTO matches (user1_id, user2_id, skill_offered_by_user1, skill_offered_by_user2, status) 
                VALUES (?, ?, ?, ?, 'Pending')";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$user_id, $target_user_id, $skill_offered, $skill_wanted]);
        
        $success = "Skill exchange request sent!";
    } catch(PDOException $e) {
        $error = "Failed to send request: " . $e->getMessage();
    }
}

// Get potential matches - fixed SQL query
// $matches_sql = "
//     SELECT DISTINCT
//         u.user_id,
//         u.name,
//         u.location,
//         u.bio,
//         -- Skills they offer that you want
//         offered_skills.skill_name as they_offer,
//         offered_skills.skill_id as they_offer_id,
//         u_offered.expertise_level as their_expertise,
//         -- Skills they want that you offer  
//         wanted_skills.skill_name as they_want,
//         wanted_skills.skill_id as they_want_id,
//         u_wanted.proficiency_goal as their_goal
//     FROM users u
//     -- Join with skills they OFFER that match what you WANT
//     JOIN user_skills_offered u_offered ON u.user_id = u_offered.user_id
//     JOIN skills offered_skills ON u_offered.skill_id = offered_skills.skill_id
//     -- Join with skills they WANT that match what you OFFER
//     JOIN user_skills_wanted u_wanted ON u.user_id = u_wanted.user_id  
//     JOIN skills wanted_skills ON u_wanted.skill_id = wanted_skills.skill_id
//     -- Check if they offer what you want
//     WHERE u_offered.skill_id IN (
//         SELECT skill_id FROM user_skills_wanted WHERE user_id = ?
//     )
//     -- Check if they want what you offer
//     AND u_wanted.skill_id IN (
//         SELECT skill_id FROM user_skills_offered WHERE user_id = ?
//     )
//     AND u.user_id != ?
//     AND u.is_active = TRUE
//     ORDER BY u.name
// ";

// $matches_stmt = $conn->prepare($matches_sql);
// $matches_stmt->execute([$user_id, $user_id, $user_id]);
// $potential_matches = $matches_stmt->fetchAll();

// In matches.php - Replace the $matches_sql query with this:

$matches_sql = "
    SELECT DISTINCT
        u.user_id,
        u.name,
        u.location,
        u.bio,
        offered_skills.skill_name as they_offer,
        offered_skills.skill_id as they_offer_id,
        u_offered.expertise_level as their_expertise,
        wanted_skills.skill_name as they_want,
        wanted_skills.skill_id as they_want_id,
        u_wanted.proficiency_goal as their_goal
    FROM users u
    JOIN user_skills_offered u_offered ON u.user_id = u_offered.user_id
    JOIN skills offered_skills ON u_offered.skill_id = offered_skills.skill_id
    JOIN user_skills_wanted u_wanted ON u.user_id = u_wanted.user_id  
    JOIN skills wanted_skills ON u_wanted.skill_id = wanted_skills.skill_id
    WHERE u_offered.skill_id IN (
        SELECT skill_id FROM user_skills_wanted WHERE user_id = ?
    )
    AND u_wanted.skill_id IN (
        SELECT skill_id FROM user_skills_offered WHERE user_id = ?
    )
    AND u.user_id != ?
    AND u.is_active = TRUE
    ORDER BY u.name
";

$matches_stmt = $conn->prepare($matches_sql);
$matches_stmt->execute([$user_id, $user_id, $user_id]);
$potential_matches = $matches_stmt->fetchAll();

// Get user's skills for display
$user_offered_sql = "
    SELECT s.skill_id, s.skill_name 
    FROM user_skills_offered uso 
    JOIN skills s ON uso.skill_id = s.skill_id 
    WHERE uso.user_id = ?
";
$user_offered_stmt = $conn->prepare($user_offered_sql);
$user_offered_stmt->execute([$user_id]);
$user_offered_skills = $user_offered_stmt->fetchAll();

$user_wanted_sql = "
    SELECT s.skill_id, s.skill_name 
    FROM user_skills_wanted usw 
    JOIN skills s ON usw.skill_id = s.skill_id 
    WHERE usw.user_id = ?
";
$user_wanted_stmt = $conn->prepare($user_wanted_sql);
$user_wanted_stmt->execute([$user_id]);
$user_wanted_skills = $user_wanted_stmt->fetchAll();
?>

<?php include 'partials/header.php'; ?>
<?php include 'partials/navigation.php'; ?>

<div class="container">
    <h2>🔍 Find Skill Exchange Partners</h2>
    <p class="welcome-message">Discover people who want to learn what you teach and can teach what you want to learn!</p>
    
    <?php if (isset($success)): ?>
        <div class="success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <!-- User's Current Skills Summary -->
    <div class="skills-summary">
        <div class="card">
            <h3><span class="emoji">🎯</span> Your Skill Exchange Profile</h3>
            <div class="summary-grid">
                <div class="summary-item">
                    <h4>You Offer:</h4>
                    <?php if ($user_offered_skills): ?>
                        <ul class="skills-tags">
                            <?php foreach ($user_offered_skills as $skill): ?>
                                <li class="skill-tag offer"><?php echo htmlspecialchars($skill['skill_name']); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="no-skills">No skills offered yet</p>
                    <?php endif; ?>
                </div>
                <div class="summary-item">
                    <h4>You Want:</h4>
                    <?php if ($user_wanted_skills): ?>
                        <ul class="skills-tags">
                            <?php foreach ($user_wanted_skills as $skill): ?>
                                <li class="skill-tag want"><?php echo htmlspecialchars($skill['skill_name']); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="no-skills">No skills wanted yet</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Potential Matches -->
    <div class="matches-section">
        <h3><span class="emoji">🤝</span> Potential Matches (<?php echo count($potential_matches); ?>)</h3>
        
        <?php if ($potential_matches): ?>
            <div class="matches-grid">
                <?php foreach ($potential_matches as $match): ?>
                    <div class="match-card">
                        <div class="match-header">
                            <h4><?php echo htmlspecialchars($match['name']); ?></h4>
                            <span class="location">📍 <?php echo htmlspecialchars($match['location'] ?: 'Location not specified'); ?></span>
                        </div>
                        
                        <?php if ($match['bio']): ?>
                            <p class="bio">"<?php echo htmlspecialchars($match['bio']); ?>"</p>
                        <?php endif; ?>
                        
                        <div class="exchange-details">
                            <div class="exchange-item">
                                <span class="emoji">🎁</span>
                                <strong>They can teach you:</strong>
                                <span class="skill-highlight"><?php echo htmlspecialchars($match['they_offer']); ?></span>
                                <small>(<?php echo htmlspecialchars($match['their_expertise']); ?> level)</small>
                            </div>
                            
                            <div class="exchange-item">
                                <span class="emoji">🎯</span>
                                <strong>They want to learn:</strong>
                                <span class="skill-highlight"><?php echo htmlspecialchars($match['they_want']); ?></span>
                                <small>(Goal: <?php echo htmlspecialchars($match['their_goal']); ?>)</small>
                            </div>
                        </div>
                        
                        <form method="POST" class="request-form">
                            <input type="hidden" name="target_user_id" value="<?php echo $match['user_id']; ?>">
                            <input type="hidden" name="skill_offered" value="<?php echo $match['they_want_id']; ?>">
                            <input type="hidden" name="skill_wanted" value="<?php echo $match['they_offer_id']; ?>">
                            <button type="submit" name="send_request" class="btn btn-primary">
                                <span class="emoji">✉️</span> Send Exchange Request
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card empty-matches">
                <div class="empty-state">
                    <p class="emoji">🔍</p>
                    <h4>No matches found yet</h4>
                    <p>We couldn't find any perfect matches based on your current skills.</p>
                    <div class="suggestions">
                        <p><strong>Try these:</strong></p>
                        <ul>
                            <li>Add more skills to your profile</li>
                            <li>Check back later as new users join</li>
                            <li>Consider broadening your skill interests</li>
                        </ul>
                    </div>
                    <a href="skills.php" class="btn btn-primary">Add More Skills</a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- How it works -->
    <div class="info-card">
        <div class="card">
            <h3><span class="emoji">💡</span> How Skill Matching Works</h3>
            <div class="steps">
                <div class="step">
                    <span class="step-number">1</span>
                    <p>You add skills you can teach and skills you want to learn</p>
                </div>
                <div class="step">
                    <span class="step-number">2</span>
                    <p>Our system finds people who want to learn what you teach</p>
                </div>
                <div class="step">
                    <span class="step-number">3</span>
                    <p>You connect and arrange skill exchange sessions</p>
                </div>
                <div class="step">
                    <span class="step-number">4</span>
                    <p>Both of you learn new skills without any money involved!</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'partials/footer.php'; ?>