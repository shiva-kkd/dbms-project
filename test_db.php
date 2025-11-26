<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/constants.php';
require_once 'config/database.php';

echo "<h2>Testing Database Connection</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    echo "<p style='color: green;'>✅ Database connection successful!</p>";
    
    // Test if users table exists
    $stmt = $conn->query("SELECT COUNT(*) FROM users");
    $user_count = $stmt->fetchColumn();
    echo "<p>✅ Users table exists with $user_count users</p>";
    
    // Test if skills table exists  
    $stmt = $conn->query("SELECT COUNT(*) FROM skills");
    $skill_count = $stmt->fetchColumn();
    echo "<p>✅ Skills table exists with $skill_count skills</p>";
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
    echo "<p>Check your password in config/constants.php</p>";
}
?>