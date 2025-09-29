<?php
include '../config.php';

$message = '';
$showLogout = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $message = 'Please enter both username and password.';
    } else {
        // Prepare statement to prevent SQL injection
        $stmt = $conn->prepare("SELECT id, password, full_name FROM users WHERE username = ? AND is_active = 1");
        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            if (verify_user_password($password, $user['password'])) {
                // Update last login
                $update_stmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                if (!$update_stmt) {
                    die("Update prepare failed: " . $conn->error);
                }
                $update_stmt->bind_param("i", $user['id']);
                $update_stmt->execute();

                // Set session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $username;
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['is_logged_in'] = true;

                // Redirect to dashboard
                header("Location: index.php");
                exit();
            } else {
                $message = 'Invalid username or password.';
            }
        } else {
            $message = 'Invalid username or password.';
        }
        $stmt->close();
    }
}

// Check if user is already logged in
if (isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in']) {
    $showLogout = true;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TINDAHAN - Dashboard</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="login-container" id="loginScreen" style="<?php echo $showLogout ? 'display: none;' : ''; ?>">
        <h2>Login</h2>
        <form id="loginForm" method="POST" action="">
            <div class="form-group">
                <label for="username">Username:</label>
                <input type="text" id="username" name="username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit">Login</button>
        </form>
        <a href="#" id="forgotPassword">Forgot Password?</a>
        <div id="message" style="color: <?php echo strpos($message, 'successful') !== false ? 'green' : 'red'; ?>;">
            <?php echo $message; ?>
        </div>
    </div>

    <div class="home-container" id="dashboardScreen" style="<?php echo $showLogout ? '' : 'display: none;'; ?>">
        <div class="menu-header">
            <h2>TINDAHAN System</h2>
            <p class="user-info">Welcome back, <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'User'); ?>!</p>
        </div>

        <div class="menu-system">
            <nav class="main-menu">
                <button class="menu-btn" onclick="navigateTo('profile')">
                    <span class="menu-icon">👤</span>
                    Profile
                </button>
                <button class="menu-btn" onclick="navigateTo('products')">
                    <span class="menu-icon">📦</span>
                    Products
                </button>
                <button class="menu-btn" onclick="navigateTo('analytics')">
                    <span class="menu-icon">📊</span>
                    Analytics
                </button>
                <button class="menu-btn" onclick="navigateTo('inventory')">
                    <span class="menu-icon">📋</span>
                    Inventory
                </button>
                <button class="menu-btn" onclick="navigateTo('settings')">
                    <span class="menu-icon">⚙️</span>
                    Settings
                </button>
                <button class="menu-btn" onclick="navigateTo('logout')">
                    <span class="menu-icon">🚪</span>
                    Logout
                </button>
            </nav>

            <div class="content-area">
                <div class="content-section active" id="dashboard-section">
                    <h3>🏠 Dashboard</h3>
                    <p>You are successfully logged in! Use the menu to navigate to different sections.</p>
                </div>
            </div>
        </div>

        <div class="navigation-footer">
        </div>
    </div>

    <script src="../js/script.js"></script>
</body>
</html>
