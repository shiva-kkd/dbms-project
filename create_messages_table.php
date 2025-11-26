<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/constants.php';
require_once 'config/database.php';

echo "<h2>Creating Messages Table...</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Create messages table
    $sql = "
        CREATE TABLE IF NOT EXISTS messages (
            message_id INT AUTO_INCREMENT PRIMARY KEY,
            match_id INT,
            from_user_id INT,
            to_user_id INT,
            message TEXT NOT NULL,
            is_read BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (match_id) REFERENCES matches(match_id) ON DELETE CASCADE,
            FOREIGN KEY (from_user_id) REFERENCES users(user_id),
            FOREIGN KEY (to_user_id) REFERENCES users(user_id)
        )
    ";
    
    $conn->exec($sql);
    echo "<p style='color: green;'>✅ Messages table created successfully!</p>";
    
    // Verify table was created
    $check_sql = "SHOW TABLES LIKE 'messages'";
    $stmt = $conn->query($check_sql);
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✅ Messages table verified and ready to use!</p>";
    } else {
        echo "<p style='color: red;'>❌ Messages table not found!</p>";
    }
    
    echo "<p><a href='exchanges.php'>Go to Exchanges</a> to test the chat system.</p>";
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
    
    // If foreign key constraint fails, try without foreign keys first
    if (strpos($e->getMessage(), 'foreign key constraint') !== false) {
        echo "<p>Trying without foreign keys...</p>";
        
        $simple_sql = "
            CREATE TABLE IF NOT EXISTS messages (
                message_id INT AUTO_INCREMENT PRIMARY KEY,
                match_id INT,
                from_user_id INT,
                to_user_id INT,
                message TEXT NOT NULL,
                is_read BOOLEAN DEFAULT FALSE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ";
        
        try {
            $conn->exec($simple_sql);
            echo "<p style='color: green;'>✅ Messages table created (without foreign keys)!</p>";
        } catch(PDOException $e2) {
            echo "<p style='color: red;'>❌ Error creating table: " . $e2->getMessage() . "</p>";
        }
    }
}
?>