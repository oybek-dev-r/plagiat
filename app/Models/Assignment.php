<?php

namespace App\Models;

use App\Core\Model;

class Assignment extends Model
{
    protected string $table = 'assignments';
    protected array $fillable = [
        'teacher_id', 'academic_year_id', 'title', 'description', 'subject',
        'deadline', 'max_score', 'attachment_path', 'attachment_name', 'status'
    ];

    public function forTeacher(int $teacherId): array
    {
        return $this->db->fetchAll(
            "SELECT a.*,
                    (SELECT COUNT(*) FROM submissions s WHERE s.assignment_id = a.id) AS submission_count
             FROM assignments a
             WHERE a.teacher_id = ?
             ORDER BY a.created_at DESC",
            [$teacherId]
        );
    }

    public function findWithTeacher(int $id): ?array
    {
        return $this->db->fetch(
            "SELECT a.*, u.full_name AS teacher_name
             FROM assignments a
             JOIN teachers t ON t.id = a.teacher_id
             JOIN users u ON u.id = t.user_id
             WHERE a.id = ? LIMIT 1",
            [$id]
        );
    }

    /** Assignments visible to a student (via their group), with submission state. */
    public function forStudent(int $studentId, int $groupId): array
    {
        return $this->db->fetchAll(
            "SELECT a.*, u.full_name AS teacher_name,
                    s.id AS submission_id, s.status AS submission_status,
                    s.plagiarism_percent, s.ai_usage_percent
             FROM assignments a
             JOIN assignment_groups ag ON ag.assignment_id = a.id
             JOIN teachers t ON t.id = a.teacher_id
             JOIN users u ON u.id = t.user_id
             LEFT JOIN submissions s ON s.assignment_id = a.id AND s.student_id = ?
             WHERE ag.group_id = ? AND a.status = 'active'
             ORDER BY a.deadline IS NULL, a.deadline ASC, a.created_at DESC",
            [$studentId, $groupId]
        );
    }

    // ---- assignment_groups helpers ----
    public function groupIds(int $assignmentId): array
    {
        $rows = $this->db->fetchAll(
            "SELECT group_id FROM assignment_groups WHERE assignment_id = ?",
            [$assignmentId]
        );
        return array_map('intval', array_column($rows, 'group_id'));
    }

    public function syncGroups(int $assignmentId, array $groupIds): void
    {
        $this->db->run("DELETE FROM assignment_groups WHERE assignment_id = ?", [$assignmentId]);
        $stmt = $this->db->pdo()->prepare(
            "INSERT INTO assignment_groups (assignment_id, group_id) VALUES (?, ?)"
        );
        foreach (array_unique($groupIds) as $gid) {
            $stmt->execute([$assignmentId, (int) $gid]);
        }
    }
}
