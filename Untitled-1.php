<?php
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

function getProducts($limit = null, $category = null, $search = null, $max_price = null, $location = null, $sort = 'newest') {
    global $conn;
    
    $sql = "SELECT p.*, u.name as farmer_name, u.location as farmer_location 
            FROM products p 
            JOIN users u ON p.farmer_id = u.id 
            WHERE p.status = 'Active'";
    
    $params = [];
    
    if ($category && $category != 'all') {
        $sql .= " AND p.category = ?";
        $params[] = $category;
    }
    
    if ($search) {
        $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if ($max_price) {
        $sql .= " AND p.price <= ?";
        $params[] = $max_price;
    }
    
    if ($location && $location != 'all') {
        $sql .= " AND p.location = ?";
        $params[] = $location;
    }
    
    switch ($sort) {
        case 'price_low':
            $sql .= " ORDER BY p.price ASC";
            break;
        case 'price_high':
            $sql .= " ORDER BY p.price DESC";
            break;
        case 'name_asc':
            $sql .= " ORDER BY p.name ASC";
            break;
        case 'name_desc':
            $sql .= " ORDER BY p.name DESC";
            break;
        default:
            $sql .= " ORDER BY p.created_at DESC";
    }
    
    if ($limit) {
        $sql .= " LIMIT ?";
        $params[] = $limit;
    }
    
    $stmt = mysqli_prepare($conn, $sql);
    
    if ($params) {
        $types = str_repeat('s', count($params));
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $products = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $products[] = $row;
    }
    
    return $products;
}

function getProductById($id) {
    global $conn;
    
    $sql = "SELECT p.*, u.name as farmer_name, u.email as farmer_email, u.phone as farmer_phone, 
                   u.location as farmer_location, u.join_date as farmer_since,
                   (SELECT AVG(rating) FROM reviews WHERE product_id = p.id) as rating,
                   (SELECT COUNT(*) FROM reviews WHERE product_id = p.id) as reviews_count
            FROM products p 
            JOIN users u ON p.farmer_id = u.id 
            WHERE p.id = ?";
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    return mysqli_fetch_assoc($result);
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Registration
    if (isset($_POST['register'])) {
        $name = sanitizeInput($_POST['name']);
        $username = sanitizeInput($_POST['username']);
        $email = sanitizeInput($_POST['email']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        $role = sanitizeInput($_POST['role']);
        
        // Validate inputs
        $errors = [];
        
        if (empty($name) || empty($username) || empty($email) || empty($password)) {
            $errors[] = "All fields are required";
        }
        
        if ($password !== $confirm_password) {
            $errors[] = "Passwords do not match";
        }
        
        if (strlen($password) < 6) {
            $errors[] = "Password must be at least 6 characters long";
        }
        
        // Check if username or email already exists
        $check_sql = "SELECT id FROM users WHERE username = ? OR email = ?";
        $check_stmt = mysqli_prepare($conn, $check_sql);
        mysqli_stmt_bind_param($check_stmt, 'ss', $username, $email);
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);
        
        if (mysqli_stmt_num_rows($check_stmt) > 0) {
            $errors[] = "Username or email already exists";
        }
        
        // Handle profile picture upload
        $profile_pic = null;
        if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $file_type = $_FILES['profile_pic']['type'];
            
            if (in_array($file_type, $allowed_types)) {
                $upload_dir = 'uploads/profile_pics/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_ext = pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION);
                $file_name = uniqid() . '.' . $file_ext;
                $file_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $file_path)) {
                    $profile_pic = $file_path;
                }
            }
        }
        
        // If no errors, register user
        if (empty($errors)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $sql = "INSERT INTO users (name, username, email, password, profile_pic, role) 
                    VALUES (?, ?, ?, ?, ?, ?)";
            
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ssssss', $name, $username, $email, $hashed_password, $profile_pic, $role);
            
            if (mysqli_stmt_execute($stmt)) {
                $register_success = "Registration successful! You can now login.";
            } else {
                $register_error = "Registration failed. Please try again.";
            }
        } else {
            $register_error = implode("<br>", $errors);
        }
    }
    
    // Login
    if (isset($_POST['login'])) {
        $username = sanitizeInput($_POST['username']);
        $password = $_POST['password'];
        $role = sanitizeInput($_POST['role']);
        
        $sql = "SELECT * FROM users WHERE username = ? AND role = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'ss', $username, $role);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($user = mysqli_fetch_assoc($result)) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['profile_pic'] = $user['profile_pic'];
                $_SESSION['location'] = $user['location'];
                $_SESSION['join_date'] = $user['join_date'];
                
                // Redirect based on role
                if ($user['role'] == 'farmer') {
                    redirect('farmer_dashboard.php');
                } elseif ($user['role'] == 'buyer') {
                    redirect('buyer_dashboard.php');
                } elseif ($user['role'] == 'admin') {
                    redirect('admin_dashboard.php');
                }
            } else {
                $login_error = "Invalid password";
            }
        } else {
            $login_error = "Invalid username or role";
        }
    }
    
    // Add to cart
    if (isset($_POST['add_to_cart']) && isLoggedIn() && $_SESSION['role'] == 'buyer') {
        $product_id = sanitizeInput($_POST['product_id']);
        $quantity = sanitizeInput($_POST['quantity']);
        
        // Check if product already in cart
        $check_sql = "SELECT id, quantity FROM cart WHERE buyer_id = ? AND product_id = ?";
        $check_stmt = mysqli_prepare($conn, $check_sql);
        mysqli_stmt_bind_param($check_stmt, 'ii', $_SESSION['user_id'], $product_id);
        mysqli_stmt_execute($check_stmt);
        $result = mysqli_stmt_get_result($check_stmt);
        
        if ($existing_item = mysqli_fetch_assoc($result)) {
            // Update quantity
            $new_quantity = $existing_item['quantity'] + $quantity;
            $update_sql = "UPDATE cart SET quantity = ? WHERE id = ?";
            $update_stmt = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($update_stmt, 'di', $new_quantity, $existing_item['id']);
            mysqli_stmt_execute($update_stmt);
        } else {
            // Add new item
            $insert_sql = "INSERT INTO cart (buyer_id, product_id, quantity) VALUES (?, ?, ?)";
            $insert_stmt = mysqli_prepare($conn, $insert_sql);
            mysqli_stmt_bind_param($insert_stmt, 'iid', $_SESSION['user_id'], $product_id, $quantity);
            mysqli_stmt_execute($insert_stmt);
        }
        
        // Redirect back to product page
        redirect("product.php?id=$product_id");
    }
    
    // Add product (farmer)
    if (isset($_POST['add_product']) && isLoggedIn() && $_SESSION['role'] == 'farmer') {
        $name = sanitizeInput($_POST['name']);
        $description = sanitizeInput($_POST['description']);
        $long_description = sanitizeInput($_POST['long_description']);
        $category = sanitizeInput($_POST['category']);
        $price = sanitizeInput($_POST['price']);
        $quantity = sanitizeInput($_POST['quantity']);
        $harvest_date = sanitizeInput($_POST['harvest_date']);
        $location = sanitizeInput($_POST['location']);
        $delivery_option = sanitizeInput($_POST['delivery_option']);
        $variety = sanitizeInput($_POST['variety']);
        $size = sanitizeInput($_POST['size']);
        $packaging = sanitizeInput($_POST['packaging']);
        $farming_method = sanitizeInput($_POST['farming_method']);
        $storage_condition = sanitizeInput($_POST['storage_condition']);
        $shelf_life = sanitizeInput($_POST['shelf_life']);
        $is_organic = isset($_POST['is_organic']) ? 1 : 0;
        $is_active = isset($_POST['is_active']) ? 'Active' : 'Inactive';
        
        // Handle image uploads
        $image_paths = [];
        if (!empty($_FILES['product_images']['name'][0])) {
            $upload_dir = 'uploads/product_images/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            foreach ($_FILES['product_images']['tmp_name'] as $key => $tmp_name) {
                if ($_FILES['product_images']['error'][$key] == 0) {
                    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                    $file_type = $_FILES['product_images']['type'][$key];
                    
                    if (in_array($file_type, $allowed_types)) {
                        $file_ext = pathinfo($_FILES['product_images']['name'][$key], PATHINFO_EXTENSION);
                        $file_name = uniqid() . '.' . $file_ext;
                        $file_path = $upload_dir . $file_name;
                        
                        if (move_uploaded_file($tmp_name, $file_path)) {
                            $image_paths[] = $file_path;
                        }
                    }
                }
            }
        }
        
        $images_json = json_encode($image_paths);
        
        $sql = "INSERT INTO products (farmer_id, name, description, long_description, category, price, quantity, 
                                     images, harvest_date, location, delivery_option, variety, size, packaging, 
                                     farming_method, storage_condition, shelf_life, is_organic, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'issssdsssssssssssis', $_SESSION['user_id'], $name, $description, $long_description, 
                              $category, $price, $quantity, $images_json, $harvest_date, $location, $delivery_option, 
                              $variety, $size, $packaging, $farming_method, $storage_condition, $shelf_life, 
                              $is_organic, $is_active);
        
        if (mysqli_stmt_execute($stmt)) {
            redirect('farmer_dashboard.php?tab=products');
        } else {
            $product_error = "Failed to add product. Please try again.";
        }
    }
    
    // Checkout
    if (isset($_POST['checkout']) && isLoggedIn() && $_SESSION['role'] == 'buyer') {
        $delivery_address = sanitizeInput($_POST['delivery_address']);
        $delivery_date = sanitizeInput($_POST['delivery_date']);
        $payment_method = sanitizeInput($_POST['payment_method']);
        
        // Get cart items
        $cart_sql = "SELECT c.*, p.price, p.farmer_id 
                     FROM cart c 
                     JOIN products p ON c.product_id = p.id 
                     WHERE c.buyer_id = ?";
        $cart_stmt = mysqli_prepare($conn, $cart_sql);
        mysqli_stmt_bind_param($cart_stmt, 'i', $_SESSION['user_id']);
        mysqli_stmt_execute($cart_stmt);
        $cart_result = mysqli_stmt_get_result($cart_stmt);
        
        // Create orders for each cart item
        while ($cart_item = mysqli_fetch_assoc($cart_result)) {
            $amount = $cart_item['price'] * $cart_item['quantity'];
            $delivery_fee = 5000; // Fixed delivery fee for example
            
            $order_sql = "INSERT INTO orders (buyer_id, product_id, farmer_id, quantity, price, amount, 
                                            delivery_fee, delivery_address, delivery_date, payment_method)
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $order_stmt = mysqli_prepare($conn, $order_sql);
            mysqli_stmt_bind_param($order_stmt, 'iiiddddsss', $_SESSION['user_id'], $cart_item['product_id'], 
                                  $cart_item['farmer_id'], $cart_item['quantity'], $cart_item['price'], 
                                  $amount, $delivery_fee, $delivery_address, $delivery_date, $payment_method);
            
            mysqli_stmt_execute($order_stmt);
            
            // Add order update
            $order_id = mysqli_insert_id($conn);
            $update_sql = "INSERT INTO order_updates (order_id, status, notes) 
                           VALUES (?, 'Pending', 'Order placed by buyer')";
            $update_stmt = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($update_stmt, 'i', $order_id);
            mysqli_stmt_execute($update_stmt);
            
            // Update product quantity
            $update_product_sql = "UPDATE products SET quantity = quantity - ? WHERE id = ?";
            $update_product_stmt = mysqli_prepare($conn, $update_product_sql);
            mysqli_stmt_bind_param($update_product_stmt, 'di', $cart_item['quantity'], $cart_item['product_id']);
            mysqli_stmt_execute($update_product_stmt);
        }
        
        // Clear cart
        $clear_cart_sql = "DELETE FROM cart WHERE buyer_id = ?";
        $clear_cart_stmt = mysqli_prepare($conn, $clear_cart_sql);
        mysqli_stmt_bind_param($clear_cart_stmt, 'i', $_SESSION['user_id']);
        mysqli_stmt_execute($clear_cart_stmt);
        
        redirect('buyer_dashboard.php?tab=orders');
    }
}

