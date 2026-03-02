# Lab 6 Implementation Plan: DI, Flash Messages, CRUD & Inheritance

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Extend the Simple Shop PHP app to teach Dependency Injection, Flash Messages, CRUD, and Inheritance in a single 1.5h lab.

**Architecture:** Refactor `User` to receive a PDO instance via constructor (DI), introduce a `Product` model the same way, add `AdminUser extends User` backed by an `is_admin` DB column, wire session-based flash messages through a `helpers.php` file, and build admin CRUD for products behind an admin guard. All changes land on the `lab6-di-flash-crud` branch (already created).

**Tech Stack:** PHP 8.x, MySQL/PDO, plain HTML/CSS (no framework, no Composer, no test runner)

---

## Task 1: Create `app/helpers.php` — flash message functions

**Files:**
- Create: `app/helpers.php`

**Step 1: Create the file with two functions**

```php
<?php
// app/helpers.php

// Store a flash message in the session.
// $type should be 'success' or 'error' — matches the CSS classes in style.css.
function flash(string $type, string $message): void {
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

// Render all flash messages as HTML and clear them from the session.
// Call this once in the header — messages appear on the next page load.
function display_flash(): string {
    if (empty($_SESSION['flash'])) return '';

    $html = '';
    foreach ($_SESSION['flash'] as $f) {
        $type    = htmlspecialchars($f['type']);
        $message = htmlspecialchars($f['message']);
        $html .= "<div class=\"alert {$type}\">{$message}</div>\n";
    }
    unset($_SESSION['flash']);
    return $html;
}
```

**Step 2: Verify the file exists**

```bash
ls app/helpers.php
```
Expected: file listed.

**Step 3: Commit**

```bash
git add app/helpers.php
git commit -m "feat: add flash() and display_flash() helpers"
```

---

## Task 2: Refactor `app/models/User.php` — constructor injection

The class currently calls `db()` inside every static method. After this task, a `PDO` instance is injected via the constructor and all query methods become instance methods.

**Files:**
- Modify: `app/models/User.php`

**Step 1: Replace the entire file**

```php
<?php
// app/models/User.php

class User {
    public ?int $id;
    public string $email;
    public string $passwordHash;

    // The PDO connection is passed in — no global db() call inside this class.
    // This is Dependency Injection: the class receives what it needs instead of fetching it.
    public function __construct(
        private PDO $db,
        ?int $id = null,
        string $email = '',
        string $passwordHash = ''
    ) {
        $this->id           = $id;
        $this->email        = $email;
        $this->passwordHash = $passwordHash;
    }

    // ========== Methods that need the database ==========

    public function findByEmail(string $email): ?User {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $data = $stmt->fetch();
        if (!$data) return null;
        return new User($this->db, $data['id'], $data['email'], $data['password_hash']);
    }

    public function findById(int $id): ?User {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $data = $stmt->fetch();
        if (!$data) return null;
        return new User($this->db, $data['id'], $data['email'], $data['password_hash']);
    }

    public function create(string $email, string $password): ?User {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return null;

        $pattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z0-9]).{8,}$/';
        if (!preg_match($pattern, $password)) return null;

        if ($this->findByEmail($email) !== null) return null;

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare('INSERT INTO users (email, password_hash) VALUES (?, ?)');
        $stmt->execute([$email, $hash]);

        $id = (int) $this->db->lastInsertId();
        return new User($this->db, $id, $email, $hash);
    }

    // ========== Methods that only touch this object / $_SESSION ==========

    public function verifyPassword(string $password): bool {
        return password_verify($password, $this->passwordHash);
    }

    public function login(): void {
        session_regenerate_id(true);
        $_SESSION['user_id']    = $this->id;
        $_SESSION['user_email'] = $this->email;
    }

    // Static: no specific user needed, just checks the session
    public static function isLoggedIn(): bool {
        return isset($_SESSION['user_id']);
    }

    // Static: clears the session, no DB needed
    public static function logout(): void {
        $_SESSION = [];
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        session_destroy();
        session_start();
    }
}
```

