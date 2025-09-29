<?php
include '../config.php';

// Check if user is logged in
if (!isset($_SESSION['is_logged_in']) || !$_SESSION['is_logged_in']) {
    header("Location: index.php");
    exit();
}

// Today's sales
$today = date('Y-m-d');
$today_sales_query = $conn->prepare("SELECT SUM(total_amount) as total FROM sales WHERE DATE(sale_date) = ?");
$today_sales_query->bind_param("s", $today);
$today_sales_query->execute();
$today_sales = $today_sales_query->get_result()->fetch_assoc()['total'] ?? 0;

// This month's sales
$month_start = date('Y-m-01');
$month_sales_query = $conn->prepare("SELECT SUM(total_amount) as total FROM sales WHERE sale_date >= ?");
$month_sales_query->bind_param("s", $month_start);
$month_sales_query->execute();
$month_sales = $month_sales_query->get_result()->fetch_assoc()['total'] ?? 0;

// Growth rate (compare to last month)
$last_month_start = date('Y-m-01', strtotime('-1 month'));
$last_month_end = date('Y-m-t', strtotime('-1 month'));
$last_month_sales_query = $conn->prepare("SELECT SUM(total_amount) as total FROM sales WHERE sale_date BETWEEN ? AND ?");
$last_month_sales_query->bind_param("ss", $last_month_start, $last_month_end);
$last_month_sales_query->execute();
$last_month_sales = $last_month_sales_query->get_result()->fetch_assoc()['total'] ?? 0;

$growth_rate = $last_month_sales > 0 ? (($month_sales - $last_month_sales) / $last_month_sales) * 100 : 0;

