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

// Handle form submissions
if ($_POST) {
    if (isset($_POST['add_offered_skill'])) {
        $skill_id = $_POST['skill_id'];
        $expertise_level = $_POST['expertise_level'];
        $description = $_POST['description'];
        
        // Check if skill already offered
        $check_sql = "SELECT * FROM user_skills_offered WHERE user_id = ? AND skill_id = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->execute([$user_id, $skill_id]);
        
        if ($check_stmt->rowCount() == 0) {
            $sql = "INSERT INTO user_skills_offered (user_id, skill_id, expertise_level, description) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$user_id, $skill_id, $expertise_level, $description]);
            $success = "Skill added to your offerings!";
        } else {
            $error = "You already offer this skill!";
        }
    }
    
    if (isset($_POST['add_wanted_skill'])) {
        $skill_id = $_POST['skill_id'];
        $proficiency_goal = $_POST['proficiency_goal'];
        $description = $_POST['description'];
        
        // Check if skill already wanted
        $check_sql = "SELECT * FROM user_skills_wanted WHERE user_id = ? AND skill_id = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->execute([$user_id, $skill_id]);
        
        if ($check_stmt->rowCount() == 0) {
            $sql = "INSERT INTO user_skills_wanted (user_id, skill_id, proficiency_goal, description) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$user_id, $skill_id, $proficiency_goal, $description]);
            $success = "Skill added to your wanted list!";
        } else {
            $error = "You already want to learn this skill!";
        }
    }
    
    // Remove offered skill
    if (isset($_POST['remove_offered'])) {
        $offered_id = $_POST['offered_id'];
        $sql = "DELETE FROM user_skills_offered WHERE offered_id = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$offered_id, $user_id]);
        $success = "Skill removed from your offerings!";
    }
    
    // Remove wanted skill
    if (isset($_POST['remove_wanted'])) {
        $wanted_id = $_POST['wanted_id'];
        $sql = "DELETE FROM user_skills_wanted WHERE wanted_id = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$wanted_id, $user_id]);
        $success = "Skill removed from your wanted list!";
    }
}

// Get available skills
$skills_sql = "SELECT * FROM skills ORDER BY category, skill_name";
$skills = $conn->query($skills_sql)->fetchAll();

// Get user's current offered skills
$offered_skills_sql = "
    SELECT uso.offered_id, s.skill_id, s.skill_name, s.category, uso.expertise_level, uso.description 
    FROM user_skills_offered uso 
    JOIN skills s ON uso.skill_id = s.skill_id 
    WHERE uso.user_id = ?
    ORDER BY s.skill_name
";
$offered_stmt = $conn->prepare($offered_skills_sql);
$offered_stmt->execute([$user_id]);
$user_offered_skills = $offered_stmt->fetchAll();

// Get user's current wanted skills
$wanted_skills_sql = "
    SELECT usw.wanted_id, s.skill_id, s.skill_name, s.category, usw.proficiency_goal, usw.description 
    FROM user_skills_wanted usw 
    JOIN skills s ON usw.skill_id = s.skill_id 
    WHERE usw.user_id = ?
    ORDER BY s.skill_name
";
$wanted_stmt = $conn->prepare($wanted_skills_sql);
$wanted_stmt->execute([$user_id]);
$user_wanted_skills = $wanted_stmt->fetchAll();
?>

<?php include 'partials/header.php'; ?>
<?php include 'partials/navigation.php'; ?>

