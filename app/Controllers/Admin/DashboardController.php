<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Models\ActivityLog;

class DashboardController extends Controller
{
    private Database $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = Database::instance();
    }

    public function index(): void
    {
        $stats = [
            'universities' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM universities"),
            'students'  => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM students"),
            'teachers'  => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM teachers"),
            'groups'    => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM `groups`"),
            'assignments' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM assignments"),
            'submissions' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM submissions"),
            'approved'  => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM submissions WHERE status = 'approved'"),
            'rejected'  => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM submissions WHERE status IN ('rejected','rejected_auto')"),
            'pending'   => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM submissions WHERE status IN ('waiting_review','under_review','pending','processing')"),
        ];

        $this->view('admin.dashboard', [
            'title' => 'Boshqaruv paneli',
            'stats' => $stats,
        ]);
    }

    /** JSON data for dashboard charts. */
    public function charts(): void
    {
        // Submissions per month (last 12 months)
        $monthly = $this->db->fetchAll(
            "SELECT DATE_FORMAT(submitted_at, '%Y-%m') AS ym, COUNT(*) AS cnt
             FROM submissions
             WHERE submitted_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
             GROUP BY ym ORDER BY ym"
        );

        // Assignments per faculty (via teacher department -> faculty)
        $byFaculty = $this->db->fetchAll(
            "SELECT f.name AS faculty, COUNT(a.id) AS cnt
             FROM assignments a
             JOIN teachers t ON t.id = a.teacher_id
             LEFT JOIN departments d ON d.id = t.department_id
             LEFT JOIN faculties f ON f.id = d.faculty_id
             GROUP BY f.id, f.name
             ORDER BY cnt DESC"
        );

        // Submission status distribution
        $byStatus = $this->db->fetchAll(
            "SELECT status, COUNT(*) AS cnt FROM submissions GROUP BY status"
        );

        // Per-university: submissions total + approved (students -> groups -> universities)
        $byUniversity = $this->db->fetchAll(
            "SELECT un.name AS university,
                    COUNT(s.id) AS total,
                    SUM(s.status = 'approved') AS approved
             FROM universities un
             LEFT JOIN `groups` g ON g.university_id = un.id
             LEFT JOIN students st ON st.group_id = g.id
             LEFT JOIN submissions s ON s.student_id = st.id
             GROUP BY un.id, un.name
             ORDER BY un.name"
        );

        $this->json([
            'monthly'      => $monthly,
            'byFaculty'    => $byFaculty,
            'byStatus'     => $byStatus,
            'byUniversity' => $byUniversity,
        ]);
    }

    public function logs(): void
    {
        $logs = (new ActivityLog())->recent(150);
        $this->view('admin.logs', [
            'title' => 'Audit log',
            'logs'  => $logs,
        ]);
    }
}
