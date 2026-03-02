# Lab 6 — Concepts Guide

This document explains the four concepts introduced in Lab 6,
with references to the actual code in this project.

---

## 1. Dependency Injection

### The problem — before DI

In Lab 5, every model method fetched its own database connection by calling `db()` inside itself:

```php
// Lab 5 style — every method grabs its own connection
public static function all(): array {
    $db = db();   // ← hidden inside
    return $db->query('SELECT * FROM products ORDER BY id DESC')->fetchAll();
}

public static function create(string $name, float $price): void {
    $db = db();   // ← same pattern for writes too
    $stmt = $db->prepare('INSERT INTO products (name, price) VALUES (?, ?)');
    $stmt->execute([$name, $price]);
}
```

This works fine until you need two writes to succeed or fail together.
Imagine placing an order: you must insert a row into `orders` AND insert rows into `order_items`.
If the second insert fails halfway through, you already have an orphaned order in the database.
The fix is a **database transaction** — but a transaction only works if both queries run on the
**same connection**. When each method calls `db()` independently there is no way for the caller
to coordinate them.

A second problem: the method's signature gives you no hint that it needs a database at all.
`create(string $name, float $price)` looks like it might just do math. The dependency is hidden.

### The solution — Dependency Injection

**Dependency Injection (DI)** means: a method declares what it needs and the *caller* provides it,
instead of the method fetching it silently.

Lab 6 applies DI selectively:

- **Read methods** still call `db()` internally — reads are independent and stateless,
  so there is no coordination problem.
- **Write methods** receive the connection as their first parameter — the caller decides
  which connection to use, which means the caller can wrap multiple writes in one transaction.

```php
// app/models/Product.php

// Read — calls db() internally, no injection needed
public static function all(): array {
    $db = db();
    return $db->query('SELECT * FROM products ORDER BY id DESC')->fetchAll();
}

// Write — $db is injected by the caller
public static function create(PDO $db, string $name, float $price, string $imagePath = ''): void {
    $stmt = $db->prepare(
        'INSERT INTO products (name, price, image_path) VALUES (?, ?, ?)'
    );
    $stmt->execute([$name, $price, $imagePath ?: null]);
}
```

The controller calls `db()` and passes the result in:

```php
// app/controllers/admin.php
Product::create(db(), $name, $price, $imagePath);
```

The same pattern applies to `User`:

```php
// app/models/User.php

// Read — internal
public static function findByEmail(string $email): ?User {
    $db   = db();
    $stmt = $db->prepare('SELECT * FROM users WHERE email = ?');
    ...
}

// Write — injected
public static function create(PDO $db, string $email, string $password): ?User {
    ...
    $stmt = $db->prepare('INSERT INTO users (email, password_hash) VALUES (?, ?)');
    ...
}
```

Called from the controller:

```php
// app/controllers/auth.php
$user = User::create(db(), $email, $password);
```

### Why it matters

| | Before DI | With DI |
|---|---|---|
| Dependency visible? | No — hidden inside the method | Yes — declared in the signature (`PDO $db`) |
| Transactions possible? | No — each write has its own connection | Yes — caller passes the same connection to all writes |
| Testable? | No — always hits the real database | Yes — pass a test database instead |

