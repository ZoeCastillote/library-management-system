<?php
declare(strict_types=1);

class User
{
    private mysqli $db;

    public function __construct(mysqli $db)
    {
        $this->db = $db;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = mysqli_prepare($this->db, 'SELECT id, name, email, password_hash, role, status FROM users WHERE email = ? LIMIT 1');
        if (!$stmt) {
            return null;
        }

        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($stmt);

        return $user ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = mysqli_prepare($this->db, 'SELECT id, name, email, role, status, created_at FROM users WHERE id = ? LIMIT 1');
        if (!$stmt) {
            return null;
        }

        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($stmt);

        return $user ?: null;
    }

    public function create(string $name, string $email, string $password): bool
    {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($this->db, 'INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, "student")');
        if (!$stmt) {
            return false;
        }

        mysqli_stmt_bind_param($stmt, 'sss', $name, $email, $passwordHash);
        $saved = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        return $saved;
    }

    public function authenticate(string $email, string $password): ?array
    {
        $user = $this->findByEmail($email);
        if (!$user || $user['status'] !== 'active') {
            return null;
        }

        if (!password_verify($password, (string) $user['password_hash'])) {
            return null;
        }

        unset($user['password_hash']);
        return $user;
    }

    public function updateProfile(int $id, string $name, string $email): bool
    {
        $stmt = mysqli_prepare($this->db, 'UPDATE users SET name = ?, email = ? WHERE id = ?');
        if (!$stmt) {
            return false;
        }

        mysqli_stmt_bind_param($stmt, 'ssi', $name, $email, $id);
        $saved = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        return $saved;
    }

    public function updatePassword(int $id, string $password): bool
    {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($this->db, 'UPDATE users SET password_hash = ? WHERE id = ?');
        if (!$stmt) {
            return false;
        }

        mysqli_stmt_bind_param($stmt, 'si', $passwordHash, $id);
        $saved = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        return $saved;
    }
}