// Get cart count
$cart_count = 0;
if (isLoggedIn() && $_SESSION['role'] == 'buyer') {
    $cart_sql = "SELECT COUNT(*) as count FROM cart WHERE buyer_id = ?";
    $cart_stmt = mysqli_prepare($conn, $cart_sql);
    mysqli_stmt_bind_param($cart_stmt, 'i', $_SESSION['user_id']);
    mysqli_stmt_execute($cart_stmt);
    $cart_result = mysqli_stmt_get_result($cart_stmt);
    $cart_data = mysqli_fetch_assoc($cart_result);
    $cart_count = $cart_data['count'];
}

// Check if user is trying to access a page they shouldn't
if (isLoggedIn()) {
    $current_page = basename($_SERVER['PHP_SELF']);
    
    // Redirect users to their appropriate dashboards if they try to access other dashboards
    if ($_SESSION['role'] == 'farmer' && ($current_page == 'buyer_dashboard.php' || $current_page == 'admin_dashboard.php')) {
        redirect('farmer_dashboard.php');
    } elseif ($_SESSION['role'] == 'buyer' && ($current_page == 'farmer_dashboard.php' || $current_page == 'admin_dashboard.php')) {
        redirect('buyer_dashboard.php');
    } elseif ($_SESSION['role'] == 'admin' && ($current_page == 'farmer_dashboard.php' || $current_page == 'buyer_dashboard.php')) {
        redirect('admin_dashboard.php');
    }
}
?>