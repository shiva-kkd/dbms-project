<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/constants.php';
require_once 'config/database.php';

echo "<h2>Creating Missing Tables...</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Create user_skills_offered table
    $conn->exec("
        CREATE TABLE IF NOT EXISTS user_skills_offered (
            offered_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            skill_id INT,
            expertise_level ENUM('Beginner', 'Intermediate', 'Expert'),
            description TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
            FOREIGN KEY (skill_id) REFERENCES skills(skill_id) ON DELETE CASCADE
        )
    ");
    echo "✅ user_skills_offered table created!<br>";
    
    // Create user_skills_wanted table
    $conn->exec("
        CREATE TABLE IF NOT EXISTS user_skills_wanted (
            wanted_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            skill_id INT,
            proficiency_goal ENUM('Beginner', 'Intermediate', 'Expert'),
            description TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
            FOREIGN KEY (skill_id) REFERENCES skills(skill_id) ON DELETE CASCADE
        )
    ");
    echo "✅ user_skills_wanted table created!<br>";
    
    // Create matches table
    $conn->exec("
        CREATE TABLE IF NOT EXISTS matches (
            match_id INT AUTO_INCREMENT PRIMARY KEY,
            user1_id INT,
            user2_id INT,
            skill_offered_by_user1 INT,
            skill_offered_by_user2 INT,
            status ENUM('Pending', 'Accepted', 'Completed', 'Rejected') DEFAULT 'Pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            accepted_at TIMESTAMP NULL,
            completed_at TIMESTAMP NULL,
            FOREIGN KEY (user1_id) REFERENCES users(user_id),
            FOREIGN KEY (user2_id) REFERENCES users(user_id),
            FOREIGN KEY (skill_offered_by_user1) REFERENCES skills(skill_id),
            FOREIGN KEY (skill_offered_by_user2) REFERENCES skills(skill_id)
        )
    ");
    echo "✅ matches table created!<br>";
    
    // Create feedback table
    $conn->exec("
        CREATE TABLE IF NOT EXISTS feedback (
            feedback_id INT AUTO_INCREMENT PRIMARY KEY,
            match_id INT,
            from_user_id INT,
            to_user_id INT,
            rating INT CHECK (rating >= 1 AND rating <= 5),
            comment TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (match_id) REFERENCES matches(match_id),
            FOREIGN KEY (from_user_id) REFERENCES users(user_id),
            FOREIGN KEY (to_user_id) REFERENCES users(user_id)
        )
    ");
    echo "✅ feedback table created!<br>";
    
    echo "<h3 style='color: green;'>🎉 All tables created successfully!</h3>";
    echo "<p><a href='dashboard.php'>Go to Dashboard</a></p>";
    
} catch(PDOException $e) {
    echo "<h3 style='color: red;'>Error: " . $e->getMessage() . "</h3>";
}
?>