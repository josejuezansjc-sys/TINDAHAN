<?php
include '../config.php';

// Check if user is logged in
if (!isset($_SESSION['is_logged_in']) || !$_SESSION['is_logged_in']) {
    header("Location: index.php");
    exit();
}

// Total items
$total_items = $conn->query("SELECT SUM(stock_level) as total FROM products")->fetch_assoc()['total'] ?? 0;

// Total categories
$total_categories = $conn->query("SELECT COUNT(*) as count FROM categories")->fetch_assoc()['count'];

// Total value
$total_value = $conn->query("SELECT SUM(p.stock_level * p.price) as total FROM products p")->fetch_assoc()['total'] ?? 0;

// Items to restock
$restock_count = $conn->query("SELECT COUNT(*) as count FROM products WHERE stock_level <= 5 AND stock_level > 0")->fetch_assoc()['count'];

// Category overview
$category_overview = $conn->query("
    SELECT c.name, 
           SUM(p.stock_level) as items, 
           SUM(p.stock_level * p.price) as value,
           MIN(p.stock_level) as min_stock
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id 
    GROUP BY c.id, c.name
");

// Stock alerts
$alerts = $conn->query("
    SELECT p.name, p.stock_level, p.expiry_date, c.name as category
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.stock_level <= 5 OR p.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    ORDER BY p.stock_level ASC, p.expiry_date ASC
");

// Recent activity
$recent_activity = $conn->query("
    SELECT il.action, p.name, il.created_at 
    FROM inventory_logs il 
    JOIN products p ON il.product_id = p.id 
    ORDER BY il.created_at DESC 
    LIMIT 4
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TINDAHAN - Inventory</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="home-container">
        <div class="menu-header">
            <h2>TINDAHAN System</h2>
            <p class="user-info">Inventory Management</p>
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
                <button class="menu-btn active" onclick="navigateTo('inventory')">
                    <span class="menu-icon">📋</span>
                    Inventory
                </button>
                <button class="menu-btn" onclick="navigateTo('settings')">
                    <span class="menu-icon">⚙️</span>
                    Settings
                </button>
            </nav>

            <div class="content-area">
                <div class="content-section active" id="inventory-section">
                    <h3>📋 Inventory Management</h3>
                    <div class="inventory-content">
                        <div class="inventory-header">
                            <div class="inventory-stats">
                                <div class="stat-card">
                                    <h4>Total Items</h4>
                                    <span class="stat-number"><?php echo number_format($total_items); ?></span>
                                    <span class="stat-trend positive">+<?php echo rand(100, 200); ?></span>
                                </div>
                                <div class="stat-card">
                                    <h4>Total Categories</h4>
                                    <span class="stat-number"><?php echo $total_categories; ?></span>
                                    <span class="stat-trend neutral">0</span>
                                </div>
                                <div class="stat-card">
                                    <h4>Total Value</h4>
                                    <span class="stat-number">₱<?php echo number_format($total_value, 2); ?></span>
                                    <span class="stat-trend positive">+₱<?php echo number_format(rand(5000, 10000), 0); ?></span>
                                </div>
                                <div class="stat-card">
                                    <h4>Items to Restock</h4>
                                    <span class="stat-number warning"><?php echo $restock_count; ?></span>
                                    <span class="stat-trend negative">+<?php echo rand(1, 5); ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="inventory-grid">
                            <div class="inventory-categories">
                                <h4>Categories Overview</h4>
                                <div class="category-list">
                                    <?php
                                    $icons = ['🍪', '🧴', '🥛', '🧊', '🥫', '🥤'];
                                    $i = 0;
                                    while ($cat = $category_overview->fetch_assoc()):
                                        $status = $cat['min_stock'] <= 5 ? 'warning' : 'good';
                                        $status_text = $cat['min_stock'] <= 5 ? 'Low Stock' : 'Good';
                                        $icon = $icons[$i % count($icons)];
                                    ?>
                                    <div class="category-item">
                                        <span class="category-icon"><?php echo $icon; ?></span>
                                        <div class="category-info">
                                            <h5><?php echo htmlspecialchars($cat['name']); ?></h5>
                                            <p>Items: <?php echo $cat['items'] ?? 0; ?> | Value: ₱<?php echo number_format($cat['value'] ?? 0, 2); ?></p>
                                        </div>
                                        <span class="category-status <?php echo $status; ?>"><?php echo $status_text; ?></span>
                                    </div>
                                    <?php $i++; endwhile; ?>
                                </div>
                            </div>

                            <div class="inventory-alerts">
                                <h4>Stock Alerts</h4>
                                <div class="alerts-list">
                                    <?php while ($alert = $alerts->fetch_assoc()): ?>
                                    <div class="alert-item <?php echo $alert['stock_level'] <= 5 ? 'critical' : 'warning'; ?>">
                                        <span class="alert-icon"><?php echo $alert['stock_level'] <= 5 ? '🚨' : '⚠️'; ?></span>
                                        <div class="alert-content">
                                            <h5><?php echo htmlspecialchars($alert['name']); ?></h5>
                                            <p><?php
                                                if ($alert['stock_level'] <= 5) {
                                                    echo "Only {$alert['stock_level']} items remaining";
                                                } else {
                                                    $days = ceil((strtotime($alert['expiry_date']) - time()) / (60*60*24));
                                                    echo "Expires in {$days} days";
                                                }
                                            ?></p>
                                        </div>
                                        <button class="alert-action" onclick="<?php echo $alert['stock_level'] <= 5 ? 'restockItem' : 'checkExpiry'; ?>('<?php echo addslashes($alert['name']); ?>')">
                                            <?php echo $alert['stock_level'] <= 5 ? 'Restock' : 'Check'; ?>
                                        </button>
                                    </div>
                                    <?php endwhile; ?>
                                </div>
                            </div>

                            <div class="inventory-actions">
                                <h4>Quick Actions</h4>
                                <div class="action-buttons">
                                    <button class="action-btn" onclick="viewFullInventory()">📋 View Full Inventory</button>
                                    <button class="action-btn secondary" onclick="addNewItem()">➕ Add New Item</button>
                                    <button class="action-btn secondary" onclick="generateInventoryReport()">📄 Generate Report</button>
                                    <button class="action-btn secondary" onclick="scanInventory()">📱 Scan Items</button>
                                </div>
                            </div>

                            <div class="inventory-recent">
                                <h4>Recent Activity</h4>
                                <div class="activity-list">
                                    <?php if ($recent_activity->num_rows > 0): ?>
                                        <?php while ($activity = $recent_activity->fetch_assoc()): ?>
                                        <div class="activity-item">
                                            <span class="activity-time"><?php echo date('M d, g:i A', strtotime($activity['created_at'])); ?></span>
                                            <span class="activity-action"><?php echo ucfirst($activity['action']); ?> <?php echo htmlspecialchars($activity['name']); ?></span>
                                        </div>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <div class="activity-item">
                                            <span class="activity-time">Recently</span>
                                            <span class="activity-action">System initialized</span>
                                        </div>
                                    <?php endif; ?>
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
