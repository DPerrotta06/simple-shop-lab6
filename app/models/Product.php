<?php
// app/models/Product.php

class Product {

    // ========== Static Read Methods ==========

    // Call db() internally — no dependency needs to be passed in for reads.
    public static function all(): array {
        $db = db();
        return $db->query('SELECT * FROM products ORDER BY id DESC')->fetchAll();
    }

    public static function search(string $term): array {
        $db   = db();
        $stmt = $db->prepare('SELECT * FROM products WHERE name LIKE ? ORDER BY id DESC');
        $stmt->execute(["%{$term}%"]);
        return $stmt->fetchAll();
    }

    public static function findById(int $id): ?array {
        $db   = db();
        $stmt = $db->prepare('SELECT * FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $data = $stmt->fetch();
        return $data ?: null;
    }

    // ========== Static Write Methods ==========

    // $db is injected by the caller (e.g., Product::create(db(), ...)).
    // This makes the dependency explicit and mirrors Breed::create(PDO $db, ...) in the midterm.
    public static function create(PDO $db, string $name, float $price, string $imagePath = ''): void {
        $stmt = $db->prepare(
            'INSERT INTO products (name, price, image_path) VALUES (?, ?, ?)'
        );
        $stmt->execute([$name, $price, $imagePath ?: null]);
    }

    public static function update(PDO $db, int $id, string $name, float $price, string $imagePath = ''): void {
        $stmt = $db->prepare(
            'UPDATE products SET name = ?, price = ?, image_path = ? WHERE id = ?'
        );
        $stmt->execute([$name, $price, $imagePath ?: null, $id]);
    }

    public static function delete(PDO $db, int $id): void {
        $stmt = $db->prepare('DELETE FROM products WHERE id = ?');
        $stmt->execute([$id]);
    }
}
