<?php
include '../config.php';

// Check if user is logged in
if (!isset($_SESSION['is_logged_in']) || !$_SESSION['is_logged_in']) {
    header("Location: index.php");
    exit();
}

// Fetch categories
$categories = $conn->query("SELECT * FROM categories ORDER BY name");

// Fetch products with category names
$products_query = "
    SELECT p.*, c.name as category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    ORDER BY p.name
";
$products = $conn->query($products_query);

// Calculate statistics
$total_products = $products->num_rows;
$in_stock = 0;
$low_stock = 0;
$expired = 0;
$today = date('Y-m-d');

$products->data_seek(0); // Reset pointer
while ($product = $products->fetch_assoc()) {
    if ($product['stock_level'] > 0) {
        $in_stock++;
        if ($product['stock_level'] <= 5) {
            $low_stock++;
        }
    }
    if ($product['expiry_date'] < $today) {
        $expired++;
    }
}

// For grid, limit to 12 recent or all
$grid_products = $conn->query($products_query . " LIMIT 12");

// Handle add product
$message = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_product'])) {
    $name = trim($_POST['name']);
    $category_id = (int)$_POST['category_id'];
    $stock_level = (int)$_POST['stock_level'];
    $expiry_date = $_POST['expiry_date'];
    $price = (float)$_POST['price'];
    $description = trim($_POST['description']);

    if (empty($name) || $category_id <= 0 || empty($expiry_date) || $price <= 0) {
        $message = 'Please fill all required fields correctly.';
    } else {
        $stmt = $conn->prepare("INSERT INTO products (name, category_id, stock_level, expiry_date, price, description) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sissds", $name, $category_id, $stock_level, $expiry_date, $price, $description);
        if ($stmt->execute()) {
            $message = 'Product added successfully!';
            // Refresh queries
            $categories = $conn->query("SELECT * FROM categories ORDER BY name");
            $products = $conn->query($products_query);
            $grid_products = $conn->query($products_query . " LIMIT 12");
            // Recalculate stats
            $total_products = $products->num_rows;
            $in_stock = 0;
            $low_stock = 0;
            $expired = 0;
            $today = date('Y-m-d');
            $products->data_seek(0);
            while ($product = $products->fetch_assoc()) {
                if ($product['stock_level'] > 0) {
                    $in_stock++;
                    if ($product['stock_level'] <= 5) {
                        $low_stock++;
                    }
                }
                if ($product['expiry_date'] < $today) {
                    $expired++;
                }
            }
        } else {
            $message = 'Error adding product: ' . $conn->error;
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TINDAHAN - Products</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="home-container">
        <div class="menu-header">
            <h2>TINDAHAN System</h2>
            <p class="user-info">Products Management</p>
        </div>

        <div class="menu-system">
            <nav class="main-menu">
                <button class="menu-btn" onclick="navigateTo('profile')">
                    <span class="menu-icon">👤</span>
                    Profile
                </button>
                <button class="menu-btn active" onclick="navigateTo('products')">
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
                <div class="content-section active" id="products-section">
                    <h3>📦 Products Management</h3>
                    <div class="products-content">
                        <?php if (!empty($message)): ?>
                        <div class="message <?php echo strpos($message, 'successfully') !== false ? 'success' : 'error'; ?>">
                            <?php echo $message; ?>
                        </div>
                        <?php endif; ?>
                        <div class="products-header">
                            <div class="stats-grid">
                                <div class="stat-card">
                                    <h4>Total Products</h4>
                                    <span class="stat-number"><?php echo $total_products; ?></span>
                                </div>
                                <div class="stat-card">
                                    <h4>In Stock</h4>
                                    <span class="stat-number"><?php echo $in_stock; ?></span>
                                </div>
                                <div class="stat-card">
                                    <h4>Low Stock</h4>
                                    <span class="stat-number warning"><?php echo $low_stock; ?></span>
                                </div>
                                <div class="stat-card">
                                    <h4>Expired</h4>
                                    <span class="stat-number expired"><?php echo $expired; ?></span>
                                </div>
                            </div>
                            <div class="products-actions">
                                <button class="action-btn" id="manageProductsBtn">Manage Products</button>
                                <button class="action-btn secondary" id="addProductBtn">Add New Product</button>
                            </div>
                        </div>

                        <!-- Add Product Modal -->
                        <div id="addProductModal" class="settings-modal" style="display: none;">
                            <div class="modal-content">
                                <span class="close" id="closeModal">&times;</span>
                                <h4>Add New Product</h4>
                                <form method="POST" action="">
                                    <div class="form-group">
                                        <label for="name">Product Name:</label>
                                        <input type="text" id="name" name="name" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="category_id">Category:</label>
                                        <select id="category_id" name="category_id" required>
                                            <option value="">Select Category</option>
                                            <?php $categories->data_seek(0); while ($cat = $categories->fetch_assoc()): ?>
                                            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="stock_level">Stock Level:</label>
                                        <input type="number" id="stock_level" name="stock_level" min="0" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="expiry_date">Expiry Date:</label>
                                        <input type="date" id="expiry_date" name="expiry_date" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="price">Price:</label>
                                        <input type="number" id="price" name="price" step="0.01" min="0" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="description">Description:</label>
                                        <textarea id="description" name="description"></textarea>
                                    </div>
                                    <button type="submit" name="add_product" class="action-btn">Add Product</button>
                                </form>
                            </div>
                        </div>

                        <div class="products-overview" id="productsOverview">
                            <h4>Product Categories</h4>

                            <!-- Category Navigation Menu -->
                            <div class="category-menu">
                                <div class="category-header" id="categoryHeader">
                                    <h4>Filter by Category</h4>
                                    <span class="category-toggle">▼</span>
                                </div>
                                <div class="category-tabs" id="categoryTabs">
                                    <button class="category-tab active" data-category="all">All</button>
                                    <?php while ($cat = $categories->fetch_assoc()): ?>
                                        <button class="category-tab" data-category="<?php echo strtolower(str_replace(' ', '-', $cat['name'])); ?>">
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </button>
                                    <?php endwhile; ?>
                                </div>
                                <div class="scroll-nav">
                                    <button class="scroll-btn scroll-up" id="scrollUpBtn" title="Scroll Up">▲</button>
                                    <button class="scroll-btn scroll-down" id="scrollDownBtn" title="Scroll Down">▼</button>
                                </div>
                            </div>

                            <div class="products-grid" id="productsGrid">
                                <?php
                                $grid_products->data_seek(0);
                                while ($product = $grid_products->fetch_assoc()):
                                    $status = '';
                                    $status_class = '';
                                    $stock_class = '';
                                    if ($product['expiry_date'] < $today) {
                                        $status = 'Expired';
                                        $status_class = 'expired';
                                    } elseif ($product['stock_level'] <= 5) {
                                        $status = 'Low Stock';
                                        $status_class = 'low-stock';
                                        $stock_class = 'low';
                                    } else {
                                        $status = 'In Stock';
                                        $status_class = 'in-stock';
                                        $stock_class = 'good';
                                    }
                                    $cat_slug = strtolower(str_replace(' ', '-', $product['category_name']));
                                ?>
                                <div class="product-card" data-category="<?php echo $cat_slug; ?>">
                                    <h5><?php echo htmlspecialchars($product['name']); ?></h5>
                                    <p class="product-info">Category: <span class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></span></p>
                                    <p class="product-info">Stock: <span class="stock-level <?php echo $stock_class; ?>"><?php echo $product['stock_level']; ?></span></p>
                                    <p class="product-info">Expires: <span class="expiry-date <?php echo $status_class == 'expired' ? 'expired' : ''; ?>">
                                        <?php echo $product['expiry_date']; ?>
                                    </span></p>
                                    <span class="product-status <?php echo $status_class; ?>"><?php echo $status; ?></span>
                                </div>
                                <?php endwhile; ?>
                            </div>
                        </div>

                        <div class="products-management" id="productsManagement" style="display: none;">
                            <div class="management-header">
                                <h4>Product Management</h4>
                                <button class="back-btn" id="backToOverview">← Back to Overview</button>
                            </div>
                            <div class="products-table-container">
                                <table class="products-table">
                                    <thead>
                                        <tr>
                                            <th>Product Name</th>
                                            <th>Category</th>
                                            <th>Stock Level</th>
                                            <th>Status</th>
                                            <th>Expiration Date</th>
                                            <th>Price</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="productsTableBody">
                                        <?php
                                        $products->data_seek(0);
                                        while ($product = $products->fetch_assoc()):
                                            $status = '';
                                            $status_class = '';
                                            $stock_class = '';
                                            if ($product['expiry_date'] < $today) {
                                                $status = 'Expired';
                                                $status_class = 'expired';
                                            } elseif ($product['stock_level'] <= 5) {
                                                $status = 'Low Stock';
                                                $status_class = 'low-stock';
                                                $stock_class = 'low';
                                            } else {
                                                $status = 'In Stock';
                                                $status_class = 'in-stock';
                                                $stock_class = 'good';
                                            }
                                        ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($product['name']); ?></td>
                                            <td><?php echo htmlspecialchars($product['category_name']); ?></td>
                                            <td><span class="stock-indicator <?php echo $stock_class; ?>"><?php echo $product['stock_level']; ?></span></td>
                                            <td><span class="status-badge <?php echo $status_class; ?>"><?php echo $status; ?></span></td>
                                            <td><?php echo $product['expiry_date']; ?></td>
                                            <td>₱<?php echo number_format($product['price'], 2); ?></td>
                                            <td>
                                                <button class="table-btn edit" onclick="editProduct(<?php echo $product['id']; ?>)">Edit</button>
                                                <button class="table-btn delete" onclick="deleteProduct(<?php echo $product['id']; ?>)">Delete</button>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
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
    <script>
        // Modal functionality
        var modal = document.getElementById('addProductModal');
        var btn = document.getElementById('addProductBtn');
        var span = document.getElementById('closeModal');

        btn.onclick = function() {
            modal.style.display = 'block';
        }

        span.onclick = function() {
            modal.style.display = 'none';
        }

        window.onclick = function(event) {
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }

        // Update JS functions to use PHP endpoints for CRUD
        function editProduct(id) {
            // Redirect to edit form or use AJAX
            window.location.href = 'edit_product.php?id=' + id;
        }

        function deleteProduct(id) {
            if (confirm('Are you sure you want to delete this product?')) {
                // AJAX or form post to delete
                fetch('delete_product.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'id=' + id
                }).then(response => response.text()).then(data => {
                    if (data === 'success') {
                        location.reload();
                    } else {
                        alert('Error deleting product');
                    }
                });
            }
        }
    </script>
</body>
</html>