**Step 2: Verify syntax**

```bash
php -l app/models/User.php
```
Expected: `No syntax errors detected`

**Step 3: Commit**

```bash
git add app/models/User.php
git commit -m "refactor: inject PDO into User via constructor, convert static query methods to instance"
```

---

## Task 3: Create `app/models/Product.php` — CRUD model with DI

**Files:**
- Create: `app/models/Product.php`

**Step 1: Create the file**

```php
<?php
// app/models/Product.php

class Product {
    // Same DI pattern as User: PDO is injected, not fetched globally.
    public function __construct(private PDO $db) {}

    // Return all products ordered newest first
    public function all(): array {
        return $this->db->query('SELECT * FROM products ORDER BY id DESC')->fetchAll();
    }

    // Return one product by ID, or null if not found
    public function findById(int $id): ?array {
        $stmt = $this->db->prepare('SELECT * FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $data = $stmt->fetch();
        return $data ?: null;
    }

    public function create(string $name, float $price, string $imagePath = ''): void {
        $stmt = $this->db->prepare(
            'INSERT INTO products (name, price, image_path) VALUES (?, ?, ?)'
        );
        $stmt->execute([$name, $price, $imagePath ?: null]);
    }

    public function update(int $id, string $name, float $price, string $imagePath = ''): void {
        $stmt = $this->db->prepare(
            'UPDATE products SET name = ?, price = ?, image_path = ? WHERE id = ?'
        );
        $stmt->execute([$name, $price, $imagePath ?: null, $id]);
    }

    public function delete(int $id): void {
        $stmt = $this->db->prepare('DELETE FROM products WHERE id = ?');
        $stmt->execute([$id]);
    }
}
```

**Step 2: Verify syntax**

```bash
php -l app/models/Product.php
```
Expected: `No syntax errors detected`

**Step 3: Commit**

```bash
git add app/models/Product.php
git commit -m "feat: add Product model with DI and CRUD methods"
```

---

## Task 4: Create `app/models/AdminUser.php` and update the DB schema

**Files:**
- Create: `app/models/AdminUser.php`
- Modify: `sql/schema.sql`

**Step 1: Create AdminUser.php**

```php
<?php
// app/models/AdminUser.php

require_once __DIR__ . '/User.php';

// AdminUser EXTENDS User — it inherits everything User has,
// and adds one extra thing: knowledge of whether this user is an admin.
class AdminUser extends User {

    // The constructor calls parent::__construct() to set up the base User,
    // then stores the extra $isAdminFlag property.
    public function __construct(
        PDO $db,
        ?int $id,
        string $email,
        string $passwordHash,
        public bool $isAdminFlag
    ) {
        parent::__construct($db, $id, $email, $passwordHash);
    }

    // The one method AdminUser adds on top of User
    public function isAdmin(): bool {
        return $this->isAdminFlag;
    }
}
```

**Step 2: Verify syntax**

```bash
php -l app/models/AdminUser.php
```
Expected: `No syntax errors detected`

**Step 3: Add `is_admin` column to schema.sql**

Open `sql/schema.sql` and add this line immediately after the closing parenthesis of the `users` table CREATE statement (after line 9):

```sql
ALTER TABLE users ADD COLUMN IF NOT EXISTS is_admin TINYINT(1) NOT NULL DEFAULT 0;
```

The users table block should look like:

```sql
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(100) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL
);

ALTER TABLE users ADD COLUMN IF NOT EXISTS is_admin TINYINT(1) NOT NULL DEFAULT 0;
```

**Step 4: Run the ALTER on the live database**

```bash
docker exec -i $(docker ps -qf "name=database") mysql -uroot -ptiger simple_shop \
  -e "ALTER TABLE users ADD COLUMN IF NOT EXISTS is_admin TINYINT(1) NOT NULL DEFAULT 0;"
```

