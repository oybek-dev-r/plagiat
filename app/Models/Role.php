<?php

namespace App\Models;

use App\Core\Model;

class Role extends Model
{
    protected string $table = 'roles';
    protected array $fillable = ['name', 'slug', 'description', 'is_system'];

    public function withPermissionCounts(): array
    {
        return $this->db->fetchAll(
            "SELECT r.*,
                    (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id) AS permission_count,
                    (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id) AS user_count
             FROM roles r ORDER BY r.id ASC"
        );
    }

    public function permissionIds(int $roleId): array
    {
        $rows = $this->db->fetchAll(
            "SELECT permission_id FROM role_permissions WHERE role_id = ?",
            [$roleId]
        );
        return array_map('intval', array_column($rows, 'permission_id'));
    }

    public function syncPermissions(int $roleId, array $permissionIds): void
    {
        $this->db->run("DELETE FROM role_permissions WHERE role_id = ?", [$roleId]);
        $stmt = $this->db->pdo()->prepare(
            "INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)"
        );
        foreach (array_unique($permissionIds) as $pid) {
            $stmt->execute([$roleId, (int) $pid]);
        }
    }
}
