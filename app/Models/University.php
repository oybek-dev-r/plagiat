<?php

namespace App\Models;

use App\Core\Model;

class University extends Model
{
    protected string $table = 'universities';
    protected array $fillable = ['name', 'code', 'address'];

    public function withCounts(): array
    {
        return $this->db->fetchAll(
            "SELECT u.*,
                    (SELECT COUNT(*) FROM `groups` g WHERE g.university_id = u.id) AS group_count,
                    (SELECT COUNT(*) FROM students s JOIN `groups` g ON g.id = s.group_id WHERE g.university_id = u.id) AS student_count
             FROM universities u
             ORDER BY u.id ASC"
        );
    }
}
