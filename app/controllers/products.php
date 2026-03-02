<?php
// app/controllers/products.php

// $productModel is a Product instance with PDO already injected.
function show_products(Product $productModel): void {
    $products = $productModel->all();
    require __DIR__ . '/../views/home.php';
}
