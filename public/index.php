<?php
// public/index.php
// Front controller

ob_start();

session_start();

require __DIR__ . '/../app/config.php';
require __DIR__ . '/../app/db.php';
require __DIR__ . '/../app/helpers.php';           // flash functions
require __DIR__ . '/../app/models/User.php';
require __DIR__ . '/../app/models/Product.php';    // new model
require __DIR__ . '/../app/models/AdminUser.php';  // inherits from User
require __DIR__ . '/../app/controllers/products.php';
require __DIR__ . '/../app/controllers/cart.php';
require __DIR__ . '/../app/controllers/auth.php';
require __DIR__ . '/../app/controllers/checkout.php';
require __DIR__ . '/../app/controllers/admin.php'; // new admin controller

// Create the database connection ONCE and inject it where needed.
// This is the entry point for Dependency Injection in our app.
$db = db();
$userModel    = new User($db);
$productModel = new Product($db);

// Session timeout check
if (User::isLoggedIn() && isset($_SESSION['last_activity'])) {
    $inactive = time() - $_SESSION['last_activity'];
    if ($inactive > SESSION_TIMEOUT) {
        save_cart_to_db($db);
        User::logout();
        flash('error', 'Your session expired. Please login again.');
        header('Location: index.php?action=login');
        exit;
    }
}

if (User::isLoggedIn()) {
    $_SESSION['last_activity'] = time();
}

$action = $_GET['action'] ?? 'home';

require __DIR__ . '/../app/views/header.php';

switch ($action) {
    case 'home':
        show_products($productModel);
        break;

    case 'add_to_cart':
        add_to_cart();
        break;

    case 'remove_from_cart':
        remove_from_cart();
        break;

    case 'cart':
        show_cart();
        break;

    case 'checkout':
        process_checkout();
        break;

    case 'checkout_success':
        show_checkout_success();
        break;

    case 'order_history':
        show_order_history();
        break;

    case 'login':
        login($userModel, $db);
        break;

    case 'register':
        register($userModel);
        break;

    case 'logout':
        logout($db);
        break;

    // Admin routes — all guarded inside the controller functions
    case 'admin_products':
        admin_products($db);
        break;

    case 'admin_create_product':
        admin_create_product($db);
        break;

    case 'admin_edit_product':
        admin_edit_product($db);
        break;

    case 'admin_delete_product':
        admin_delete_product($db);
        break;

    default:
        echo '<p>Page not found</p>';
}

require __DIR__ . '/../app/views/footer.php';

ob_end_flush();
