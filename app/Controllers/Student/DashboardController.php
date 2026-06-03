<?php

namespace App\Controllers\Student;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Models\Student;

class DashboardController extends Controller
{
    public function index(): void
    {
        $student = (new Student())->findByUserId(Auth::id());
        if (!$student) {
            $this->view('student.no_profile', ['title' => 'Profil'], 'layouts.app');
            return;
        }
        $sid = (int) $student['id'];
        $groupId = (int) ($student['group_id'] ?? 0);
        $db = Database::instance();

        $assignmentCount = $groupId ? (int) $db->fetchColumn(
            "SELECT COUNT(*) FROM assignments a
             JOIN assignment_groups ag ON ag.assignment_id = a.id
             WHERE ag.group_id = ? AND a.status = 'active'",
            [$groupId]
        ) : 0;

        $stats = [
            'assignments' => $assignmentCount,
            'submitted'   => (int) $db->fetchColumn("SELECT COUNT(*) FROM submissions WHERE student_id = ?", [$sid]),
            'approved'    => (int) $db->fetchColumn("SELECT COUNT(*) FROM submissions WHERE student_id = ? AND status='approved'", [$sid]),
            'rejected'    => (int) $db->fetchColumn("SELECT COUNT(*) FROM submissions WHERE student_id = ? AND status IN ('rejected','rejected_auto')", [$sid]),
        ];

        $recent = $db->fetchAll(
            "SELECT s.*, a.title AS assignment_title, a.subject
             FROM submissions s JOIN assignments a ON a.id = s.assignment_id
             WHERE s.student_id = ? ORDER BY s.submitted_at DESC LIMIT 5",
            [$sid]
        );

        $this->view('student.dashboard', [
            'title'   => 'Talaba paneli',
            'stats'   => $stats,
            'recent'  => $recent,
            'student' => $student,
        ]);
    }
}