**Summary:** with reads, you don't care who fetches the data — the result is always
the same, so the method can quietly grab the connection itself.
With writes, *you* care, because you might want to tie two writes together ("insert the order
AND the order items — or cancel both if something goes wrong"). To do that, both writes must
share the exact same connection, so you hold onto it and hand it to each one yourself.

### Connection to the Singleton pattern

The `db()` function is itself a **Singleton** — it uses a `static` variable to ensure only
one PDO instance is ever created, no matter how many times it is called:

```php
// app/db.php
function db(): PDO {
    static $pdo = [];
    if (isset($pdo[$key])) return $pdo[$key];  // same instance every time
    $pdo[$key] = new PDO(...);
    return $pdo[$key];
}
```

These two patterns are complementary here:

**The Singleton is why calling `db()` inside read methods is safe.**
Every call returns the exact same object, so there is no hidden connection being created —
the method quietly gets the one shared instance. No waste, no surprise.

**The Singleton is also why injecting `$db` into write methods is meaningful.**
A transaction is *state* on that shared object. When you open a transaction and then pass
`$db` to a write method, that method receives the same stateful object — the open transaction
is still there:

```php
$db = db();
$db->beginTransaction();

Product::create($db, ...);  // ← same object, sees the open transaction
Order::create($db, ...);    // ← same object, same transaction

$db->commit();
```

If write methods called `db()` internally instead, they would technically get the same object
(Singleton guarantees it), but the intent would be invisible — you could not tell from reading
the code that these calls share a connection with an open transaction on it.

**Short version:** the Singleton makes DI unnecessary for reads (same object either way),
and DI makes the *shared statefulness* of that Singleton explicit and safe for writes.

### Where to look in this project

| File | What it shows |
|------|---------------|
| `app/models/Product.php` | Read methods call `db()` internally; write methods take `PDO $db` |
| `app/models/User.php` | Same pattern — `create(PDO $db, ...)` vs `findByEmail(string $email)` |
| `app/controllers/admin.php` | `Product::create(db(), ...)` — caller provides the connection |
| `app/controllers/auth.php` | `User::create(db(), ...)` — same pattern in auth |

---

## 2. Flash Messages

### The problem — before flash messages

After a form submission the correct response is a **redirect** (to prevent double-submit on refresh).
But a redirect throws away everything — all variables are gone when the next page loads.

Before flash messages, there were two bad options:

**Option A — put the message in the URL:**
```
Location: index.php?action=admin_products&success=1&msg=Product+created
```
Ugly, bookmarkable, easy to fake, and the message stays in the URL forever.

**Option B — skip the message entirely:**
The user clicks "Save", the page reloads with the product list, and has no idea whether it worked.

### The solution — flash messages

A **flash message** is a one-time notification stored in the session between requests.
The pattern has three steps:

```
POST /create-product
  └─ controller sets flash ──► redirect ──► GET /admin_products
                                               └─ header reads flash ──► shown once ──► cleared
```

**Step 1 — set it** (in any controller, before `header()`):

```php
// app/controllers/admin.php
flash("Product \"{$name}\" created.");
header('Location: index.php?action=admin_products');
exit;
```

For errors, pass the type explicitly (default is `'success'`):

```php
flash('Product not found.', 'error');
```

**Step 2 — store it** (`app/helpers.php`):

```php
function flash(string $message, string $type = 'success'): void {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}
```

The message survives the redirect because it lives in `$_SESSION`.

**Step 3 — read and clear it** (`app/helpers.php`, called from `app/views/header.php`):

```php
function get_flash(): ?array {
    if (!isset($_SESSION['flash'])) return null;
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);   // ← cleared immediately — shows only once
    return $f;
}
```

**Step 4 — display it** (`app/views/header.php`):

```php
<?php $flash = get_flash(); ?>
<?php if ($flash): ?>
  <div class="alert <?= htmlspecialchars($flash['type']) ?>">
    <?= htmlspecialchars($flash['message']) ?>
  </div>
<?php endif; ?>
```

`get_flash()` both returns the message and deletes it from the session in one call.
If there is no message, it returns `null` and nothing is rendered.
The CSS classes `success` and `error` are already defined in `assets/style.css`.

### Why it matters

A redirect is the right response to a POST — but without flash messages, the user gets
no feedback. Flash messages thread a single piece of information across the redirect
cleanly, without polluting the URL or leaving stale data in the session.

### Where to look in this project

| File | What it shows |
|------|---------------|
| `app/helpers.php` | `flash()` and `get_flash()` definitions |
| `app/views/header.php` | Reading and rendering the flash on every page load |
| `app/controllers/admin.php` | `flash(...)` called before every redirect (create, edit, delete, guard) |
| `app/controllers/auth.php` | `flash('Account created! Please login.')` after registration |

---

## 3. CRUD

**CRUD** stands for **Create, Read, Update, Delete** — the four basic operations on stored data.

### The problem — before CRUD organization

Without a model layer, database queries end up wherever they are first needed — in the front
controller, embedded in views, or duplicated across multiple files:

```php
// Lab 5 style — SQL living in index.php or scattered everywhere
$stmt = $db->prepare('SELECT * FROM products WHERE id = ?');
$stmt->execute([$id]);
$product = $stmt->fetch();

// The same query written again somewhere else, slightly differently...
$stmt = $db->prepare('SELECT id, name, price FROM products WHERE id = ?');
```

When you need to change the `products` table, you must hunt down every query across every file.
There is no single authoritative place that "owns" product data.

### The solution — a model class for each entity

All database logic for `products` lives in one file: `app/models/Product.php`.
Every other part of the application goes through this class.

```php
// app/models/Product.php

class Product {

    // Read — returns all products (calls db() internally)
    public static function all(): array { ... }

    // Read — returns one product by id, or null
    public static function findById(int $id): ?array { ... }

    // Create — inserts a new row ($db injected — see DI section)
    public static function create(PDO $db, string $name, float $price, string $imagePath = ''): void { ... }

    // Update — changes an existing row
    public static function update(PDO $db, int $id, string $name, float $price, string $imagePath = ''): void { ... }

    // Delete — removes a row
    public static function delete(PDO $db, int $id): void { ... }
}
```

### The controller layer (`app/controllers/admin.php`)

Each CRUD operation maps to one controller function:

```
admin_products()        → Read   (list all products)
admin_create_product()  → Create (show form on GET, insert on POST)
admin_edit_product()    → Update (show form on GET, update on POST)
admin_delete_product()  → Delete (show confirmation on GET, delete on POST)
```

Every write action follows the same **GET / POST pattern**:

```php
function admin_create_product(): void {
    require_admin();
    $error   = null;
    $product = null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name      = trim($_POST['name'] ?? '');
        $price     = (float) ($_POST['price'] ?? 0);
        $imagePath = trim($_POST['image_path'] ?? '');

        if ($name === '' || $price <= 0) {
            $error = 'Name and a positive price are required.';
        } else {
            Product::create(db(), $name, $price, $imagePath);  // ← DI in action
            flash("Product \"{$name}\" created.");              // ← flash in action
            header('Location: index.php?action=admin_products');
            exit;
        }
    }

    // GET (or failed POST validation) — fall through to the form view
    require __DIR__ . '/../views/admin/product_form.php';
}
```

The same view (`product_form.php`) serves both Create and Edit.
The controller sets `$product = null` for a new product, or fetches the existing product for an edit.
The view checks which case it is and adjusts the form action and pre-filled values.

### The view layer (`app/views/admin/`)

| View file | Purpose |
|-----------|---------|
| `admin/products.php` | Read: renders the product table with Edit / Delete links |
| `admin/product_form.php` | Create + Update: one form reused for both operations |
| `admin/product_delete.php` | Delete: confirmation page before the row is removed |

### Why it matters

Putting all product queries in `Product.php` means:
- There is exactly one place to look when something breaks.
- Column names are used in one file — a rename requires one edit, not a grep across the codebase.
- The controller stays thin: it reads input, calls the model, and redirects. No SQL in sight.

### Where to look in this project

| File | What it shows |
|------|---------------|
| `app/models/Product.php` | All five CRUD methods — the model owns the SQL |
| `app/controllers/admin.php` | Four controller functions, GET/POST pattern, DI + flash combined |
| `app/views/admin/products.php` | Read: renders the product table |
| `app/views/admin/product_form.php` | Create + Update: one shared form |
| `app/views/admin/product_delete.php` | Delete: confirmation before action |

---

## 4. Inheritance

### What is it?

**Inheritance** lets one class reuse everything from another class and extend it with new behaviour.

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
It only defines the one thing that makes an admin different from a regular user.

### The problem — without inheritance

Without inheritance, you would need to duplicate all of `User`'s logic inside `AdminUser`,
or write a separate `is_admin` check everywhere in the code.
Any change to how login works, for example, would need to be made in two places.

### The code (`app/models/AdminUser.php`)

```php
class AdminUser extends User {

    public function __construct(
        ?int $id,
        string $email,
        string $passwordHash,
        public bool $isAdminFlag   // ← the one extra property
    ) {
        parent::__construct($id, $email, $passwordHash); // run User's constructor first
    }

    public function isAdmin(): bool {   // the one method AdminUser adds
        return $this->isAdminFlag;
    }
}
```

`parent::__construct(...)` means "run the parent class constructor with these arguments,
then continue setting up this object." `AdminUser` does not need to repeat the
`$this->id = $id` assignments — `User`'s constructor already handles them.

### The database column

```sql
ALTER TABLE users ADD COLUMN is_admin TINYINT(1) NOT NULL DEFAULT 0;
```

`0` = regular user, `1` = admin. The `AdminUser` object reads this flag from the database,
so it cannot be faked by editing the session.

### The admin guard (`app/controllers/admin.php`)

Every admin controller function starts with this check:

```php
function require_admin(): AdminUser {
    $admin = get_admin_user();   // re-queries the DB to build an AdminUser
    if (!$admin || !$admin->isAdmin()) {
        flash('Access denied. Admins only.', 'error');
        header('Location: index.php');
        exit;
    }
    return $admin;
}
```

`get_admin_user()` always re-queries the database so the `is_admin` flag cannot be faked
by editing `$_SESSION` directly.

### Where to look in this project

| File | What it shows |
|------|---------------|
| `app/models/AdminUser.php` | `extends User`, `parent::__construct()`, `isAdmin()` |
| `app/controllers/admin.php` | `get_admin_user()`, `require_admin()` |
| `app/views/header.php` | Admin nav link shown only when `$isAdmin` is true |
| `sql/schema.sql` | `is_admin` column definition |
