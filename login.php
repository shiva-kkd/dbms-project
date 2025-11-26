<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/constants.php';
require_once 'config/database.php';

echo "<!-- Debug: Starting login page -->";

if ($_POST) {
    echo "<!-- Debug: Login form submitted -->";
    
    $db = new Database();
    $conn = $db->getConnection();
    
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    echo "<!-- Debug: Email: $email -->";
    
    try {
        $sql = "SELECT * FROM users WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "<!-- Debug: User found: " . ($user ? 'YES' : 'NO') . " -->";
        
        if ($user && password_verify($password, $user['password'])) {
            echo "<!-- Debug: Password verified -->";
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Invalid email or password!";
            echo "<!-- Debug: Invalid credentials -->";
        }
    } catch(PDOException $e) {
        $error = "Database error: " . $e->getMessage();
        echo "<!-- Debug: Exception: " . $e->getMessage() . " -->";
    }
}
?>

<?php include 'partials/header.php'; ?>

<div class="container">
    <h2>Login</h2>
    
    <?php if (isset($_GET['registered'])): ?>
        <div class="success">Registration successful! Please login.</div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <form method="POST" class="auth-form">
        <input type="email" name="email" placeholder="Email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Login</button>
    </form>
    
    <p>Don't have an account? <a href="register.php">Register here</a></p>
</div>

<?php include 'partials/footer.php'; ?>