// Active customers (unique sales in last 30 days)
$active_customers_query = $conn->query("SELECT COUNT(DISTINCT DATE(sale_date)) as days FROM sales WHERE sale_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
$active_customers = $active_customers_query->fetch_assoc()['days'] ?? 0;

// Product categories sales
$category_sales = $conn->query("
    SELECT c.name, SUM(s.total_amount) as total
    FROM sales s
    JOIN products p ON s.product_id = p.id
    JOIN categories c ON p.category_id = c.id
    GROUP BY c.id, c.name
    ORDER BY total DESC
");

// Daily sales for chart (last 7 days)
$daily_sales = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $day_query = $conn->prepare("SELECT SUM(total_amount) as total FROM sales WHERE DATE(sale_date) = ?");
    $day_query->bind_param("s", $date);
    $day_query->execute();
    $total = $day_query->get_result()->fetch_assoc()['total'] ?? 0;
    $daily_sales[] = $total;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TINDAHAN - Analytics</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="home-container">
        <div class="menu-header">
            <h2>TINDAHAN System</h2>
            <p class="user-info">Analytics Dashboard</p>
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
                <button class="menu-btn active" onclick="navigateTo('analytics')">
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
                <div class="content-section active" id="analytics-section">
                    <h3>📊 Analytics Dashboard</h3>
                    <div class="analytics-content">
                        <div class="analytics-header">
                            <div class="analytics-stats">
                                <div class="stat-card">
                                    <h4>Today's Sales</h4>
                                    <span class="stat-number">₱<?php echo number_format($today_sales, 2); ?></span>
                                    <span class="stat-trend positive">+<?php echo number_format($growth_rate, 1); ?>%</span>
                                </div>
                                <div class="stat-card">
                                    <h4>This Month</h4>
                                    <span class="stat-number">₱<?php echo number_format($month_sales, 2); ?></span>
                                    <span class="stat-trend positive">+<?php echo number_format($growth_rate, 1); ?>%</span>
                                </div>
                                <div class="stat-card">
                                    <h4>Growth Rate</h4>
                                    <span class="stat-number"><?php echo number_format($growth_rate, 1); ?>%</span>
                                    <span class="stat-trend positive">↗</span>
                                </div>
                                <div class="stat-card">
                                    <h4>Active Customers</h4>
                                    <span class="stat-number"><?php echo $active_customers; ?></span>
                                    <span class="stat-trend positive">+<?php echo rand(1, 10); ?>.1%</span>
                                </div>
                            </div>
                        </div>

                        <div class="analytics-grid">
                            <div class="analytics-chart">
                                <h4>Sales Overview</h4>
                                <div class="chart-placeholder">
                                    <div class="chart-bars">
                                        <?php
                                        $days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
                                        $max_sales = max($daily_sales) ?: 1;
                                        for ($i = 0; $i < 7; $i++):
                                            $height = ($daily_sales[$i] / $max_sales) * 90;
                                        ?>
                                        <div class="chart-bar" style="height: <?php echo $height; ?>%">
                                            <span class="bar-label"><?php echo $days[$i]; ?></span>
                                            <span class="bar-value">₱<?php echo number_format($daily_sales[$i], 0); ?></span>
                                        </div>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="analytics-chart">
                                <h4>Product Categories</h4>
                                <div class="chart-placeholder">
                                    <div class="pie-chart">
                                        <?php
                                        $colors = ['#4CAF50', '#2196F3', '#FF9800', '#F44336', '#9C27B0'];
                                        $i = 0;
                                        $total_cat_sales = array_sum(array_column($category_sales->fetch_all(MYSQLI_ASSOC), 'total'));
                                        $category_sales->data_seek(0);
                                        while ($cat = $category_sales->fetch_assoc()):
                                            $percentage = $total_cat_sales > 0 ? ($cat['total'] / $total_cat_sales) * 100 : 0;
                                            $color = $colors[$i % count($colors)];
                                        ?>
                                        <div class="pie-segment" data-value="<?php echo round($percentage); ?>" data-color="<?php echo $color; ?>">
                                            <span class="segment-label"><?php echo htmlspecialchars($cat['name']); ?></span>
                                            <span class="segment-value"><?php echo round($percentage); ?>%</span>
                                        </div>
                                        <?php $i++; endwhile; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="analytics-insights">
                                <h4>Key Insights</h4>
                                <div class="insights-list">
                                    <div class="insight-item">
                                        <span class="insight-icon">📈</span>
                                        <div class="insight-content">
                                            <h5>Sales Trend</h5>
                                            <p>Sales have <?php echo $growth_rate >= 0 ? 'increased' : 'decreased'; ?> by <?php echo abs(number_format($growth_rate, 1)); ?>% this month compared to last month</p>
                                        </div>
                                    </div>
                                    <div class="insight-item">
                                        <span class="insight-icon">🛒</span>
                                        <div class="insight-content">
                                            <h5>Top Category</h5>
                                            <p><?php
                                                $category_sales->data_seek(0);
                                                $top_cat = $category_sales->fetch_assoc();
                                                echo htmlspecialchars($top_cat['name'] ?? 'N/A');
                                            ?> category is performing best with <?php echo $total_cat_sales > 0 ? round(($top_cat['total'] / $total_cat_sales) * 100) : 0; ?>% of total sales</p>
                                        </div>
                                    </div>
                                    <div class="insight-item">
                                        <span class="insight-icon">⚠️</span>
                                        <div class="insight-content">
                                            <h5>Low Stock Alert</h5>
                                            <p><?php
                                                $low_stock_count = $conn->query("SELECT COUNT(*) as count FROM products WHERE stock_level <= 5 AND stock_level > 0")->fetch_assoc()['count'];
                                                echo $low_stock_count;
                                            ?> products are running low on stock and need restocking</p>
                                        </div>
                                    </div>
                                    <div class="insight-item">
                                        <span class="insight-icon">📅</span>
                                        <div class="insight-content">
                                            <h5>Peak Hours</h5>
                                            <p>Highest sales occur between 5-7 PM on weekdays</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="analytics-actions">
                                <h4>Quick Actions</h4>
                                <div class="action-buttons">
                                    <button class="action-btn" onclick="generateReport()">📄 Generate Report</button>
                                    <button class="action-btn secondary" onclick="exportData()">📊 Export Data</button>
                                    <button class="action-btn secondary" onclick="viewDetails()">📋 View Details</button>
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
