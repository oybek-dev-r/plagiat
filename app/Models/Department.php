<?php

namespace App\Models;

use App\Core\Model;

class Department extends Model
{
    protected string $table = 'departments';
    protected array $fillable = ['faculty_id', 'name', 'code'];

    public function allWithFaculty(): array
    {
        return $this->db->fetchAll(
            "SELECT d.*, f.name AS faculty_name
             FROM departments d
             JOIN faculties f ON f.id = d.faculty_id
             ORDER BY d.id DESC"
        );
    }

    public function byFaculty(int $facultyId): array
    {
        return $this->where('faculty_id', $facultyId, 'name', 'ASC');
    }
}
