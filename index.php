<?php
// admin_dashboard.php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'agroculture');
define('DB_USER', 'root');
define('DB_PASS', '');

// Start session
session_start();

// Create database connection
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set charset
mysqli_set_charset($conn, "utf8");

// Helper functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function sanitizeInput($data) {
    global $conn;
    return mysqli_real_escape_string($conn, trim($data));
}

// Check if user is logged in and is an admin
if (!isLoggedIn() || $_SESSION['role'] != 'admin') {
    redirect('index.php');
}

// Handle admin actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Add user
    if (isset($_POST['add_user'])) {
        $name = sanitizeInput($_POST['name']);
        $username = sanitizeInput($_POST['username']);
        $email = sanitizeInput($_POST['email']);
        $password = $_POST['password'];
        $role = sanitizeInput($_POST['role']);
        $location = sanitizeInput($_POST['location']);
        
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $sql = "INSERT INTO users (name, username, email, password, role, location) 
                VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'ssssss', $name, $username, $email, $hashed_password, $role, $location);
        
        if (mysqli_stmt_execute($stmt)) {
            $user_message = "User added successfully!";
        } else {
            $user_error = "Failed to add user. Please try again.";
        }
    }
    
    // Update user
    if (isset($_POST['update_user'])) {
        $user_id = sanitizeInput($_POST['user_id']);
        $name = sanitizeInput($_POST['name']);
        $username = sanitizeInput($_POST['username']);
        $email = sanitizeInput($_POST['email']);
        $role = sanitizeInput($_POST['role']);
        $location = sanitizeInput($_POST['location']);
        
        $sql = "UPDATE users SET name=?, username=?, email=?, role=?, location=? WHERE id=?";
        
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'sssssi', $name, $username, $email, $role, $location, $user_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $user_message = "User updated successfully!";
        } else {
            $user_error = "Failed to update user. Please try again.";
        }
    }
    
    // Delete user
    if (isset($_POST['delete_user'])) {
        $user_id = sanitizeInput($_POST['user_id']);
        
        $sql = "DELETE FROM users WHERE id=?";
        
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'i', $user_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $user_message = "User deleted successfully!";
        } else {
            $user_error = "Failed to delete user. Please try again.";
        }
    }
    
    // Update product status
    if (isset($_POST['update_product_status'])) {
        $product_id = sanitizeInput($_POST['product_id']);
        $status = sanitizeInput($_POST['status']);
        
        $sql = "UPDATE products SET status=? WHERE id=?";
        
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'si', $status, $product_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $product_message = "Product status updated successfully!";
        } else {
            $product_error = "Failed to update product status. Please try again.";
        }
    }
    
    // Delete product
    if (isset($_POST['delete_product'])) {
        $product_id = sanitizeInput($_POST['product_id']);
        
        $sql = "DELETE FROM products WHERE id=?";
        
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'i', $product_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $product_message = "Product deleted successfully!";
        } else {
            $product_error = "Failed to delete product. Please try again.";
        }
    }
    
    // Update order status
    if (isset($_POST['update_order_status'])) {
        $order_id = sanitizeInput($_POST['order_id']);
        $status = sanitizeInput($_POST['status']);
        $notes = sanitizeInput($_POST['notes']);
        
        // Update order
        $sql = "UPDATE orders SET status=? WHERE id=?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'si', $status, $order_id);
        mysqli_stmt_execute($stmt);
        
        // Add order update
        $update_sql = "INSERT INTO order_updates (order_id, status, notes) VALUES (?, ?, ?)";
        $update_stmt = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($update_stmt, 'iss', $order_id, $status, $notes);
        
        if (mysqli_stmt_execute($update_stmt)) {
            $order_message = "Order status updated successfully!";
        } else {
            $order_error = "Failed to update order status. Please try again.";
        }
    }
}

// Get all users
$users_sql = "SELECT * FROM users ORDER BY join_date DESC";
$users_result = mysqli_query($conn, $users_sql);
$users = [];
while ($row = mysqli_fetch_assoc($users_result)) {
    $users[] = $row;
}

// Get all products with farmer info
$products_sql = "SELECT p.*, u.name as farmer_name 
                 FROM products p 
                 JOIN users u ON p.farmer_id = u.id 
                 ORDER BY p.created_at DESC";
