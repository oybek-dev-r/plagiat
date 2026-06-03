<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Models\Notification;

class NotificationController extends Controller
{
    private Notification $notifications;

    public function __construct()
    {
        parent::__construct();
        $this->notifications = new Notification();
    }

    public function list(): void
    {
        $userId = Auth::id();
        $this->json([
            'success' => true,
            'unread'  => $this->notifications->unreadCount($userId),
            'items'   => $this->notifications->forUser($userId),
        ]);
    }

    public function readAll(): void
    {
        $this->verifyCsrf();
        $this->notifications->markAllRead(Auth::id());
        $this->json(['success' => true]);
    }

    public function read(int $id): void
    {
        $this->verifyCsrf();
        $this->notifications->markRead($id, Auth::id());
        $this->json(['success' => true]);
    }
}
