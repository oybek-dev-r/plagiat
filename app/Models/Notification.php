<?php

namespace App\Models;

use App\Core\Model;

class Notification extends Model
{
    protected string $table = 'notifications';
    protected array $fillable = ['user_id', 'type', 'title', 'message', 'link', 'is_read'];

    public function push(int $userId, string $title, string $message = '', string $link = '', string $type = 'info'): int
    {
        return $this->create([
            'user_id' => $userId,
            'type'    => $type,
            'title'   => $title,
            'message' => $message,
            'link'    => $link,
            'is_read' => 0,
        ]);
    }

    public function forUser(int $userId, int $limit = 15): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT {$limit}",
            [$userId]
        );
    }

    public function unreadCount(int $userId): int
    {
        return (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0",
            [$userId]
        );
    }

    public function markAllRead(int $userId): void
    {
        $this->db->run("UPDATE notifications SET is_read = 1 WHERE user_id = ?", [$userId]);
    }

    public function markRead(int $id, int $userId): void
    {
        $this->db->run("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?", [$id, $userId]);
    }
}
