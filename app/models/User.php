<?php
// app/models/User.php

class User {
    public ?int $id;
    public string $email;
    public string $passwordHash;

    // The PDO connection is passed in — no global db() call inside this class.
    // This is Dependency Injection: the class receives what it needs instead of fetching it.
    public function __construct(
        private PDO $db,
        ?int $id = null,
        string $email = '',
        string $passwordHash = ''
    ) {
        $this->id           = $id;
        $this->email        = $email;
        $this->passwordHash = $passwordHash;
    }

    // ========== Methods that need the database ==========

    public function findByEmail(string $email): ?User {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $data = $stmt->fetch();
        if (!$data) return null;
        return new User($this->db, $data['id'], $data['email'], $data['password_hash']);
    }

    public function findById(int $id): ?User {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $data = $stmt->fetch();
        if (!$data) return null;
        return new User($this->db, $data['id'], $data['email'], $data['password_hash']);
    }

    public function create(string $email, string $password): ?User {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return null;

        $pattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z0-9]).{8,}$/';
        if (!preg_match($pattern, $password)) return null;

        if ($this->findByEmail($email) !== null) return null;

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare('INSERT INTO users (email, password_hash) VALUES (?, ?)');
        $stmt->execute([$email, $hash]);

        $id = (int) $this->db->lastInsertId();
        return new User($this->db, $id, $email, $hash);
    }

    // ========== Methods that only touch this object / $_SESSION ==========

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
