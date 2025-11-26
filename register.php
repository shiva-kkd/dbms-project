<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/constants.php';
require_once 'config/database.php';

echo "<!-- Debug: Starting registration page -->";

if ($_POST) {
    echo "<!-- Debug: Form submitted -->";
    
    $db = new Database();
    $conn = $db->getConnection();
    
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $location = $_POST['location'];
    $bio = $_POST['bio'];
    
    echo "<!-- Debug: Name: $name, Email: $email -->";
    
    try {
        $sql = "INSERT INTO users (name, email, password, location, bio) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        
        if ($stmt->execute([$name, $email, $password, $location, $bio])) {
            echo "<!-- Debug: Registration successful -->";
            header("Location: login.php?registered=1");
            exit;
        } else {
            $error = "Registration failed!";
            echo "<!-- Debug: Registration failed -->";
        }
    } catch(PDOException $e) {
        $error = "Database error: " . $e->getMessage();
        echo "<!-- Debug: Exception: " . $e->getMessage() . " -->";
    }
}
?>

<?php include 'partials/header.php'; ?>

<div class="container">
    <h2>Create Account</h2>
    
    <?php if (isset($error)): ?>
        <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <form method="POST" class="auth-form">
        <input type="text" name="name" placeholder="Full Name" required value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
        <input type="email" name="email" placeholder="Email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
        <input type="password" name="password" placeholder="Password" required>
        <input type="text" name="location" placeholder="Your City" value="<?php echo isset($_POST['location']) ? htmlspecialchars($_POST['location']) : ''; ?>">
        <textarea name="bio" placeholder="Tell us about yourself..."><?php echo isset($_POST['bio']) ? htmlspecialchars($_POST['bio']) : ''; ?></textarea>
        <button type="submit">Register</button>
    </form>
    
    <p>Already have an account? <a href="login.php">Login here</a></p>
</div>

<?php include 'partials/footer.php'; ?>