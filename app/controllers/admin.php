<?php
// app/controllers/admin.php

require_once __DIR__ . '/../models/AdminUser.php';
require_once __DIR__ . '/../models/Product.php';

// Query the DB and return the current user as an AdminUser, or null.
// We query the DB here (not just the session) so that is_admin cannot be faked.
function get_admin_user(): ?AdminUser {
    if (!User::isLoggedIn()) return null;

    $db   = db();
    $stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $data = $stmt->fetch();
    if (!$data) return null;

    return new AdminUser(
        $data['id'],
        $data['email'],
        $data['password_hash'],
        (bool) $data['is_admin']
    );
}

// Shared guard — call this at the top of every admin function.
function require_admin(): AdminUser {
    $admin = get_admin_user();
    if (!$admin || !$admin->isAdmin()) {
        flash('Access denied. Admins only.', 'error');
        header('Location: index.php');
        exit;
    }
    return $admin;
}

function admin_products(): void {
    require_admin();
    $products = Product::all();
    require __DIR__ . '/../views/admin/products.php';
}

function admin_create_product(): void {
    require_admin();
    $error   = null;
    $product = null; // signals "creating new" to the shared form view

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name      = trim($_POST['name'] ?? '');
        $price     = (float) ($_POST['price'] ?? 0);
        $imagePath = trim($_POST['image_path'] ?? '');

        if ($name === '' || $price <= 0) {
            $error = 'Name and a positive price are required.';
        } else {
            Product::create(db(), $name, $price, $imagePath);
            flash("Product \"{$name}\" created.");
            header('Location: index.php?action=admin_products');
            exit;
        }
    }

    require __DIR__ . '/../views/admin/product_form.php';
}

function admin_edit_product(): void {
    require_admin();
    $id      = (int) ($_GET['id'] ?? 0);
    $product = Product::findById($id);

    if (!$product) {
        flash('Product not found.', 'error');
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
            Product::update(db(), $id, $name, $price, $imagePath);
            flash("Product \"{$name}\" updated.");
            header('Location: index.php?action=admin_products');
            exit;
        }
    }

    require __DIR__ . '/../views/admin/product_form.php';
}

function admin_delete_product(): void {
    require_admin();
    $id      = (int) ($_GET['id'] ?? 0);
    $product = Product::findById($id);

    if (!$product) {
        flash('Product not found.', 'error');
        header('Location: index.php?action=admin_products');
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        Product::delete(db(), $id);
        flash('Product deleted.');
        header('Location: index.php?action=admin_products');
        exit;
    }

    require __DIR__ . '/../views/admin/product_delete.php';
}