Expected: no error output.

**Step 5: Verify the column exists**

```bash
docker exec -i $(docker ps -qf "name=database") mysql -uroot -ptiger simple_shop \
  -e "DESCRIBE users;"
```

Expected: output includes a row with `is_admin`.

**Step 6: Manually promote one user to admin for testing**

```bash
docker exec -i $(docker ps -qf "name=database") mysql -uroot -ptiger simple_shop \
  -e "UPDATE users SET is_admin = 1 WHERE id = 1;"
```

(Adjust `id = 1` to match an actual user ID in your DB. Run `SELECT id, email FROM users;` first if unsure.)

**Step 7: Commit**

```bash
git add app/models/AdminUser.php sql/schema.sql
git commit -m "feat: add AdminUser extends User, add is_admin column to schema"
```

---

## Task 5: Update `public/index.php` — wire DI and add admin routes

**Files:**
- Modify: `public/index.php`

**Step 1: Replace the entire file**

```php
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
```

**Step 2: Check syntax**

```bash
php -l public/index.php
```
Expected: `No syntax errors detected`

**Step 3: Commit**

```bash
git add public/index.php
git commit -m "refactor: wire DI in index.php, inject \$db and models into controllers, add admin routes"
```

---

## Task 6: Update `app/controllers/auth.php` — receive injected dependencies

**Files:**
- Modify: `app/controllers/auth.php`

**Step 1: Replace the entire file**

```php
<?php
// app/controllers/auth.php

require_once __DIR__ . '/../models/User.php';

// Saves the session cart to the DB before logout or session expiry.
// $db is passed in — not fetched globally.
function save_cart_to_db(PDO $db): void {
    if (!User::isLoggedIn() || empty($_SESSION['cart'])) return;

    $user_id = $_SESSION['user_id'];

    $stmt = $db->prepare('SELECT product_id, quantity FROM saved_carts WHERE user_id = ?');
    $stmt->execute([$user_id]);
    $savedItems = $stmt->fetchAll();

    $mergedCart = $_SESSION['cart'];

    foreach ($savedItems as $item) {
        $pid = $item['product_id'];
        if (isset($mergedCart[$pid])) {
            $mergedCart[$pid] += $item['quantity'];
        } else {
            $mergedCart[$pid] = $item['quantity'];
        }
    }

    $stmt = $db->prepare('DELETE FROM saved_carts WHERE user_id = ?');
    $stmt->execute([$user_id]);

    $stmt = $db->prepare('INSERT INTO saved_carts (user_id, product_id, quantity) VALUES (?, ?, ?)');
    foreach ($mergedCart as $product_id => $quantity) {
        $stmt->execute([$user_id, $product_id, $quantity]);
    }
}

// $userModel is a User instance with a PDO already injected.
// $db is still needed for cart restore logic.
function login(User $userModel, PDO $db): void {
    $error = null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $user = $userModel->findByEmail($email);

        if ($user && $user->verifyPassword($password)) {
            $user->login();

            // Restore saved cart
            $stmt = $db->prepare('SELECT product_id, quantity FROM saved_carts WHERE user_id = ?');
            $stmt->execute([$user->id]);
            $items = $stmt->fetchAll();

            if ($items) {
                if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
                foreach ($items as $item) {
                    $pid = $item['product_id'];
                    if (isset($_SESSION['cart'][$pid])) {
                        $_SESSION['cart'][$pid] += $item['quantity'];
                    } else {
                        $_SESSION['cart'][$pid] = $item['quantity'];
                    }
                }
                $stmt = $db->prepare('DELETE FROM saved_carts WHERE user_id = ?');
                $stmt->execute([$user->id]);
            }

            header('Location: index.php');
            exit;
        }

        $error = 'Invalid email or password.';
    }

    require __DIR__ . '/../views/login.php';
}

function register(User $userModel): void {
    $error = null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $user = $userModel->create($email, $password);

        if ($user) {
            flash('success', 'Account created! Please login.');
            header('Location: index.php?action=login');
            exit;
        }

        $error = 'Invalid email/password or email already exists. Password must be at least 8 characters with uppercase, lowercase, number, and special character.';
    }

    require __DIR__ . '/../views/register.php';
}

function logout(PDO $db): void {
    save_cart_to_db($db);
    User::logout();
    header('Location: index.php');
    exit;
}
```

