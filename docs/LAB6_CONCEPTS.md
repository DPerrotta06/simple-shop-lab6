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
        $type    = htmlspecialchars($f['type']);
        $message = htmlspecialchars($f['message']);
        $html .= "<div class=\"alert {$type}\">{$message}</div>\n";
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
| `app/controllers/auth.php` | `flash('success', 'Account created! Please login.')` after register |

---

## 3. CRUD

**CRUD** stands for **Create, Read, Update, Delete** — the four basic operations on data.

### The model layer (`app/models/Product.php`)

All database logic is in the model. Each CRUD operation is one method:

```php
class Product {
    public function __construct(private PDO $db) {}

    public function all(): array { ... }               // Read (list)
    public function findById(int $id): ?array { ... }  // Read (one)
    public function create(...): void { ... }           // Create
    public function update(...): void { ... }           // Update
    public function delete(int $id): void { ... }       // Delete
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
        flash('error', 'Access denied. Admins only.');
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
