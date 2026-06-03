<?php

namespace App\Controllers\Teacher;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Response;
use App\Models\Teacher;
use App\Models\Submission;
use App\Models\Assignment;
use App\Models\PlagiarismResult;
use App\Models\AiDetectionResult;
use App\Models\Grade;
use App\Models\Notification;
use App\Models\ActivityLog;
use App\Core\Database;

class SubmissionController extends Controller
{
    private function teacherId(): ?int
    {
        $t = (new Teacher())->findByUserId(Auth::id());
        return $t ? (int) $t['id'] : null;
    }

    public function index(): void
    {
        $tid = $this->teacherId();
        $this->view('teacher.submissions', [
            'title'       => 'Kelgan ishlar',
            'assignments' => $tid ? (new Assignment())->forTeacher($tid) : [],
        ]);
    }

    public function list(): void
    {
        $tid = $this->teacherId();
        if (!$tid) {
            $this->json(['data' => []]);
        }
        $filters = [
            'status'        => $this->request->input('status'),
            'assignment_id' => $this->request->input('assignment_id'),
        ];
        $this->json(['data' => (new Submission())->forTeacher($tid, $filters)]);
    }

    public function show(int $id): void
    {
        $submission = $this->ownedSubmission($id);

        // Mark as under review when teacher opens a pending one
        if ($submission['status'] === 'waiting_review') {
            (new Submission())->update($id, ['status' => 'under_review']);
            $submission['status'] = 'under_review';
        }

        $this->view('teacher.submission_show', [
            'title'      => 'Ishni ko\'rib chiqish',
            'submission' => $submission,
            'plagiarism' => (new PlagiarismResult())->forSubmission($id),
            'ai'         => (new AiDetectionResult())->forSubmission($id),
            'grade'      => (new Grade())->forSubmission($id),
        ]);
    }

    public function grade(int $id): void
    {
        $this->verifyCsrf();
        $submission = $this->ownedSubmission($id);

        $v = $this->validate([
            'status' => 'required|in:approved,rejected',
            'score'  => 'numeric',
        ], ['status' => 'Status', 'score' => 'Ball']);
        if ($v->fails()) {
            $this->json(['success' => false, 'message' => $v->firstError()], 422);
        }

        $status  = $this->request->input('status');
        $score   = (float) $this->request->input('score', 0);
        $comment = $this->request->input('comment') ?: null;
        $tid     = $this->teacherId();

        $db = Database::instance();
        $db->beginTransaction();
        try {
            (new Grade())->upsert($id, [
                'teacher_id' => $tid,
                'score'      => $score,
                'max_score'  => (float) $submission['max_score'],
                'comment'    => $comment,
                'status'     => $status,
            ]);
            (new Submission())->update($id, ['status' => $status]);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            $this->json(['success' => false, 'message' => 'Xatolik: ' . $e->getMessage()], 500);
        }

        // Notify student
        $studentUserId = $db->fetchColumn(
            "SELECT u.id FROM submissions s
             JOIN students st ON st.id = s.student_id
             JOIN users u ON u.id = st.user_id WHERE s.id = ?",
            [$id]
        );
        if ($studentUserId) {
            $title = $status === 'approved' ? 'Ishingiz tasdiqlandi' : 'Ishingiz rad etildi';
            (new Notification())->push(
                (int) $studentUserId, $title,
                sprintf('%s — ball: %s', $submission['assignment_title'], number_format($score, 1)),
                '/student/submissions/' . $id,
                $status === 'approved' ? 'success' : 'danger'
            );
        }

        ActivityLog::record('grade', 'submissions', "#{$id} -> {$status}");
        $this->json(['success' => true, 'message' => 'Baholandi.']);
    }

    public function download(int $id): void
    {
        $submission = $this->ownedSubmission($id);
        $abs = BASE_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $submission['file_path']);
        if (!is_file($abs)) {
            Response::abort(404, 'Fayl mavjud emas.');
        }
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($submission['file_name']) . '"');
        header('Content-Length: ' . filesize($abs));
        readfile($abs);
        exit;
    }

    /** Fetch a submission and ensure it belongs to one of the teacher's assignments. */
    private function ownedSubmission(int $id): array
    {
        $submission = (new Submission())->findWithDetails($id);
        if (!$submission || (int) $submission['teacher_id'] !== $this->teacherId()) {
            Response::abort(404, 'Ish topilmadi yoki ruxsat yo\'q.');
        }
        return $submission;
    }
}
