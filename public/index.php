<?php
// public/index.php
// Front controller

ob_start();

session_start();

require __DIR__ . '/../app/config.php';
require __DIR__ . '/../app/db.php';
require __DIR__ . '/../app/helpers.php';           // flash functions
require __DIR__ . '/../app/models/User.php';
require __DIR__ . '/../app/models/Product.php';
require __DIR__ . '/../app/models/AdminUser.php';  // inherits from User
require __DIR__ . '/../app/controllers/products.php';
require __DIR__ . '/../app/controllers/cart.php';
require __DIR__ . '/../app/controllers/auth.php';
require __DIR__ . '/../app/controllers/checkout.php';
require __DIR__ . '/../app/controllers/admin.php';

// Session timeout check
if (User::isLoggedIn() && isset($_SESSION['last_activity'])) {
    $inactive = time() - $_SESSION['last_activity'];
    if ($inactive > SESSION_TIMEOUT) {
        save_cart_to_db();
        User::logout();
        flash('Your session expired. Please login again.', 'error');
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
        show_products();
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
        login();
        break;

    case 'register':
        register();
        break;

    case 'logout':
        logout();
        break;

    // Admin routes — all guarded inside the controller functions
    case 'admin_products':
        admin_products();
        break;

    case 'admin_create_product':
        admin_create_product();
        break;

    case 'admin_edit_product':
        admin_edit_product();
        break;

    case 'admin_delete_product':
        admin_delete_product();
        break;

    default:
        echo '<p>Page not found</p>';
}

require __DIR__ . '/../app/views/footer.php';

ob_end_flush();
