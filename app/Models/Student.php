<?php

namespace App\Models;

use App\Core\Model;

class Student extends Model
{
    protected string $table = 'students';

    public function allWithDetails(): array
    {
        return $this->db->fetchAll(
            "SELECT s.id, s.user_id, s.group_id, s.student_no,
                    u.full_name, u.username, u.email, u.phone, u.status,
                    g.name AS group_name, g.university_id, un.name AS university_name
             FROM students s
             JOIN users u ON u.id = s.user_id
             LEFT JOIN `groups` g ON g.id = s.group_id
             LEFT JOIN universities un ON un.id = g.university_id
             ORDER BY s.id DESC"
        );
    }

    public function findWithDetails(int $id): ?array
    {
        return $this->db->fetch(
            "SELECT s.id, s.user_id, s.group_id, s.student_no,
                    u.full_name, u.username, u.email, u.phone, u.status,
                    g.name AS group_name
             FROM students s
             JOIN users u ON u.id = s.user_id
             LEFT JOIN `groups` g ON g.id = s.group_id
             WHERE s.id = ? LIMIT 1",
            [$id]
        );
    }

    public function findByUserId(int $userId): ?array
    {
        return $this->findBy('user_id', $userId);
    }
}
