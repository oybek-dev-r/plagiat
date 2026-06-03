<?php

namespace App\Models;

use App\Core\Model;

class Teacher extends Model
{
    protected string $table = 'teachers';

    /** Teacher rows joined with user + department info. */
    public function allWithDetails(): array
    {
        return $this->db->fetchAll(
            "SELECT t.id, t.user_id, t.department_id,
                    u.full_name, u.username, u.email, u.phone, u.status,
                    d.name AS department_name
             FROM teachers t
             JOIN users u ON u.id = t.user_id
             LEFT JOIN departments d ON d.id = t.department_id
             ORDER BY t.id DESC"
        );
    }

    public function findWithDetails(int $id): ?array
    {
        return $this->db->fetch(
            "SELECT t.id, t.user_id, t.department_id,
                    u.full_name, u.username, u.email, u.phone, u.status
             FROM teachers t
             JOIN users u ON u.id = t.user_id
             WHERE t.id = ? LIMIT 1",
            [$id]
        );
    }

    public function findByUserId(int $userId): ?array
    {
        return $this->findBy('user_id', $userId);
    }
}
