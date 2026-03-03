<?php
// app/controllers/products.php

function show_products(): void {
    $term = trim($_GET['q'] ?? '');
    $products = $term !== '' ? Product::search($term) : Product::all();
    require __DIR__ . '/../views/home.php';
}
