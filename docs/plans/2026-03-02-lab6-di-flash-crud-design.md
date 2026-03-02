# Lab 6 Design: Dependency Injection, Flash Messages, CRUD & Inheritance

**Date:** 2026-03-02
**Branch:** `lab6-di-flash-crud`
**Target:** Vanier College — eCommerce — 1.5h class

---

## Goal

Extend the existing Simple Shop codebase to demonstrate four concepts in a single cohesive lab:

1. **Dependency Injection** — constructor-inject `PDO` into models instead of calling `db()` globally
2. **Flash messages** — session-based one-time messages shown after redirects
3. **CRUD** — full Create / Read / Update / Delete for Products, behind an admin guard
4. **Inheritance** — `AdminUser extends User`, adding only what an admin needs

---

## Approach: Refactor-first, then extend (Option A)

Refactor `User` to use DI, introduce `Product` with DI from scratch, then build `AdminUser` and the admin CRUD on top. Students see a clear before → after → extension narrative.

---

## File Structure

```
app/
├── helpers.php                  NEW  flash() and display_flash()
├── models/
│   ├── User.php                 REFACTORED  constructor DI, instance methods
│   ├── AdminUser.php            NEW  extends User, adds isAdmin()
│   └── Product.php              NEW  all(), findById(), create(), update(), delete()
├── controllers/
│   ├── auth.php                 UPDATED  pass $db when constructing User
│   ├── products.php             UPDATED  use Product model
│   └── admin.php                NEW  admin product CRUD controller
└── views/
    ├── header.php               UPDATED  display_flash(), admin nav link
    └── admin/
        ├── products.php         NEW  list all products with edit/delete links
        ├── product_form.php     NEW  shared create/edit form
        └── product_delete.php   NEW  delete confirmation page

public/index.php                 UPDATED  instantiate $db, wire DI, admin routes
sql/schema.sql                   UPDATED  ALTER TABLE users ADD is_admin TINYINT
docs/LAB6_CONCEPTS.md            NEW  teaching document for the class
```

---

## Section 1: Dependency Injection

### What changes in `User.php`

- Add `private PDO $db` property
- Constructor receives `PDO $db`
- All `db()` global calls replaced with `$this->db`
- `findByEmail`, `findById`, `create` become instance methods
- `isLoggedIn()`, `logout()` stay static (they only touch `$_SESSION`)
- `current()` stays static but returns a plain `User` — caller must upgrade to `AdminUser` if needed

### What changes in `index.php`

```php
$db = db();                        // one connection, created here
$userModel  = new User($db);       // injected
$productModel = new Product($db);  // injected
```

The `db()` helper stays for legacy use but is not called inside models anymore.

### What changes in `auth.php`

Controller functions receive `$userModel` as a parameter (or use the global `$userModel` created in `index.php`).

---

## Section 2: Flash Messages

### New file: `app/helpers.php`

Two functions:

```php
function flash(string $key, string $message): void {
    $_SESSION['flash'][$key] = $message;
}

function display_flash(): string {
    if (empty($_SESSION['flash'])) return '';
    $html = '';
    foreach ($_SESSION['flash'] as $key => $message) {
        $html .= '<div class="alert ' . htmlspecialchars($key) . '">'
               . htmlspecialchars($message) . '</div>';
    }
    unset($_SESSION['flash']);
    return $html;
}
```

### Usage pattern in controllers

```php
flash('success', 'Product created successfully.');
header('Location: index.php?action=admin_products');
exit;
```

### Display in `header.php`

```php
echo display_flash();
```

Called once, right after `<main class="container">`.

---

## Section 3: CRUD — Product model

### New file: `app/models/Product.php`

Methods:
- `all(): array` — SELECT all products
- `findById(int $id): ?array` — SELECT one product
- `create(string $name, float $price, string $imagePath): void`
- `update(int $id, string $name, float $price, string $imagePath): void`
- `delete(int $id): void`

Constructor: `__construct(private PDO $db)`

### New file: `app/controllers/admin.php`

Functions:
- `admin_products(Product $product)` — list view
- `admin_create_product(Product $product)` — GET shows form, POST inserts + flash + redirect
- `admin_edit_product(Product $product)` — GET shows pre-filled form, POST updates + flash + redirect
- `admin_delete_product(Product $product)` — GET shows confirmation, POST deletes + flash + redirect

All functions begin with an admin guard:

```php
$admin = get_admin_user();      // helper in admin.php
if (!$admin || !$admin->isAdmin()) {
    header('Location: index.php');
    exit;
}
```

### New routes in `index.php`

```
admin_products
admin_create_product
admin_edit_product
admin_delete_product
```

---

## Section 4: Inheritance — AdminUser

### Schema change

```sql
ALTER TABLE users ADD COLUMN is_admin TINYINT(1) NOT NULL DEFAULT 0;
```

### New file: `app/models/AdminUser.php`

```php
class AdminUser extends User {
    public bool $isAdminFlag;

    public function __construct(PDO $db, int $id, string $email, string $passwordHash, bool $isAdmin) {
        parent::__construct($db, $id, $email, $passwordHash);
        $this->isAdminFlag = $isAdmin;
    }

    public function isAdmin(): bool {
        return $this->isAdminFlag;
    }
}
```

### Helper in `admin.php`

```php
function get_admin_user(): ?AdminUser {
    if (!User::isLoggedIn()) return null;
    $db = db();
    $stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $data = $stmt->fetch();
    if (!$data) return null;
    return new AdminUser($db, $data['id'], $data['email'], $data['password_hash'], (bool)$data['is_admin']);
}
```

### Admin nav link in `header.php`

```php
$adminUser = get_admin_user();
if ($adminUser && $adminUser->isAdmin()): ?>
    <a href="index.php?action=admin_products">Admin</a>
<?php endif;
```

---

## Teaching Document

`docs/LAB6_CONCEPTS.md` — written for students, explains each concept with:
- A one-paragraph "what is it and why"
- A before/after code snippet referencing real files in the repo
- A "where to look" pointer to the exact file and line

---

## New Branch

All changes land on `lab6-di-flash-crud`, branched from `main`.

---

## Class Outline (1.5h)

| Time | Topic |
|------|-------|
| 0:00–0:15 | Review existing code: `User.php`, `db()` global, `index.php` wiring |
| 0:15–0:35 | Dependency Injection — show before/after `User.php`, explain why |
| 0:35–0:50 | Flash messages — helpers.php, controller usage, header display |
| 0:50–1:10 | CRUD — walk through `Product.php` and `admin.php` together |
| 1:10–1:30 | Inheritance — `AdminUser extends User`, admin guard, nav link |