$products_result = mysqli_query($conn, $products_sql);
$products = [];
while ($row = mysqli_fetch_assoc($products_result)) {
    $products[] = $row;
}

// Get all orders with buyer and product info
$orders_sql = "SELECT o.*, u.name as buyer_name, p.name as product_name 
               FROM orders o 
               JOIN users u ON o.buyer_id = u.id 
               JOIN products p ON o.product_id = p.id 
               ORDER BY o.order_date DESC";
$orders_result = mysqli_query($conn, $orders_sql);
$orders = [];
while ($row = mysqli_fetch_assoc($orders_result)) {
    $orders[] = $row;
}

// Get stats for dashboard
$total_users = mysqli_num_rows($users_result);
$total_products = mysqli_num_rows($products_result);
$total_orders = mysqli_num_rows($orders_result);

$active_products_sql = "SELECT COUNT(*) as count FROM products WHERE status='Active'";
$active_products_result = mysqli_query($conn, $active_products_sql);
$active_products = mysqli_fetch_assoc($active_products_result)['count'];

$completed_orders_sql = "SELECT COUNT(*) as count FROM orders WHERE status='Completed'";
$completed_orders_result = mysqli_query($conn, $completed_orders_sql);
$completed_orders = mysqli_fetch_assoc($completed_orders_result)['count'];

$recent_users_sql = "SELECT * FROM users ORDER BY join_date DESC LIMIT 5";
$recent_users_result = mysqli_query($conn, $recent_users_sql);
$recent_users = [];
while ($row = mysqli_fetch_assoc($recent_users_result)) {
    $recent_users[] = $row;
}

$recent_orders_sql = "SELECT o.*, u.name as buyer_name, p.name as product_name 
                      FROM orders o 
                      JOIN users u ON o.buyer_id = u.id 
                      JOIN products p ON o.product_id = p.id 
                      ORDER BY o.order_date DESC LIMIT 5";
