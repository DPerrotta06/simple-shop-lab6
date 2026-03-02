<?php
// app/models/AdminUser.php

require_once __DIR__ . '/User.php';

// AdminUser EXTENDS User — it inherits everything User has,
// and adds one extra thing: knowledge of whether this user is an admin.
class AdminUser extends User {

    // The constructor calls parent::__construct() to set up the base User,
    // then stores the extra $isAdminFlag property.
    public function __construct(
        PDO $db,
        ?int $id,
        string $email,
        string $passwordHash,
        public bool $isAdminFlag
    ) {
        parent::__construct($db, $id, $email, $passwordHash);
    }

    // The one method AdminUser adds on top of User
    public function isAdmin(): bool {
        return $this->isAdminFlag;
    }
}
