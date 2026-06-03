<?php

namespace App\Models;

use App\Core\Model;

class User extends Model
{
    protected string $table = 'users';
    protected array $fillable = [
        'role_id', 'full_name', 'username', 'email', 'phone', 'password', 'status'
    ];

    public function findByUsername(string $username): ?array
    {
        return $this->findBy('username', $username);
    }

    public function usernameExists(string $username, ?int $exceptId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM users WHERE username = ?";
        $params = [$username];
        if ($exceptId) {
            $sql .= " AND id != ?";
            $params[] = $exceptId;
        }
        return (int) $this->db->fetchColumn($sql, $params) > 0;
    }

    public function emailExists(string $email, ?int $exceptId = null): bool
    {
        if ($email === '') {
            return false;
        }
        $sql = "SELECT COUNT(*) FROM users WHERE email = ?";
        $params = [$email];
        if ($exceptId) {
            $sql .= " AND id != ?";
            $params[] = $exceptId;
        }
        return (int) $this->db->fetchColumn($sql, $params) > 0;
    }

    public function countByRole(string $roleSlug): int
    {
        return (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.slug = ?",
            [$roleSlug]
        );
    }
}