<div class="container">
    <h2>🛠️ Manage Your Skills</h2>
    <p class="welcome-message">Add skills you can teach and skills you want to learn!</p>
    
    <?php if (isset($success)): ?>
        <div class="success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div class="skills-grid">
        <!-- Add Offered Skill -->
        <div class="card">
            <h3><span class="emoji">➕</span> Add Skill You Can Teach</h3>
            <form method="POST">
                <div class="form-group">
                    <label>Select Skill:</label>
                    <select name="skill_id" required class="form-select">
                        <option value="">Choose a skill...</option>
                        <?php foreach ($skills as $skill): ?>
                            <option value="<?php echo $skill['skill_id']; ?>">
                                <?php echo htmlspecialchars($skill['skill_name']); ?> 
                                (<?php echo htmlspecialchars($skill['category']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Your Expertise Level:</label>
                    <select name="expertise_level" required class="form-select">
                        <option value="">Select your level</option>
                        <option value="Beginner">🎯 Beginner - Basic knowledge</option>
                        <option value="Intermediate">⚡ Intermediate - Comfortable teaching</option>
                        <option value="Expert">🏆 Expert - Advanced proficiency</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Description (optional):</label>
                    <textarea name="description" placeholder="What specifically can you teach? e.g., 'I can teach basic guitar chords and simple songs'" 
                              rows="3" class="form-textarea"></textarea>
                </div>
                
                <button type="submit" name="add_offered_skill" class="btn btn-primary">
                    <span class="emoji">✅</span> Add to My Offerings
                </button>
            </form>
        </div>
        
        <!-- Add Wanted Skill -->
        <div class="card">
            <h3><span class="emoji">🎯</span> Add Skill You Want to Learn</h3>
            <form method="POST">
                <div class="form-group">
                    <label>Select Skill:</label>
                    <select name="skill_id" required class="form-select">
                        <option value="">Choose a skill...</option>
                        <?php foreach ($skills as $skill): ?>
                            <option value="<?php echo $skill['skill_id']; ?>">
                                <?php echo htmlspecialchars($skill['skill_name']); ?> 
                                (<?php echo htmlspecialchars($skill['category']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Goal Proficiency:</label>
                    <select name="proficiency_goal" required class="form-select">
                        <option value="">Select your goal</option>
                        <option value="Beginner">🎯 Beginner - Learn basics</option>
                        <option value="Intermediate">⚡ Intermediate - Become comfortable</option>
                        <option value="Expert">🏆 Expert - Master the skill</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Description (optional):</label>
                    <textarea name="description" placeholder="What specifically do you want to learn? e.g., 'I want to learn web development with HTML/CSS'" 
                              rows="3" class="form-textarea"></textarea>
                </div>
                
                <button type="submit" name="add_wanted_skill" class="btn btn-primary">
                    <span class="emoji">✅</span> Add to My Wishlist
                </button>
            </form>
        </div>
    </div>
    
    <!-- Display Current Skills -->
    <div class="current-skills">
        <!-- Offered Skills -->
        <div class="card">
            <h3><span class="emoji">🛠️</span> Skills You Offer (<?php echo count($user_offered_skills); ?>)</h3>
            <?php if ($user_offered_skills): ?>
                <div class="skills-container">
                    <?php foreach ($user_offered_skills as $skill): ?>
                        <div class="skill-item">
                            <div class="skill-info">
                                <h4><?php echo htmlspecialchars($skill['skill_name']); ?></h4>
                                <span class="skill-category"><?php echo htmlspecialchars($skill['category']); ?></span>
                                <span class="skill-level-badge"><?php echo htmlspecialchars($skill['expertise_level']); ?></span>
                                <?php if ($skill['description']): ?>
                                    <p class="skill-description"><?php echo htmlspecialchars($skill['description']); ?></p>
                                <?php endif; ?>
                            </div>
                            <form method="POST" class="remove-form">
                                <input type="hidden" name="offered_id" value="<?php echo $skill['offered_id']; ?>">
                                <button type="submit" name="remove_offered" class="btn btn-small btn-secondary">
                                    <span class="emoji">❌</span> Remove
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p class="emoji">📝</p>
                    <p>No skills offered yet. Add some skills you can teach above!</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Wanted Skills -->
        <div class="card">
            <h3><span class="emoji">🎓</span> Skills You Want to Learn (<?php echo count($user_wanted_skills); ?>)</h3>
            <?php if ($user_wanted_skills): ?>
                <div class="skills-container">
                    <?php foreach ($user_wanted_skills as $skill): ?>
                        <div class="skill-item">
                            <div class="skill-info">
                                <h4><?php echo htmlspecialchars($skill['skill_name']); ?></h4>
                                <span class="skill-category"><?php echo htmlspecialchars($skill['category']); ?></span>
                                <span class="skill-level-badge goal">Goal: <?php echo htmlspecialchars($skill['proficiency_goal']); ?></span>
                                <?php if ($skill['description']): ?>
                                    <p class="skill-description"><?php echo htmlspecialchars($skill['description']); ?></p>
                                <?php endif; ?>
                            </div>
                            <form method="POST" class="remove-form">
                                <input type="hidden" name="wanted_id" value="<?php echo $skill['wanted_id']; ?>">
                                <button type="submit" name="remove_wanted" class="btn btn-small btn-secondary">
                                    <span class="emoji">❌</span> Remove
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p class="emoji">🎯</p>
                    <p>No skills wanted yet. Add skills you want to learn above!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Quick Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <h4>Skills I Offer</h4>
            <div class="stat-number"><?php echo count($user_offered_skills); ?></div>
        </div>
        <div class="stat-card">
            <h4>Skills I Want</h4>
            <div class="stat-number"><?php echo count($user_wanted_skills); ?></div>
        </div>
        <div class="stat-card">
            <h4>Total Skills Available</h4>
            <div class="stat-number"><?php echo count($skills); ?></div>
        </div>
    </div>
</div>

<?php include 'partials/footer.php'; ?>