**Step 2: Check syntax**

```bash
php -l app/controllers/auth.php
```
Expected: `No syntax errors detected`

**Step 3: Commit**

```bash
git add app/controllers/auth.php
git commit -m "refactor: auth controller receives User and PDO via parameters instead of calling db() internally"
```

---

## Task 7: Update `products.php`, `header.php`, and `login.php`

**Files:**
- Modify: `app/controllers/products.php`
- Modify: `app/views/header.php`
- Modify: `app/views/login.php`

**Step 1: Update `app/controllers/products.php`**

```php
<?php
// app/controllers/products.php

// $productModel is a Product instance with PDO already injected.
function show_products(Product $productModel): void {
    $products = $productModel->all();
    require __DIR__ . '/../views/home.php';
}
```

**Step 2: Update `app/views/header.php`**

Replace the entire file:

```php
<?php
require_once __DIR__ . '/../config.php';

$cartCount   = array_sum($_SESSION['cart'] ?? []);
$displayUser = User::isLoggedIn() ? ($_SESSION['user_email'] ?? '') : '';

// Check if the logged-in user is an admin (uses $db from index.php scope)
$isAdmin = false;
if (User::isLoggedIn() && function_exists('get_admin_user')) {
    $adminCheck = get_admin_user($db);
    $isAdmin    = $adminCheck && $adminCheck->isAdmin();
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars(APP_NAME) ?></title>
  <link rel="stylesheet" href="<?= htmlspecialchars(ASSETS_PATH) ?>/style.css">
</head>
<body>
<header class="top">
  <div class="container header-row">
    <h1><a href="index.php"><?= htmlspecialchars(APP_NAME) ?></a></h1>
    <nav class="nav">
      <a href="index.php?action=home">Home</a>
      <a href="index.php?action=cart">Cart (<?= (int)$cartCount ?>)</a>

      <?php if (!empty($displayUser)): ?>
        <a href="index.php?action=order_history">Orders</a>
        <?php if ($isAdmin): ?>
          <a href="index.php?action=admin_products">Admin</a>
        <?php endif; ?>
        <span class="muted"><?= htmlspecialchars($displayUser) ?></span>
        <a href="index.php?action=logout">Logout</a>
      <?php else: ?>
        <a href="index.php?action=login">Login</a>
        <a href="index.php?action=register">Register</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<main class="container">
<?= display_flash() ?>

```

**Step 3: Remove the old timeout_message block from `app/views/login.php`**

Open `app/views/login.php` and remove lines 11–13 (the `$_SESSION['timeout_message']` block). The file should become:

```php
<h2>Login</h2>

<?php if (!empty($success ?? null)): ?>
  <div class="alert success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<?php if (!empty($error ?? null)): ?>
  <div class="alert error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="post" action="index.php?action=login" class="form">
  <h2>Welcome Back</h2>
  <label>Email</label>
  <input type="email" name="email" required placeholder="you@example.com">

  <label>Password</label>
  <input type="password" name="password" required placeholder="Enter your password">

  <button type="submit">Login</button>

  <p style="margin-top: 20px; text-align: center; color: var(--text-muted);">
    Don't have an account? <a href="index.php?action=register" style="font-weight: 600;">Register here</a>
  </p>
</form>
```

**Step 4: Check syntax**

```bash
php -l app/controllers/products.php
php -l app/views/header.php
```
Expected: both `No syntax errors detected`

**Step 5: Smoke test — open the home page in a browser**

Navigate to `http://localhost/simple-shop-lab5/public/index.php` (adjust port/path to your Docker setup). The page should load normally with no errors.

