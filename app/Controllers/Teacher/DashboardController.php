<?php

namespace App\Controllers\Teacher;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Models\Teacher;

class DashboardController extends Controller
{
    public function index(): void
    {
        $teacher = (new Teacher())->findByUserId(Auth::id());
        if (!$teacher) {
            $this->view('teacher.no_profile', ['title' => 'Profil']);
            return;
        }
        $tid = (int) $teacher['id'];
        $db = Database::instance();

        $stats = [
            'assignments' => (int) $db->fetchColumn("SELECT COUNT(*) FROM assignments WHERE teacher_id = ?", [$tid]),
            'received'    => (int) $db->fetchColumn(
                "SELECT COUNT(*) FROM submissions s JOIN assignments a ON a.id = s.assignment_id WHERE a.teacher_id = ?", [$tid]),
            'graded'      => (int) $db->fetchColumn(
                "SELECT COUNT(*) FROM submissions s JOIN assignments a ON a.id = s.assignment_id
                 WHERE a.teacher_id = ? AND s.status IN ('approved','rejected')", [$tid]),
            'pending'     => (int) $db->fetchColumn(
                "SELECT COUNT(*) FROM submissions s JOIN assignments a ON a.id = s.assignment_id
                 WHERE a.teacher_id = ? AND s.status IN ('waiting_review','under_review')", [$tid]),
        ];

        $pending = $db->fetchAll(
            "SELECT s.*, a.title AS assignment_title, u.full_name AS student_name
             FROM submissions s
             JOIN assignments a ON a.id = s.assignment_id
             JOIN students st ON st.id = s.student_id
             JOIN users u ON u.id = st.user_id
             WHERE a.teacher_id = ? AND s.status IN ('waiting_review','under_review')
             ORDER BY s.submitted_at DESC LIMIT 8",
            [$tid]
        );

        $this->view('teacher.dashboard', [
            'title'   => "O'qituvchi paneli",
            'stats'   => $stats,
            'pending' => $pending,
        ]);
    }
}
