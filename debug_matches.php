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

echo "<h2>🔍 Debug Matching System</h2>";
echo "<p>Logged in as: <strong>" . $_SESSION['user_name'] . "</strong> (User ID: $user_id)</p>";

// Check user's skills
echo "<h3>📊 Your Skills:</h3>";

// Your offered skills
$offered_sql = "SELECT s.skill_name FROM user_skills_offered uso JOIN skills s ON uso.skill_id = s.skill_id WHERE uso.user_id = ?";
$offered_stmt = $conn->prepare($offered_sql);
$offered_stmt->execute([$user_id]);
$your_offered = $offered_stmt->fetchAll();

echo "<h4>🛠️ You Offer:</h4>";
if ($your_offered) {
    foreach ($your_offered as $skill) {
        echo "<p>✅ " . $skill['skill_name'] . "</p>";
    }
} else {
    echo "<p style='color: red;'>❌ No skills offered!</p>";
}

// Your wanted skills
$wanted_sql = "SELECT s.skill_name FROM user_skills_wanted usw JOIN skills s ON usw.skill_id = s.skill_id WHERE usw.user_id = ?";
$wanted_stmt = $conn->prepare($wanted_sql);
$wanted_stmt->execute([$user_id]);
$your_wanted = $wanted_stmt->fetchAll();

echo "<h4>🎯 You Want:</h4>";
if ($your_wanted) {
    foreach ($your_wanted as $skill) {
        echo "<p>✅ " . $skill['skill_name'] . "</p>";
    }
} else {
    echo "<p style='color: red;'>❌ No skills wanted!</p>";
}

// Check other users and their skills
echo "<h3>👥 Other Users in System:</h3>";
$users_sql = "SELECT user_id, name, email FROM users WHERE user_id != ?";
$users_stmt = $conn->prepare($users_sql);
$users_stmt->execute([$user_id]);
$other_users = $users_stmt->fetchAll();

foreach ($other_users as $user) {
    echo "<div style='border: 1px solid #ccc; margin: 10px; padding: 10px;'>";
    echo "<h4>" . $user['name'] . " (ID: " . $user['user_id'] . ")</h4>";
    
    // Their offered skills
    $their_offered_sql = "SELECT s.skill_name FROM user_skills_offered uso JOIN skills s ON uso.skill_id = s.skill_id WHERE uso.user_id = ?";
    $their_offered_stmt = $conn->prepare($their_offered_sql);
    $their_offered_stmt->execute([$user['user_id']]);
    $their_offered = $their_offered_stmt->fetchAll();
    
    echo "<p><strong>They Offer:</strong> ";
    if ($their_offered) {
        foreach ($their_offered as $skill) {
            echo $skill['skill_name'] . ", ";
        }
    } else {
        echo "<span style='color: red;'>Nothing</span>";
    }
    echo "</p>";
    
    // Their wanted skills
    $their_wanted_sql = "SELECT s.skill_name FROM user_skills_wanted usw JOIN skills s ON usw.skill_id = s.skill_id WHERE usw.user_id = ?";
    $their_wanted_stmt = $conn->prepare($their_wanted_sql);
    $their_wanted_stmt->execute([$user['user_id']]);
    $their_wanted = $their_wanted_stmt->fetchAll();
    
    echo "<p><strong>They Want:</strong> ";
    if ($their_wanted) {
        foreach ($their_wanted as $skill) {
            echo $skill['skill_name'] . ", ";
        }
    } else {
        echo "<span style='color: red;'>Nothing</span>";
    }
    echo "</p>";
    
    echo "</div>";
}

// Test the matching query
echo "<h3>🔍 Testing Matching Query:</h3>";
$test_matches_sql = "
    SELECT DISTINCT
        u.user_id,
        u.name,
        offered_skills.skill_name as they_offer,
        wanted_skills.skill_name as they_want
    FROM users u
    JOIN user_skills_offered u_offered ON u.user_id = u_offered.user_id
    JOIN skills offered_skills ON u_offered.skill_id = offered_skills.skill_id
    JOIN user_skills_wanted u_wanted ON u.user_id = u_wanted.user_id  
    JOIN skills wanted_skills ON u_wanted.skill_id = wanted_skills.skill_id
    WHERE u_offered.skill_id IN (SELECT skill_id FROM user_skills_wanted WHERE user_id = ?)
    AND u_wanted.skill_id IN (SELECT skill_id FROM user_skills_offered WHERE user_id = ?)
    AND u.user_id != ?
";

echo "<p>Query being used:</p>";
echo "<pre>" . htmlspecialchars($test_matches_sql) . "</pre>";

$test_stmt = $conn->prepare($test_matches_sql);
$test_stmt->execute([$user_id, $user_id, $user_id]);
$test_matches = $test_stmt->fetchAll();

if ($test_matches) {
    echo "<p style='color: green;'>✅ Found " . count($test_matches) . " potential matches!</p>";
    foreach ($test_matches as $match) {
        echo "<div style='background: #e8f5e8; padding: 10px; margin: 5px;'>";
        echo "<strong>" . $match['name'] . "</strong><br>";
        echo "They offer: " . $match['they_offer'] . "<br>";
        echo "They want: " . $match['they_want'];
        echo "</div>";
    }
} else {
    echo "<p style='color: red;'>❌ No matches found with current query</p>";
    
    // Let's see what the individual parts return
    echo "<h4>🔎 Detailed Debug:</h4>";
    
    // What skills do others offer that I want?
    echo "<p><strong>Skills others offer that I want:</strong></p>";
    $debug_sql1 = "
        SELECT u.name, s.skill_name 
        FROM user_skills_offered uso 
        JOIN users u ON uso.user_id = u.user_id 
        JOIN skills s ON uso.skill_id = s.skill_id 
        WHERE uso.skill_id IN (SELECT skill_id FROM user_skills_wanted WHERE user_id = ?)
        AND u.user_id != ?
    ";
    $debug_stmt1 = $conn->prepare($debug_sql1);
    $debug_stmt1->execute([$user_id, $user_id]);
    $debug1 = $debug_stmt1->fetchAll();
    
    if ($debug1) {
        foreach ($debug1 as $row) {
            echo "<p>✅ " . $row['name'] . " offers " . $row['skill_name'] . " (which I want)</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ No one offers skills that I want</p>";
    }
    
    // What skills do others want that I offer?
    echo "<p><strong>Skills others want that I offer:</strong></p>";
    $debug_sql2 = "
        SELECT u.name, s.skill_name 
        FROM user_skills_wanted usw 
        JOIN users u ON usw.user_id = u.user_id 
        JOIN skills s ON usw.skill_id = s.skill_id 
        WHERE usw.skill_id IN (SELECT skill_id FROM user_skills_offered WHERE user_id = ?)
        AND u.user_id != ?
    ";
    $debug_stmt2 = $conn->prepare($debug_sql2);
    $debug_stmt2->execute([$user_id, $user_id]);
    $debug2 = $debug_stmt2->fetchAll();
    
    if ($debug2) {
        foreach ($debug2 as $row) {
            echo "<p>✅ " . $row['name'] . " wants " . $row['skill_name'] . " (which I offer)</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ No one wants skills that I offer</p>";
    }
}

echo "<p><a href='matches.php'>Back to Matches Page</a></p>";
?>