**Step 6: Commit**

```bash
git add app/controllers/products.php app/views/header.php app/views/login.php
git commit -m "refactor: update products controller and header view for DI and flash messages"
```

---

## Task 8: Create `app/controllers/admin.php`

**Files:**
- Create: `app/controllers/admin.php`
- Create: `app/views/admin/` directory

**Step 1: Create the directory**

```bash
mkdir -p app/views/admin
```

**Step 2: Create `app/controllers/admin.php`**

```php
<?php
// app/controllers/admin.php

require_once __DIR__ . '/../models/AdminUser.php';
require_once __DIR__ . '/../models/Product.php';

// Query the DB and return the current user as an AdminUser, or null.
// We query the DB here (not just the session) so that is_admin cannot be faked.
function get_admin_user(PDO $db): ?AdminUser {
    if (!User::isLoggedIn()) return null;

    $stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $data = $stmt->fetch();
    if (!$data) return null;

    return new AdminUser(
        $db,
        $data['id'],
        $data['email'],
        $data['password_hash'],
        (bool) $data['is_admin']
    );
}

// Shared guard — call this at the top of every admin function.
function require_admin(PDO $db): AdminUser {
    $admin = get_admin_user($db);
    if (!$admin || !$admin->isAdmin()) {
        flash('error', 'Access denied. Admins only.');
        header('Location: index.php');
        exit;
    }
    return $admin;
}

function admin_products(PDO $db): void {
    require_admin($db);
    $productModel = new Product($db);
    $products     = $productModel->all();
    require __DIR__ . '/../views/admin/products.php';
}

function admin_create_product(PDO $db): void {
    require_admin($db);
    $error   = null;
    $product = null; // signals "creating new" to the shared form view

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name      = trim($_POST['name'] ?? '');
        $price     = (float) ($_POST['price'] ?? 0);
        $imagePath = trim($_POST['image_path'] ?? '');

        if ($name === '' || $price <= 0) {
            $error = 'Name and a positive price are required.';
        } else {
            (new Product($db))->create($name, $price, $imagePath);
            flash('success', "Product \"{$name}\" created.");
            header('Location: index.php?action=admin_products');
            exit;
        }
    }

    require __DIR__ . '/../views/admin/product_form.php';
}

function admin_edit_product(PDO $db): void {
    require_admin($db);
    $productModel = new Product($db);
    $id           = (int) ($_GET['id'] ?? 0);
    $product      = $productModel->findById($id);

    if (!$product) {
        flash('error', 'Product not found.');
        header('Location: index.php?action=admin_products');
        exit;
    }

    $error = null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name      = trim($_POST['name'] ?? '');
        $price     = (float) ($_POST['price'] ?? 0);
        $imagePath = trim($_POST['image_path'] ?? '');

        if ($name === '' || $price <= 0) {
            $error = 'Name and a positive price are required.';
        } else {
            $productModel->update($id, $name, $price, $imagePath);
            flash('success', "Product \"{$name}\" updated.");
            header('Location: index.php?action=admin_products');
            exit;
        }
    }

    require __DIR__ . '/../views/admin/product_form.php';
}

function admin_delete_product(PDO $db): void {
    require_admin($db);
    $productModel = new Product($db);
    $id           = (int) ($_GET['id'] ?? 0);
    $product      = $productModel->findById($id);

    if (!$product) {
        flash('error', 'Product not found.');
        header('Location: index.php?action=admin_products');
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $productModel->delete($id);
        flash('success', "Product deleted.");
        header('Location: index.php?action=admin_products');
        exit;
    }

    require __DIR__ . '/../views/admin/product_delete.php';
}
```

**Step 3: Check syntax**

```bash
php -l app/controllers/admin.php
```
Expected: `No syntax errors detected`

**Step 4: Commit**

```bash
git add app/controllers/admin.php
git commit -m "feat: add admin controller with CRUD functions and admin guard"
```

---

