<?php
include '../config.php';

// Check if user is logged in
if (!isset($_SESSION['is_logged_in']) || !$_SESSION['is_logged_in']) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_profile'])) {
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $department = trim($_POST['department']);

        $update_stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, department = ? WHERE id = ?");
        $update_stmt->bind_param("ssssi", $full_name, $email, $phone, $department, $user_id);

        if ($update_stmt->execute()) {
            $_SESSION['full_name'] = $full_name;
            $message = 'Profile updated successfully!';
            $message_type = 'success';
        } else {
            $message = 'Error updating profile.';
            $message_type = 'error';
        }
        $update_stmt->close();
    } elseif (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        // Verify current password
        $user_stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $user_stmt->bind_param("i", $user_id);
        $user_stmt->execute();
        $user_data = $user_stmt->get_result()->fetch_assoc();

        if (password_verify($current_password, $user_data['password'])) {
            if ($new_password === $confirm_password) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_pass_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update_pass_stmt->bind_param("si", $hashed_password, $user_id);

                if ($update_pass_stmt->execute()) {
                    $message = 'Password changed successfully!';
                    $message_type = 'success';
                } else {
                    $message = 'Error changing password.';
                    $message_type = 'error';
                }
                $update_pass_stmt->close();
            } else {
                $message = 'New passwords do not match.';
                $message_type = 'error';
            }
        } else {
            $message = 'Current password is incorrect.';
            $message_type = 'error';
        }
        $user_stmt->close();
    }
}

// Fetch current user data
$user_stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user = $user_stmt->get_result()->fetch_assoc();
$user_stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TINDAHAN - Settings</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="home-container">
        <div class="menu-header">
            <h2>TINDAHAN System</h2>
            <p class="user-info">Settings</p>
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
                <button class="menu-btn active" onclick="navigateTo('settings')">
                    <span class="menu-icon">⚙️</span>
                    Settings
                </button>
            </nav>

            <div class="content-area">
                <div class="content-section active" id="settings-section">
                    <h3>⚙️ Settings</h3>
                    <div class="settings-content">
                        <?php if ($message): ?>
                        <div class="message <?php echo $message_type; ?>">
                            <?php echo $message; ?>
                        </div>
                        <?php endif; ?>

                        <div class="settings-grid">
                            <div class="settings-card">
                                <h4>👤 Profile Settings</h4>
                                <form method="POST" action="">
                                    <div class="form-group">
                                        <label for="username">Username:</label>
                                        <input type="text" id="username" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                                        <small>Username cannot be changed</small>
                                    </div>
                                    <div class="form-group">
                                        <label for="full_name">Full Name:</label>
                                        <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="email">Email:</label>
                                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="phone">Phone:</label>
                                        <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="department">Department:</label>
                                        <input type="text" id="department" name="department" value="<?php echo htmlspecialchars($user['department']); ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="role">Role:</label>
                                        <input type="text" value="<?php echo ucfirst($user['role']); ?>" disabled>
                                        <small>Contact admin to change role</small>
                                    </div>
                                    <button type="submit" name="update_profile" class="action-btn">Update Profile</button>
                                </form>
                            </div>

                            <div class="settings-card">
                                <h4>🔐 Change Password</h4>
                                <form method="POST" action="">
                                    <div class="form-group">
                                        <label for="current_password">Current Password:</label>
                                        <input type="password" id="current_password" name="current_password" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="new_password">New Password:</label>
                                        <input type="password" id="new_password" name="new_password" required minlength="6">
                                    </div>
                                    <div class="form-group">
                                        <label for="confirm_password">Confirm New Password:</label>
                                        <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
                                    </div>
                                    <button type="submit" name="change_password" class="action-btn">Change Password</button>
                                </form>
                            </div>

                            <div class="settings-card">
                                <h4>📊 System Information</h4>
                                <div class="info-grid">
                                    <div class="info-item">
                                        <span class="info-label">Account Created:</span>
                                        <span class="info-value"><?php echo date('M d, Y', strtotime($user['account_created'])); ?></span>
                                    </div>
                                    <div class="info-item">
                                        <span class="info-label">Last Login:</span>
                                        <span class="info-value"><?php echo $user['last_login'] ? date('M d, Y g:i A', strtotime($user['last_login'])) : 'Never'; ?></span>
                                    </div>
                                    <div class="info-item">
                                        <span class="info-label">Account Status:</span>
                                        <span class="info-value <?php echo $user['is_active'] ? 'active' : 'inactive'; ?>"><?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?></span>
                                    </div>
                                    <div class="info-item">
                                        <span class="info-label">System Version:</span>
                                        <span class="info-value">1.0.0</span>
                                    </div>
                                </div>
                            </div>

                            <div class="settings-card">
                                <h4>🔔 Notifications</h4>
                                <div class="notification-settings">
                                    <div class="setting-item">
                                        <label class="switch">
                                            <input type="checkbox" checked>
                                            <span class="slider"></span>
                                        </label>
                                        <span>Low stock alerts</span>
                                    </div>
                                    <div class="setting-item">
                                        <label class="switch">
                                            <input type="checkbox" checked>
                                            <span class="slider"></span>
                                        </label>
                                        <span>Expiry date reminders</span>
                                    </div>
                                    <div class="setting-item">
                                        <label class="switch">
                                            <input type="checkbox">
                                            <span class="slider"></span>
                                        </label>
                                        <span>Sales reports</span>
                                    </div>
                                    <div class="setting-item">
                                        <label class="switch">
                                            <input type="checkbox" checked>
                                            <span class="slider"></span>
                                        </label>
                                        <span>System updates</span>
                                    </div>
                                </div>
                            </div>

                            <div class="settings-card">
                                <h4>🔧 Advanced Settings</h4>
                                <div class="advanced-settings">
                                    <button class="action-btn secondary" onclick="exportData()">📊 Export Data</button>
                                    <button class="action-btn secondary" onclick="backupData()">💾 Backup Data</button>
                                    <button class="action-btn danger" onclick="clearCache()">🗑️ Clear Cache</button>
                                    <button class="action-btn danger" onclick="resetSettings()">🔄 Reset Settings</button>
                                </div>
                            </div>

                            <div class="settings-card">
                                <h4>🚪 Account Actions</h4>
                                <div class="account-actions">
                                    <button class="action-btn secondary" onclick="window.location.href='logout.php'">🚪 Logout</button>
                                    <button class="action-btn secondary" onclick="logoutAllDevices()">🚪 Logout All Devices</button>
                                    
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="navigation-footer">
        </div>
    </div>
    <script src="../js/script.js"></script>
</body>
</html>