$recent_orders_result = mysqli_query($conn, $recent_orders_sql);
$recent_orders = [];
while ($row = mysqli_fetch_assoc($recent_orders_result)) {
    $recent_orders[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - AgroCulture</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background-color: #f8f9fa;
            border-right: 1px solid #dee2e6;
        }
        .sidebar .nav-link {
            color: #333;
            padding: 0.8rem 1rem;
            border-radius: 0.25rem;
            margin: 0.2rem 0;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background-color: #e9ecef;
            color: #0d6efd;
        }
        .stat-card {
            border-radius: 0.5rem;
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .dashboard-content {
            display: none;
        }
        .dashboard-content.active {
            display: block;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar py-3">
                <div class="text-center mb-4">
                    <h4>AgroCulture</h4>
                    <p class="text-muted">Admin Panel</p>
                </div>
                
                <div class="d-flex align-items-center mb-4 p-2 bg-light rounded">
                    <div>
                        <h6 class="mb-0"><?php echo $_SESSION['name']; ?></h6>
                        <small class="text-muted"><?php echo $_SESSION['role']; ?></small>
                    </div>
                </div>
                
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link active" href="#" data-target="dashboard">
                            <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-target="users">
                            <i class="fas fa-users me-2"></i> Users
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-target="products">
                            <i class="fas fa-seedling me-2"></i> Products
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-target="orders">
                            <i class="fas fa-shopping-cart me-2"></i> Orders
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Main content -->
            <div class="col-md-9 col-lg-10 ml-sm-auto px-4 py-3">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Admin Dashboard</h2>
                    <span class="text-muted"><?php echo date('F j, Y'); ?></span>
                </div>

                <!-- Dashboard Content -->
                <div id="dashboard-content" class="dashboard-content active">
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card bg-primary text-white">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h5 class="card-title"><?php echo $total_users; ?></h5>
                                            <p class="card-text">Total Users</p>
                                        </div>
                                        <div>
                                            <i class="fas fa-users fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card bg-success text-white">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h5 class="card-title"><?php echo $total_products; ?></h5>
                                            <p class="card-text">Total Products</p>
                                        </div>
                                        <div>
                                            <i class="fas fa-seedling fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card bg-info text-white">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h5 class="card-title"><?php echo $total_orders; ?></h5>
                                            <p class="card-text">Total Orders</p>
                                        </div>
                                        <div>
                                            <i class="fas fa-shopping-cart fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card bg-warning text-dark">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h5 class="card-title"><?php echo $completed_orders; ?></h5>
                                            <p class="card-text">Completed Orders</p>
                                        </div>
                                        <div>
                                            <i class="fas fa-check-circle fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Recent Users</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Name</th>
                                                    <th>Role</th>
                                                    <th>Join Date</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($recent_users as $user): ?>
                                                <tr>
                                                    <td><?php echo $user['name']; ?></td>
                                                    <td><span class="badge bg-secondary"><?php echo $user['role']; ?></span></td>
                                                    <td><?php echo date('M j, Y', strtotime($user['join_date'])); ?></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 mb-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Recent Orders</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Product</th>
                                                    <th>Buyer</th>
                                                    <th>Amount</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($recent_orders as $order): ?>
                                                <tr>
                                                    <td><?php echo $order['product_name']; ?></td>
                                                    <td><?php echo $order['buyer_name']; ?></td>
                                                    <td>₦<?php echo number_format($order['amount'], 2); ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php 
                                                            if ($order['status'] == 'Completed') echo 'success';
                                                            elseif ($order['status'] == 'Pending') echo 'warning';
                                                            else echo 'secondary';
                                                        ?>">
                                                            <?php echo $order['status']; ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Users Content -->
                <div id="users-content" class="dashboard-content">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3>User Management</h3>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                            <i class="fas fa-plus me-1"></i> Add User
                        </button>
                    </div>

                    <?php if (isset($user_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $user_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>

                    <?php if (isset($user_error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $user_error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>

                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Name</th>
                                            <th>Username</th>
                                            <th>Email</th>
                                            <th>Role</th>
                                            <th>Location</th>
                                            <th>Join Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td><?php echo $user['id']; ?></td>
                                            <td><?php echo $user['name']; ?></td>
                                            <td><?php echo $user['username']; ?></td>
                                            <td><?php echo $user['email']; ?></td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    if ($user['role'] == 'admin') echo 'danger';
                                                    elseif ($user['role'] == 'farmer') echo 'success';
                                                    else echo 'primary';
                                                ?>">
                                                    <?php echo $user['role']; ?>
                                                </span>
                                            </td>
                                            <td><?php echo $user['location'] ?? 'N/A'; ?></td>
                                            <td><?php echo date('M j, Y', strtotime($user['join_date'])); ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary edit-user" 
                                                        data-bs-toggle="modal" data-bs-target="#editUserModal"
                                                        data-id="<?php echo $user['id']; ?>"
                                                        data-name="<?php echo $user['name']; ?>"
                                                        data-username="<?php echo $user['username']; ?>"
                                                        data-email="<?php echo $user['email']; ?>"
                                                        data-role="<?php echo $user['role']; ?>"
                                                        data-location="<?php echo $user['location'] ?? ''; ?>">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                    <button type="submit" name="delete_user" class="btn btn-sm btn-outline-danger" 
                                                            onclick="return confirm('Are you sure you want to delete this user?')">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Products Content -->
                <div id="products-content" class="dashboard-content">
                    <h3 class="mb-4">Product Management</h3>

                    <?php if (isset($product_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $product_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>

                    <?php if (isset($product_error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $product_error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>

                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Name</th>
                                            <th>Farmer</th>
                                            <th>Price</th>
                                            <th>Quantity</th>
                                            <th>Category</th>
                                            <th>Status</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($products as $product): ?>
                                        <tr>
                                            <td><?php echo $product['id']; ?></td>
                                            <td><?php echo $product['name']; ?></td>
                                            <td><?php echo $product['farmer_name']; ?></td>
                                            <td>₦<?php echo number_format($product['price'], 2); ?></td>
                                            <td><?php echo $product['quantity']; ?></td>
                                            <td><?php echo $product['category']; ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $product['status'] == 'Active' ? 'success' : 'secondary'; ?>">
                                                    <?php echo $product['status']; ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($product['created_at'])); ?></td>
                                            <td>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                                    <select name="status" class="form-select form-select-sm d-inline w-auto" 
                                                            onchange="this.form.submit()">
                                                        <option value="Active" <?php echo $product['status'] == 'Active' ? 'selected' : ''; ?>>Active</option>
                                                        <option value="Inactive" <?php echo $product['status'] == 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                                                    </select>
                                                    <input type="hidden" name="update_product_status">
                                                </form>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                                    <button type="submit" name="delete_product" class="btn btn-sm btn-outline-danger" 
                                                            onclick="return confirm('Are you sure you want to delete this product?')">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Orders Content -->
                <div id="orders-content" class="dashboard-content">
                    <h3 class="mb-4">Order Management</h3>

                    <?php if (isset($order_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $order_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>

                    <?php if (isset($order_error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $order_error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>

                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Product</th>
                                            <th>Buyer</th>
                                            <th>Quantity</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th>Order Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($orders as $order): ?>
                                        <tr>
                                            <td><?php echo $order['id']; ?></td>
                                            <td><?php echo $order['product_name']; ?></td>
                                            <td><?php echo $order['buyer_name']; ?></td>
                                            <td><?php echo $order['quantity']; ?></td>
                                            <td>₦<?php echo number_format($order['amount'], 2); ?></td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    if ($order['status'] == 'Completed') echo 'success';
                                                    elseif ($order['status'] == 'Pending') echo 'warning';
                                                    else echo 'secondary';
                                                ?>">
                                                    <?php echo $order['status']; ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($order['order_date'])); ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" 
                                                        data-bs-toggle="modal" data-bs-target="#orderStatusModal"
                                                        data-orderid="<?php echo $order['id']; ?>"
                                                        data-status="<?php echo $order['status']; ?>">
                                                    <i class="fas fa-edit"></i> Update Status
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Name</label>
                            <input type="text" class="form-control" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" name="password" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <select class="form-select" name="role" required>
                                <option value="farmer">Farmer</option>
                                <option value="buyer">Buyer</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Location</label>
                            <input type="text" class="form-control" name="location">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_user" class="btn btn-primary">Add User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="user_id" id="edit_user_id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Name</label>
                            <input type="text" class="form-control" name="name" id="edit_name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" name="username" id="edit_username" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" id="edit_email" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <select class="form-select" name="role" id="edit_role" required>
                                <option value="farmer">Farmer</option>
                                <option value="buyer">Buyer</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Location</label>
                            <input type="text" class="form-control" name="location" id="edit_location">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_user" class="btn btn-primary">Update User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Order Status Modal -->
    <div class="modal fade" id="orderStatusModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Order Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="order_id" id="order_id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" id="order_status" required>
                                <option value="Pending">Pending</option>
                                <option value="Processing">Processing</option>
                                <option value="Shipped">Shipped</option>
                                <option value="Delivered">Delivered</option>
                                <option value="Completed">Completed</option>
                                <option value="Cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" name="notes" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_order_status" class="btn btn-primary">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Tab navigation
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Remove active class from all links and content
                document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
                document.querySelectorAll('.dashboard-content').forEach(c => c.classList.remove('active'));
                
                // Add active class to clicked link
                this.classList.add('active');
                
                // Show corresponding content
                const target = this.getAttribute('data-target');
                document.getElementById(`${target}-content`).classList.add('active');
            });
        });

        // Edit user modal
        document.querySelectorAll('.edit-user').forEach(button => {
            button.addEventListener('click', function() {
                document.getElementById('edit_user_id').value = this.getAttribute('data-id');
                document.getElementById('edit_name').value = this.getAttribute('data-name');
                document.getElementById('edit_username').value = this.getAttribute('data-username');
                document.getElementById('edit_email').value = this.getAttribute('data-email');
                document.getElementById('edit_role').value = this.getAttribute('data-role');
                document.getElementById('edit_location').value = this.getAttribute('data-location');
            });
        });

        // Order status modal
        document.querySelectorAll('[data-bs-target="#orderStatusModal"]').forEach(button => {
            button.addEventListener('click', function() {
                document.getElementById('order_id').value = this.getAttribute('data-orderid');
                document.getElementById('order_status').value = this.getAttribute('data-status');
            });
        });
    </script>
</body>
</html>