## Task 9: Create admin views

**Files:**
- Create: `app/views/admin/products.php`
- Create: `app/views/admin/product_form.php`
- Create: `app/views/admin/product_delete.php`

**Step 1: Create `app/views/admin/products.php`**

```php
<h2>Admin — Products</h2>
<a class="btn" href="index.php?action=admin_create_product">+ Add Product</a>

<?php if (empty($products)): ?>
  <p style="margin-top:1rem;">No products yet.</p>
<?php else: ?>
  <table style="width:100%; border-collapse:collapse; margin-top:1rem;">
    <thead>
      <tr>
        <th style="text-align:left; padding:8px; border-bottom:2px solid #ddd;">Name</th>
        <th style="text-align:left; padding:8px; border-bottom:2px solid #ddd;">Price</th>
        <th style="text-align:left; padding:8px; border-bottom:2px solid #ddd;">Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($products as $p): ?>
      <tr>
        <td style="padding:8px; border-bottom:1px solid #eee;"><?= htmlspecialchars($p['name']) ?></td>
        <td style="padding:8px; border-bottom:1px solid #eee;">$<?= number_format((float)$p['price'], 2) ?></td>
        <td style="padding:8px; border-bottom:1px solid #eee;">
          <a href="index.php?action=admin_edit_product&id=<?= (int)$p['id'] ?>">Edit</a>
          &nbsp;|&nbsp;
          <a href="index.php?action=admin_delete_product&id=<?= (int)$p['id'] ?>"
             style="color:crimson;">Delete</a>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
```

**Step 2: Create `app/views/admin/product_form.php`**

This view is reused for both Create and Edit. The `$product` variable is `null` when creating, or an array when editing.

```php
<h2><?= $product ? 'Edit Product' : 'Add Product' ?></h2>

<?php if (!empty($error)): ?>
  <div class="alert error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="post" class="form"
      action="index.php?action=<?= $product
          ? 'admin_edit_product&id=' . (int)$product['id']
          : 'admin_create_product' ?>">

  <label>Name</label>
  <input type="text" name="name" required
         value="<?= htmlspecialchars($product['name'] ?? '') ?>">

  <label>Price</label>
  <input type="number" name="price" step="0.01" min="0.01" required
         value="<?= htmlspecialchars((string)($product['price'] ?? '')) ?>">

  <label>Image path (optional)</label>
  <input type="text" name="image_path"
         value="<?= htmlspecialchars($product['image_path'] ?? '') ?>"
         placeholder="e.g. assets/images/guitar.jpg">

  <button type="submit"><?= $product ? 'Save Changes' : 'Create Product' ?></button>
  <a href="index.php?action=admin_products" style="margin-left:1rem;">Cancel</a>
</form>
```

**Step 3: Create `app/views/admin/product_delete.php`**

```php
<h2>Delete Product</h2>

<p>Are you sure you want to delete
  <strong><?= htmlspecialchars($product['name']) ?></strong>?
  This cannot be undone.
</p>

<form method="post"
      action="index.php?action=admin_delete_product&id=<?= (int)$product['id'] ?>">
  <button type="submit" style="background:crimson; color:white; border:none; padding:0.5rem 1.2rem; cursor:pointer; border-radius:4px;">
    Yes, Delete
  </button>
  <a href="index.php?action=admin_products" style="margin-left:1rem;">Cancel</a>
</form>
```

**Step 4: Smoke test the admin flow**

1. Open `http://localhost/simple-shop-lab5/public/index.php`
2. Login as the user you marked `is_admin = 1` in Task 4
3. Confirm an "Admin" link appears in the nav bar
4. Click "Admin" → should see the product list
5. Click "+ Add Product", fill in the form, submit → flash success message, product appears in list
6. Click "Edit" on a product, change the name, submit → flash success
7. Click "Delete", confirm → flash success, product gone

**Step 5: Commit**

```bash
git add app/views/admin/
git commit -m "feat: add admin product list, create/edit form, and delete confirmation views"
```

