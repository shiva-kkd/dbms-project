<?php
// setup_with_password.php - Manual password input

if ($_POST && isset($_POST['password'])) {
    $password = $_POST['password'];
    
    try {
        $pdo = new PDO("mysql:host=localhost", "root", $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Create database
        $pdo->exec("CREATE DATABASE IF NOT EXISTS skill_exchange");
        $pdo->exec("USE skill_exchange");
        
        // Create tables (same as before)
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
        
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS skills (
                skill_id INT AUTO_INCREMENT PRIMARY KEY,
                skill_name VARCHAR(100) UNIQUE NOT NULL,
                category VARCHAR(50),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        // ... (include all other table creation queries from previous setup)
        
        // Insert sample skills
        $pdo->exec("
            INSERT IGNORE INTO skills (skill_name, category) VALUES
            ('Guitar', 'Music'), ('Web Design', 'Technical'), ('Photography', 'Art'),
            ('Cooking', 'Culinary'), ('Python Programming', 'Technical'), ('Graphic Design', 'Art'),
            ('Yoga', 'Fitness'), ('Spanish Language', 'Language')
        ");
        
        // Update constants.php with the correct password
        $constants_content = "<?php
// Database constants
define('DB_HOST', 'localhost');
define('DB_NAME', 'skill_exchange');
define('DB_USER', 'root');
define('DB_PASS', '" . addslashes($password) . "');

// App constants
define('APP_NAME', 'Skill Exchange Platform');
define('BASE_URL', 'http://localhost/skill_exchange/');

// Session configuration
session_start();
?>";
        
        file_put_contents('config/constants.php', $constants_content);
        
        echo "<h3 style='color: green;'>🎉 Database setup completed successfully!</h3>";
        echo "<p>Password has been saved to config.</p>";
        echo "<p><a href='index.php'>Go to Homepage</a> | <a href='register.php'>Test Registration</a></p>";
        
    } catch(PDOException $e) {
        echo "<h3 style='color: red;'>Error: " . $e->getMessage() . "</h3>";
        echo "<p><a href='setup_with_password.php'>Try again with different password</a></p>";
    }
    
} else {
    // Show password form
    echo "
    <h2>MySQL Setup - Enter Password</h2>
    <p>Please enter your MySQL root password:</p>
    
    <form method='POST' style='max-width: 400px; margin: 20px;'>
        <input type='password' name='password' placeholder='MySQL root password' required style='width: 100%; padding: 10px; margin: 10px 0;'>
        <button type='submit' style='width: 100%; padding: 10px; background: #3498db; color: white; border: none;'>Setup Database</button>
    </form>
    
    <p><strong>Common passwords to try:</strong> (leave empty), 'root', 'password', '1234'</p>
    <p>If none work, check your MySQL 9.5 configuration for the correct password.</p>
    ";
}
?>