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

if ($_POST) {
    $name = $_POST['name'];
    $location = $_POST['location'];
    $bio = $_POST['bio'];
    
    $sql = "UPDATE users SET name = ?, location = ?, bio = ? WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$name, $location, $bio, $user_id]);
    
    $_SESSION['user_name'] = $name;
    header("Location: profile.php?success=1");
    exit;
}

// Get current user data
$user_sql = "SELECT name, email, location, bio FROM users WHERE user_id = ?";
$user_stmt = $conn->prepare($user_sql);
$user_stmt->execute([$user_id]);
$user_data = $user_stmt->fetch();
?>

<?php include 'partials/header.php'; ?>
<?php include 'partials/navigation.php'; ?>

<div class="container">
    <h2>👤 Edit Profile</h2>
    
    <?php if (isset($_GET['success'])): ?>
        <div class="success">Profile updated successfully!</div>
    <?php endif; ?>
    
    <div class="card">
        <form method="POST" class="auth-form">
            <label>Full Name:</label>
            <input type="text" name="name" value="<?php echo htmlspecialchars($user_data['name']); ?>" required>
            
            <label>Email:</label>
            <input type="email" value="<?php echo htmlspecialchars($user_data['email']); ?>" disabled>
            <small>Email cannot be changed</small>
            
            <label>Location:</label>
            <input type="text" name="location" value="<?php echo htmlspecialchars($user_data['location']); ?>" placeholder="Your city">
            
            <label>Bio:</label>
            <textarea name="bio" placeholder="Tell us about yourself..." rows="4"><?php echo htmlspecialchars($user_data['bio']); ?></textarea>
            
            <button type="submit" class="btn">Update Profile</button>
        </form>
    </div>
</div>

<?php include 'partials/footer.php'; ?>