---

## Task 10: Create `docs/LAB6_CONCEPTS.md` — student teaching document

**Files:**
- Create: `docs/LAB6_CONCEPTS.md`

**Step 1: Create the file**

```markdown
# Lab 6 — Concepts Guide

This document explains the four concepts introduced in Lab 6,
with references to the actual code in this project.

---

## 1. Dependency Injection

### What is it?

A class has **dependencies** — things it needs to do its job.
In Lab 5, `User` fetched its own database connection by calling `db()` internally:

```php
// Before (app/models/User.php — Lab 5)
public static function findByEmail(string $email): ?User {
    $db = db();   // ← the class grabs its own dependency
    ...
}
```

**Dependency Injection (DI)** means: instead of grabbing the dependency,
the class *receives* it from outside.

```php
// After (app/models/User.php — Lab 6)
class User {
    public function __construct(private PDO $db) {}  // ← injected

    public function findByEmail(string $email): ?User {
        $stmt = $this->db->prepare(...);   // ← uses what was given
        ...
    }
}
```

### Why does it matter?

- **Testability.** You can pass in a fake database for testing without touching real data.
- **Clarity.** The constructor signature shows exactly what the class needs.
- **Control.** The caller (not the class) decides which database to use.

### Where to look in this project

| File | What it shows |
|------|---------------|
| `app/models/User.php` | `__construct(private PDO $db)` — DI via constructor |
| `app/models/Product.php` | Same pattern applied to a new model |
| `public/index.php` | `$db = db(); $userModel = new User($db);` — the injection point |
| `app/controllers/auth.php` | `login(User $userModel, PDO $db)` — DI in controller functions too |

---

## 2. Flash Messages

### What is it?

A **flash message** is a one-time notification stored in the session.
You set it before a redirect, and it is displayed (and then cleared) on the next page.

```
POST /create-product ──► controller sets flash ──► redirect ──► GET /admin ──► flash shown ──► cleared
```

### How it works in this project

**Setting a message** (`app/controllers/admin.php`):

```php
flash('success', 'Product created successfully.');
header('Location: index.php?action=admin_products');
exit;
```

**Storing it** (`app/helpers.php`):

```php
function flash(string $type, string $message): void {
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}
```

**Displaying and clearing it** (`app/helpers.php`, called from `app/views/header.php`):

```php
function display_flash(): string {
    if (empty($_SESSION['flash'])) return '';
    $html = '';
    foreach ($_SESSION['flash'] as $f) {
        $html .= '<div class="alert ' . htmlspecialchars($f['type']) . '">'
               . htmlspecialchars($f['message']) . '</div>';
    }
    unset($_SESSION['flash']);   // ← cleared after display
    return $html;
}
```

### Where to look in this project

| File | What it shows |
|------|---------------|
| `app/helpers.php` | `flash()` and `display_flash()` definitions |
| `app/views/header.php` | `<?= display_flash() ?>` — one call renders everything |
| `app/controllers/admin.php` | `flash('success', ...)` and `flash('error', ...)` usage |
| `app/controllers/auth.php` | `flash('success', 'Account created!')` after register |

---

## 3. CRUD

**CRUD** stands for **Create, Read, Update, Delete** — the four basic operations on data.

### The model layer (`app/models/Product.php`)

All database logic is in the model. Each CRUD operation is one method:

```php
class Product {
    public function __construct(private PDO $db) {}

