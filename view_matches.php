<?php
require_once 'config/constants.php';
require_once 'config/database.php';

$db = new Database();
$conn = $db->getConnection();

echo "<h3>Users in System:</h3>";
$users = $conn->query("SELECT user_id, name, email FROM users")->fetchAll();
foreach ($users as $user) {
    echo "ID: {$user['user_id']} - {$user['name']} ({$user['email']})<br>";
}

echo "<h3>Matches Created:</h3>";
$matches = $conn->query("SELECT * FROM matches")->fetchAll();
if ($matches) {
    foreach ($matches as $match) {
        echo "Match ID: {$match['match_id']} - User1: {$match['user1_id']} → User2: {$match['user2_id']} - Status: {$match['status']}<br>";
    }
} else {
    echo "No matches yet<br>";
}
?>