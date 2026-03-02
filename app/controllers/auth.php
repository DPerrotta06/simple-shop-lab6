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
