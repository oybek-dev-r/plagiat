<?php

namespace App\Models;

use App\Core\Model;

class Submission extends Model
{
    protected string $table = 'submissions';
    protected array $fillable = [
        'assignment_id', 'student_id', 'file_path', 'file_name', 'file_type',
        'file_size', 'extracted_text', 'word_count', 'plagiarism_percent',
        'ai_usage_percent', 'status'
    ];

    /** Existing submission for a student on a given assignment (if any). */
    public function forStudentAssignment(int $studentId, int $assignmentId): ?array
    {
        return $this->db->fetch(
            "SELECT * FROM submissions WHERE student_id = ? AND assignment_id = ? LIMIT 1",
            [$studentId, $assignmentId]
        );
    }

    /** All submissions for the assignments owned by a teacher. */
    public function forTeacher(int $teacherId, array $filters = []): array
    {
        $sql =
            "SELECT s.*, a.title AS assignment_title, a.subject, a.max_score,
                    u.full_name AS student_name, g.name AS group_name,
                    gr.score AS grade_score
             FROM submissions s
             JOIN assignments a ON a.id = s.assignment_id
             JOIN students st ON st.id = s.student_id
             JOIN users u ON u.id = st.user_id
             LEFT JOIN `groups` g ON g.id = st.group_id
             LEFT JOIN grades gr ON gr.submission_id = s.id
             WHERE a.teacher_id = ?";
        $params = [$teacherId];

        if (!empty($filters['status'])) {
            $sql .= " AND s.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['assignment_id'])) {
            $sql .= " AND s.assignment_id = ?";
            $params[] = (int) $filters['assignment_id'];
        }
        $sql .= " ORDER BY s.submitted_at DESC";

        return $this->db->fetchAll($sql, $params);
    }

    public function findWithDetails(int $id): ?array
    {
        return $this->db->fetch(
            "SELECT s.*, a.title AS assignment_title, a.subject, a.max_score, a.teacher_id,
                    u.full_name AS student_name, u.email AS student_email,
                    g.name AS group_name
             FROM submissions s
             JOIN assignments a ON a.id = s.assignment_id
             JOIN students st ON st.id = s.student_id
             JOIN users u ON u.id = st.user_id
             LEFT JOIN `groups` g ON g.id = st.group_id
             WHERE s.id = ? LIMIT 1",
            [$id]
        );
    }

    public function forStudent(int $studentId): array
    {
        return $this->db->fetchAll(
            "SELECT s.*, a.title AS assignment_title, a.subject
             FROM submissions s
             JOIN assignments a ON a.id = s.assignment_id
             WHERE s.student_id = ?
             ORDER BY s.submitted_at DESC",
            [$studentId]
        );
    }

    /** Other students' extracted texts — corpus for plagiarism comparison. */
    public function corpusExcept(int $submissionId): array
    {
        return $this->db->fetchAll(
            "SELECT id, student_id, extracted_text
             FROM submissions
             WHERE id != ? AND extracted_text IS NOT NULL AND CHAR_LENGTH(extracted_text) > 50",
            [$submissionId]
        );
    }
}
