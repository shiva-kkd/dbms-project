<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Use your actual MySQL password here
$host = 'localhost';
$dbname = 'skill_exchange';
$username = 'root';
$password = '8055'; // ← PUT YOUR ACTUAL MYSQL PASSWORD HERE

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>🔧 Fixing Messages Table...</h2>";
    
    // First, check if table exists
    $check = $conn->query("SHOW TABLES LIKE 'messages'");
    if ($check->rowCount() > 0) {
        echo "<p style='color: green;'>✅ Messages table already exists!</p>";
        
        // Test inserting a message
        try {
            $test_sql = "INSERT INTO messages (match_id, from_user_id, to_user_id, message) VALUES (1, 1, 2, 'Test message')";
            $conn->exec($test_sql);
            echo "<p style='color: green;'>✅ Messages table working - can insert data!</p>";
        } catch(Exception $e) {
            echo "<p style='color: orange;'>⚠️ Table exists but test insert failed (this is normal if match_id 1 doesn't exist)</p>";
        }
    } else {
        // Create the table
        $sql = "CREATE TABLE messages (
            message_id INT AUTO_INCREMENT PRIMARY KEY,
            match_id INT,
            from_user_id INT,
            to_user_id INT,
            message TEXT NOT NULL,
            is_read BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        
        $conn->exec($sql);
        echo "<p style='color: green;'>✅ Messages table created successfully!</p>";
    }
    
    // Show all tables
    echo "<h3>📊 All Tables in Database:</h3>";
    $tables = $conn->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        // Count records in each table
        $count = $conn->query("SELECT COUNT(*) as c FROM $table")->fetch()['c'];
        echo "<p>✅ $table ($count records)</p>";
    }
    
    echo "<p><a href='exchanges.php' style='color: green; font-weight: bold;'>🎉 Go to Exchanges to test chat!</a></p>";
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>❌ Database Error: " . $e->getMessage() . "</p>";
    echo "<p><strong>Solution:</strong> Update the password in this file (line 8) to match your MySQL password.</p>";
    echo "<p>Common passwords to try: '', 'root', 'password', '1234'</p>";
}
?>