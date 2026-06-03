<?php

namespace App\Models;

use App\Core\Model;

class Group extends Model
{
    protected string $table = 'groups';
    protected array $fillable = ['name', 'university_id', 'faculty_id', 'department_id', 'academic_year_id'];

    public function allWithDetails(): array
    {
        return $this->db->fetchAll(
            "SELECT g.*, u.name AS university_name, f.name AS faculty_name, d.name AS department_name,
                    ay.name AS academic_year_name,
                    (SELECT COUNT(*) FROM students s WHERE s.group_id = g.id) AS student_count
             FROM `groups` g
             JOIN universities u ON u.id = g.university_id
             JOIN faculties f ON f.id = g.faculty_id
             JOIN departments d ON d.id = g.department_id
             JOIN academic_years ay ON ay.id = g.academic_year_id
             ORDER BY g.id DESC"
        );
    }
}
