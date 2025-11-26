<?php
// setup_database.php - Run this once to create your database

echo "<h2>Setting up Skill Exchange Database...</h2>";

try {
    // Connect to MySQL (without selecting database first)
    $pdo = new PDO("mysql:host=localhost", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS skill_exchange");
    $pdo->exec("USE skill_exchange");
    
    echo "✅ Database created successfully!<br>";
    
    // Create users table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            user_id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            location VARCHAR(100),
            bio TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            is_active BOOLEAN DEFAULT TRUE
        )
    ");
    echo "✅ Users table created!<br>";
    
    // Create skills table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS skills (
            skill_id INT AUTO_INCREMENT PRIMARY KEY,
            skill_name VARCHAR(100) UNIQUE NOT NULL,
            category VARCHAR(50),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    echo "✅ Skills table created!<br>";
    
    // Create offered skills table
    $pdo->exec("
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
    echo "✅ Offered skills table created!<br>";
    
    // Create wanted skills table
    $pdo->exec("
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
    echo "✅ Wanted skills table created!<br>";
    
    // Insert sample skills
    $pdo->exec("
        INSERT IGNORE INTO skills (skill_name, category) VALUES
        ('Guitar', 'Music'),
        ('Web Design', 'Technical'),
        ('Photography', 'Art'),
        ('Cooking', 'Culinary'),
        ('Python Programming', 'Technical'),
        ('Graphic Design', 'Art'),
        ('Yoga', 'Fitness'),
        ('Spanish Language', 'Language')
    ");
    echo "✅ Sample skills added!<br>";
    
    echo "<h3 style='color: green;'>🎉 Database setup completed successfully!</h3>";
    echo "<p><a href='index.php'>Go to Homepage</a></p>";
    
} catch(PDOException $e) {
    echo "<h3 style='color: red;'>Error: " . $e->getMessage() . "</h3>";
    echo "<p>Make sure MySQL is running in XAMPP control panel.</p>";
}
?>