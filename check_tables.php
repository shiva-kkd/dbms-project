<?php
require_once 'config/constants.php';
require_once 'config/database.php';

$db = new Database();
$conn = $db->getConnection();

$tables = ['users', 'skills', 'user_skills_offered', 'user_skills_wanted', 'matches', 'messages', 'feedback'];

echo "<h3>Database Tables Status</h3>";
foreach ($tables as $table) {
    $sql = "SHOW TABLES LIKE '$table'";
    $stmt = $conn->query($sql);
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✅ $table table exists</p>";
        
        // Count rows
        $count_sql = "SELECT COUNT(*) as count FROM $table";
        $count_stmt = $conn->query($count_sql);
        $count = $count_stmt->fetch()['count'];
        echo "<p style='margin-left: 20px;'>📊 Records: $count</p>";
    } else {
        echo "<p style='color: red;'>❌ $table table missing</p>";
    }
}
?>