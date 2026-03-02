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
