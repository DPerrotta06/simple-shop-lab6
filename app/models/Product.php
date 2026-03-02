<?php
// app/models/Product.php

class Product {
    // Same DI pattern as User: PDO is injected, not fetched globally.
    public function __construct(private PDO $db) {}

    // Return all products ordered newest first.
    // query() is safe here because there is no user-supplied data in the SQL.
    // For queries with user input, always use prepare() + execute() instead.
    public function all(): array {
        return $this->db->query('SELECT * FROM products ORDER BY id DESC')->fetchAll();
    }

    // Return one product by ID, or null if not found
    public function findById(int $id): ?array {
        $stmt = $this->db->prepare('SELECT * FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $data = $stmt->fetch();
        return $data ?: null;
    }

    public function create(string $name, float $price, string $imagePath = ''): void {
        $stmt = $this->db->prepare(
            'INSERT INTO products (name, price, image_path) VALUES (?, ?, ?)'
        );
        $stmt->execute([$name, $price, $imagePath ?: null]);
    }

    public function update(int $id, string $name, float $price, string $imagePath = ''): void {
        $stmt = $this->db->prepare(
            'UPDATE products SET name = ?, price = ?, image_path = ? WHERE id = ?'
        );
        $stmt->execute([$name, $price, $imagePath ?: null, $id]);
    }

    public function delete(int $id): void {
        $stmt = $this->db->prepare('DELETE FROM products WHERE id = ?');
        $stmt->execute([$id]);
    }
}
