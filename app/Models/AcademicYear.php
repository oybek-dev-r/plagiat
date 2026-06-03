<?php

namespace App\Models;

use App\Core\Model;

class AcademicYear extends Model
{
    protected string $table = 'academic_years';
    protected array $fillable = ['name', 'start_date', 'end_date', 'is_active'];

    public function active(): ?array
    {
        return $this->db->fetch("SELECT * FROM academic_years WHERE is_active = 1 LIMIT 1");
    }

    /** Make a single year active (deactivate the rest). */
    public function setActive(int $id): void
    {
        $this->db->run("UPDATE academic_years SET is_active = 0");
        $this->db->run("UPDATE academic_years SET is_active = 1 WHERE id = ?", [$id]);
    }
}