    public function all(): array { ... }           // Read (list)
    public function findById(int $id): ?array { ... } // Read (one)
    public function create(...): void { ... }      // Create
    public function update(...): void { ... }      // Update
    public function delete(int $id): void { ... }  // Delete
}
```

### The controller layer (`app/controllers/admin.php`)

Each CRUD action is one function:

```
admin_products()        → Read (list all)
admin_create_product()  → Create (show form on GET, insert on POST)
admin_edit_product()    → Update (show form on GET, update on POST)
admin_delete_product()  → Delete (show confirmation on GET, delete on POST)
```

The GET/POST pattern keeps form display separate from form processing:

```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // process the form
    $productModel->create($name, $price, $imagePath);
    flash('success', 'Product created.');
    header('Location: index.php?action=admin_products');
    exit;
}
// if we reach here it's a GET — just show the form
require __DIR__ . '/../views/admin/product_form.php';
```

### The view layer (`app/views/admin/`)

| View file | Shows |
|-----------|-------|
| `admin/products.php` | Table of all products with Edit / Delete links |
| `admin/product_form.php` | Shared form for both Create and Edit |
| `admin/product_delete.php` | Confirmation page before deleting |

### Where to look in this project

| File | What it shows |
|------|---------------|
| `app/models/Product.php` | All five CRUD methods |
| `app/controllers/admin.php` | Four controller functions, GET/POST pattern |
| `app/views/admin/products.php` | Read: renders the product table |
| `app/views/admin/product_form.php` | Create + Update: one form reused for both |
| `app/views/admin/product_delete.php` | Delete: confirmation before action |

---

## 4. Inheritance

### What is it?

**Inheritance** lets one class reuse everything from another class and add to it.

```
User  ──extends──►  AdminUser
  findByEmail()       isAdmin()    ← AdminUser adds this
  findById()
  create()
  verifyPassword()
  login()
  isLoggedIn()
  logout()
```

`AdminUser` gets all of `User`'s methods for free.
It only needs to define the extra behaviour that makes an admin different from a regular user.

### The code (`app/models/AdminUser.php`)

```php
class AdminUser extends User {

    public function __construct(
        PDO $db,
        ?int $id,
        string $email,
        string $passwordHash,
        public bool $isAdminFlag   // extra property
    ) {
        parent::__construct($db, $id, $email, $passwordHash); // call User's constructor
    }

    public function isAdmin(): bool {   // the one method AdminUser adds
        return $this->isAdminFlag;
    }
}
```

`parent::__construct(...)` means "run the User constructor first, then continue here."

### The database column

```sql
ALTER TABLE users ADD COLUMN is_admin TINYINT(1) NOT NULL DEFAULT 0;
```

`0` = regular user, `1` = admin. The `AdminUser` object reads this flag from the DB.

### The admin guard (`app/controllers/admin.php`)

Every admin page starts with this check:

```php
function require_admin(PDO $db): AdminUser {
    $admin = get_admin_user($db);   // builds an AdminUser from the session
    if (!$admin || !$admin->isAdmin()) {
        flash('error', 'Access denied.');
        header('Location: index.php');
        exit;
    }
    return $admin;
}
```

`get_admin_user()` always re-queries the database so the flag cannot be faked by editing the session.

### Where to look in this project

| File | What it shows |
|------|---------------|
| `app/models/AdminUser.php` | `extends User`, `parent::__construct()`, `isAdmin()` |
| `app/controllers/admin.php` | `get_admin_user()`, `require_admin()` |
| `app/views/header.php` | Admin nav link shown only when `$isAdmin` is true |
| `sql/schema.sql` | `is_admin` column definition |
```

**Step 2: Commit**

```bash
git add docs/LAB6_CONCEPTS.md
git commit -m "docs: add LAB6_CONCEPTS.md explaining DI, flash messages, CRUD, and inheritance"
```

---

## Final check

Run a full smoke test:

1. Home page loads — products visible
2. Register a new user — flash "Account created!" on login page
3. Login — cart restores, no errors
4. Session timeout path — login with expired session shows flash error
5. Non-admin user clicks `?action=admin_products` directly — redirected with "Access denied" flash
6. Admin user logs in — Admin link visible in nav
7. Admin creates a product — appears in home page grid and admin list
8. Admin edits a product — changes saved
9. Admin deletes a product — removed from all views

```bash
git log --oneline
```

Expected: 10+ commits on `lab6-di-flash-crud`, none on `main`.
