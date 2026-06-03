<?php

namespace App\Models;

use App\Core\Model;

class Permission extends Model
{
    protected string $table = 'permissions';
    protected array $fillable = ['name', 'slug', 'module'];

    /** Returns permissions grouped by module. */
    public function groupedByModule(): array
    {
        $rows = $this->db->fetchAll("SELECT * FROM permissions ORDER BY module, id");
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row['module']][] = $row;
        }
        return $grouped;
    }
}
