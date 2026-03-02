<?php
// app/models/User.php

class User {
    public ?int $id;
    public string $email;
    public string $passwordHash;

    // Constructor only sets properties — no PDO here.
    // Static methods below are responsible for database access.
    public function __construct(?int $id, string $email, string $passwordHash) {
        $this->id           = $id;
        $this->email        = $email;
        $this->passwordHash = $passwordHash;
    }

    // ========== Static Read Methods ==========

    public static function findByEmail(string $email): ?User {
        $db   = db();
        $stmt = $db->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $data = $stmt->fetch();
        if (!$data) return null;
        return new User($data['id'], $data['email'], $data['password_hash']);
    }

    public static function findById(int $id): ?User {
        $db   = db();
        $stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $data = $stmt->fetch();
        if (!$data) return null;
        return new User($data['id'], $data['email'], $data['password_hash']);
    }

    // ========== Static Write Methods ==========

    // $db is injected by the caller (e.g., User::create(db(), ...)).
    public static function create(PDO $db, string $email, string $password): ?User {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return null;

        $pattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z0-9]).{8,}$/';
        if (!preg_match($pattern, $password)) return null;

        if (self::findByEmail($email) !== null) return null;

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $db->prepare('INSERT INTO users (email, password_hash) VALUES (?, ?)');
        $stmt->execute([$email, $hash]);

        $id = (int) $db->lastInsertId();
        return new User($id, $email, $hash);
    }

    // ========== Instance Methods ==========

    public function verifyPassword(string $password): bool {
        return password_verify($password, $this->passwordHash);
    }

    // Instance method: needs $this->id and $this->email from a specific user object.
    public function login(): void {
        // Regenerate the session ID to prevent session fixation attacks.
        session_regenerate_id(true);
        $_SESSION['user_id']    = $this->id;
        $_SESSION['user_email'] = $this->email;
    }

    // Static: no specific user needed, just checks the session
    public static function isLoggedIn(): bool {
        return isset($_SESSION['user_id']);
    }

    // Static: no specific user object needed — just tears down the session.
    public static function logout(): void {
        $_SESSION = [];
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        session_destroy();
        // Start a fresh session so that callers can immediately store flash messages
        // (e.g. "Your session expired") before redirecting.
        session_start();
    }
}
