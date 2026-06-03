<?php

namespace App\Models;

use App\Core\Model;
use App\Core\Auth;
use App\Core\Request;

class ActivityLog extends Model
{
    protected string $table = 'activity_logs';
    protected array $fillable = [
        'user_id', 'action', 'module', 'description', 'ip_address', 'user_agent'
    ];

    /** Record an audit entry for the current user. */
    public static function record(string $action, string $module, string $description = ''): void
    {
        try {
            $req = new Request();
            (new self())->create([
                'user_id'     => Auth::id(),
                'action'      => $action,
                'module'      => $module,
                'description' => $description,
                'ip_address'  => $req->ip(),
                'user_agent'  => mb_substr($req->userAgent(), 0, 255),
            ]);
        } catch (\Throwable $e) {
            // Logging must never break the request flow.
            error_log('ActivityLog failed: ' . $e->getMessage());
        }
    }

    public function recent(int $limit = 100): array
    {
        return $this->db->fetchAll(
            "SELECT l.*, u.full_name AS user_name
             FROM activity_logs l
             LEFT JOIN users u ON u.id = l.user_id
             ORDER BY l.created_at DESC
             LIMIT {$limit}"
        );
    }
}
