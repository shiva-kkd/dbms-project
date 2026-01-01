<?php
require_once 'config/constants.php';
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$db = new Database();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

// Initialize variables to avoid undefined errors
$offered_skills = [];
$wanted_skills = [];
$potential_matches = [];

try {
    // Get user's offered skills
    $offered_skills_sql = "
        SELECT s.skill_name, uso.expertise_level 
        FROM user_skills_offered uso 
        JOIN skills s ON uso.skill_id = s.skill_id 
        WHERE uso.user_id = ?
    ";
    $offered_stmt = $conn->prepare($offered_skills_sql);
    $offered_stmt->execute([$user_id]);
    $offered_skills = $offered_stmt->fetchAll();

    // Get user's wanted skills
    $wanted_skills_sql = "
        SELECT s.skill_name, usw.proficiency_goal 
        FROM user_skills_wanted usw 
        JOIN skills s ON usw.skill_id = s.skill_id 
        WHERE usw.user_id = ?
    ";
    $wanted_stmt = $conn->prepare($wanted_skills_sql);
    $wanted_stmt->execute([$user_id]);
    $wanted_skills = $wanted_stmt->fetchAll();

    // Get potential matches (simplified for now)
    $matches_sql = "
        SELECT u.user_id, u.name, u.location, s.skill_name as offered_skill
        FROM users u
        JOIN user_skills_offered uso ON u.user_id = uso.user_id
        JOIN skills s ON uso.skill_id = s.skill_id
        WHERE u.user_id != ?
        LIMIT 3
    ";
    $matches_stmt = $conn->prepare($matches_sql);
    $matches_stmt->execute([$user_id]);
    $potential_matches = $matches_stmt->fetchAll();
    
} catch (PDOException $e) {
    // Silently handle errors - they won't break the page
    error_log("Dashboard error: " . $e->getMessage());
}
?>

<?php include 'partials/header.php'; ?>
<?php include 'partials/navigation.php'; ?>

<div class="container">
    <h2>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>! 👋</h2>
    <p class="welcome-message">Ready to exchange skills and learn something new?</p>
    
    <div class="dashboard-grid">
        <!-- My Offered Skills Card -->
        <div class="card">
            <h3>🛠️ My Offered Skills</h3>
            <?php if (!empty($offered_skills)): ?>
                <ul class="skills-list">
                    <?php foreach ($offered_skills as $skill): ?>
                        <li>
                            <strong><?php echo htmlspecialchars($skill['skill_name']); ?></strong>
                            <span class="skill-level">(<?php echo htmlspecialchars($skill['expertise_level']); ?>)</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="no-skills">No skills offered yet.</p>
                <a href="skills.php" class="btn btn-small">Add Skills</a>
            <?php endif; ?>
        </div>
        
        <!-- Skills I Want to Learn Card -->
        <div class="card">
            <h3>🎓 Skills I Want to Learn</h3>
            <?php if (!empty($wanted_skills)): ?>
                <ul class="skills-list">
                    <?php foreach ($wanted_skills as $skill): ?>
                        <li>
                            <strong><?php echo htmlspecialchars($skill['skill_name']); ?></strong>
                            <span class="skill-level">(Goal: <?php echo htmlspecialchars($skill['proficiency_goal']); ?>)</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="no-skills">No skills wanted yet.</p>
                <a href="skills.php" class="btn btn-small">Add Skills</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Quick Stats -->
    <!-- <div class="stats-grid">
        <div class="stat-card">
            <h4>Skills I Offer</h4>
            <div class="stat-number"><?php echo count($offered_skills); ?></div>
        </div>
        <div class="stat-card">
            <h4>Skills I Want</h4>
            <div class="stat-number"><?php echo count($wanted_skills); ?></div>
        </div>
        <div class="stat-card">
            <h4>no.of users</h4>
            <div class="stat-number"><?php echo count($potential_matches); ?></div>
        </div>
    </div> -->

        <div class="stat-card">
            <h4>Skills I Offer</h4>
            <div class="stat-number"><?php echo count($offered_skills); ?></div>
        </div>
        <div class="stat-card">
            <h4>Skills I Want</h4>
            <div class="stat-number"><?php echo count($wanted_skills); ?></div>
        </div>

    <!-- Potential Matches Section
    <?php if (!empty($potential_matches)): ?>
        <div class="card">
            <h3>🤝 Potential Matches</h3>
            <div class="matches-grid">
                <?php foreach ($potential_matches as $match): ?>
                    <div class="match-card">
                        <h4><?php echo htmlspecialchars($match['name']); ?></h4>
                        <p><strong>Location:</strong> <?php echo htmlspecialchars($match['location'] ?: 'Not specified'); ?></p>
                        <p><strong>Offers:</strong> <?php echo htmlspecialchars($match['offered_skill']); ?></p>
                        <button class="btn btn-small">Connect</button>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="card">
            <h3>🤝 Potential Matches</h3>
            <p>No matches found yet. Add more skills to find people to exchange with!</p>
            <a href="skills.php" class="btn">Add Skills</a>
        </div>
    <?php endif; ?> -->

    <!-- Quick Actions -->
    <div class="quick-actions">
        <h3>Quick Actions</h3>
        <div class="action-buttons">
            <a href="skills.php" class="btn btn-primary">➕ Manage Skills</a>
            <a href="profile.php" class="btn">👤 Edit Profile</a>
        </div>
    </div>
</div>

<?php include 'partials/footer.php'; ?>