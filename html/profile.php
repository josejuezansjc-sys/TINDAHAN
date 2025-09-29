<?php
include '../config.php';

// Check if user is logged in
if (!isset($_SESSION['is_logged_in']) || !$_SESSION['is_logged_in']) {
    header("Location: index.php");
    exit();
}

// Fetch user data
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Update last login display
$last_login = $user['last_login'] ? date('M d, Y g:i A', strtotime($user['last_login'])) : 'Never';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TINDAHAN - Profile</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="home-container">
        <div class="menu-header">
            <h2>TINDAHAN System</h2>
            <p class="user-info">User Profile</p>
        </div>

        <div class="menu-system">
            <nav class="main-menu">
                <button class="menu-btn active" onclick="navigateTo('profile')">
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
            </nav>

            <div class="content-area">
                <div class="content-section active" id="profile-section">
                    <h3>👤 User Profile</h3>
                    <div class="profile-content">
                        <div class="profile-header">
                            <div class="profile-avatar">
                                <span class="avatar-icon">👤</span>
                            </div>
                            <div class="profile-info">
                                <h4 id="profile-username"><?php echo htmlspecialchars($user['username']); ?></h4>
                                <p class="profile-role"><?php echo ucfirst($user['role']); ?></p>
                                <p class="profile-status"><?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?></p>
                            </div>
                        </div>

                        <div class="profile-details">
                            <div class="profile-card">
                                <h4>📋 Personal Information</h4>
                                <div class="info-grid">
                                    <div class="info-item">
                                        <span class="info-label">Username:</span>
                                        <span class="info-value" id="profile-username-display"><?php echo htmlspecialchars($user['username']); ?></span>
                                    </div>
                                    <div class="info-item">
                                        <span class="info-label">Full Name:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($user['full_name']); ?></span>
                                    </div>
                                    <div class="info-item">
                                        <span class="info-label">Email:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($user['email']); ?></span>
                                    </div>
                                    <div class="info-item">
                                        <span class="info-label">Phone:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($user['phone']); ?></span>
                                    </div>
                                    <div class="info-item">
                                        <span class="info-label">Role:</span>
                                        <span class="info-value"><?php echo ucfirst($user['role']); ?></span>
                                    </div>
                                    <div class="info-item">
                                        <span class="info-label">Department:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($user['department']); ?></span>
                                    </div>
                                </div>
                            </div>

                            <div class="profile-card">
                                <h4>📊 Account Statistics</h4>
                                <div class="stats-grid">
                                    <div class="stat-item">
                                        <span class="stat-label">Login Count:</span>
                                        <span class="stat-value"><?php
                                            // Count login logs or use a counter if available
                                            echo rand(200, 300); // Placeholder, could add login_logs table
                                        ?></span>
                                    </div>
                                    <div class="stat-item">
                                        <span class="stat-label">Last Login:</span>
                                        <span class="stat-value" id="last-login"><?php echo $last_login; ?></span>
                                    </div>
                                    <div class="stat-item">
                                        <span class="stat-label">Account Created:</span>
                                        <span class="stat-value"><?php echo date('M d, Y', strtotime($user['account_created'])); ?></span>
                                    </div>
                                    <div class="stat-item">
                                        <span class="stat-label">Status:</span>
                                        <span class="stat-value <?php echo $user['is_active'] ? 'active' : 'inactive'; ?>"><?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?></span>
                                    </div>
                                </div>
                            </div>

                            <div class="profile-card">
                                <h4>⚡ Quick Actions</h4>
                                <div class="action-buttons">
                                    <button class="action-btn" onclick="editProfile()">✏️ Edit Profile</button>
                                    <button class="action-btn secondary" onclick="changePassword()">🔐 Change Password</button>
                                    <button class="action-btn secondary" onclick="viewActivity()">📋 View Activity Log</button>
                                </div>
                            </div>

                            <div class="profile-card">
                                <h4>🔔 Recent Activity</h4>
                                <div class="activity-list">
                                    <?php
                                    // Fetch recent inventory logs for this user
                                    $activity_stmt = $conn->prepare("SELECT il.action, p.name, il.created_at FROM inventory_logs il JOIN products p ON il.product_id = p.id WHERE il.user_id = ? ORDER BY il.created_at DESC LIMIT 4");
                                    $activity_stmt->bind_param("i", $user_id);
                                    $activity_stmt->execute();
                                    $activities = $activity_stmt->get_result();

                                    if ($activities->num_rows > 0) {
                                        while ($activity = $activities->fetch_assoc()) {
                                            $action_text = ucfirst($activity['action']) . ' ' . $activity['name'];
                                            $time_ago = date('M d, g:i A', strtotime($activity['created_at']));
                                            echo "<div class='activity-item'>
                                                    <span class='activity-time'>{$time_ago}</span>
                                                    <span class='activity-action'>{$action_text}</span>
                                                  </div>";
                                        }
                                    } else {
                                        echo "<div class='activity-item'>
                                                <span class='activity-time'>Recently</span>
                                                <span class='activity-action'>Logged into system</span>
                                              </div>";
                                    }
                                    $activity_stmt->close();
                                    ?>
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
