<?php
// app/controllers/products.php

function show_products(): void {
    $products = Product::all();
    require __DIR__ . '/../views/home.php';
}
