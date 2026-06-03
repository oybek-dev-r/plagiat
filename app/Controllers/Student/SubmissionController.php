<?php

namespace App\Controllers\Student;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Response;
use App\Models\Student;
use App\Models\Assignment;
use App\Models\Submission;
use App\Models\PlagiarismResult;
use App\Models\AiDetectionResult;
use App\Services\FileUploader;
use App\Services\SubmissionProcessor;
use App\Models\ActivityLog;

class SubmissionController extends Controller
{
    private function student(): ?array
    {
        return (new Student())->findByUserId(Auth::id());
    }

    /** Handle file upload + full processing pipeline. */
    public function submit(int $assignmentId): void
    {
        $this->verifyCsrf();
        $student = $this->student();
        if (!$student) {
            $this->json(['success' => false, 'message' => 'Talaba profili topilmadi.'], 403);
        }

        $assignment = (new Assignment())->find($assignmentId);
        if (!$assignment) {
            $this->json(['success' => false, 'message' => 'Topshiriq topilmadi.'], 404);
        }

        // Group authorization
        $groupIds = (new Assignment())->groupIds($assignmentId);
        if (!in_array((int) $student['group_id'], $groupIds, true)) {
            $this->json(['success' => false, 'message' => 'Bu topshiriq sizga tegishli emas.'], 403);
        }

        // One submission per assignment
        $submissions = new Submission();
        if ($submissions->forStudentAssignment((int) $student['id'], $assignmentId)) {
            $this->json(['success' => false, 'message' => 'Siz bu topshiriqni allaqachon yuklagansiz.'], 422);
        }

        // Upload
        $file = $this->request->file('document');
        if (!$file) {
            $this->json(['success' => false, 'message' => 'Fayl tanlanmadi.'], 422);
        }
        $uploader = new FileUploader();
        $stored = $uploader->store($file, 'submissions');
        if (!$stored) {
            $this->json(['success' => false, 'message' => $uploader->firstError() ?? 'Yuklashda xatolik.'], 422);
        }

        // Create submission record
        $submissionId = $submissions->create([
            'assignment_id' => $assignmentId,
            'student_id'    => (int) $student['id'],
            'file_path'     => $stored['path'],
            'file_name'     => $stored['name'],
            'file_type'     => $stored['type'],
            'file_size'     => $stored['size'],
            'status'        => 'pending',
        ]);

        // Process: extract -> plagiarism -> AI -> decision
        try {
            $result = (new SubmissionProcessor())->process($submissionId, $stored['abs']);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'message' => 'Tahlil xatosi: ' . $e->getMessage()], 500);
        }

        ActivityLog::record('submit', 'submissions', "Assignment #{$assignmentId}");

        $statusText = $result['status'] === 'waiting_review'
            ? "Ish o'qituvchi tekshiruviga yuborildi."
            : "Ish avtomatik rad etildi (plagiat/AI chegaradan past).";

        $this->json([
            'success'    => true,
            'message'    => 'Fayl muvaffaqiyatli yuklandi va tahlil qilindi.',
            'result'     => $result,
            'status_text'=> $statusText,
            'redirect'   => '/student/submissions/' . $submissionId,
        ]);
    }

    public function index(): void
    {
        $student = $this->student();
        $items = $student ? (new Submission())->forStudent((int) $student['id']) : [];
        $this->view('student.submissions', [
            'title' => 'Mening ishlarim',
            'items' => $items,
        ]);
    }

    public function show(int $id): void
    {
        $student = $this->student();
        $submission = (new Submission())->findWithDetails($id);
        if (!$submission || !$student || (int) $submission['student_id'] !== (int) $student['id']) {
            Response::abort(404, 'Ish topilmadi.');
        }

        $this->view('student.submission_show', [
            'title'      => 'Ish natijasi',
            'submission' => $submission,
            'plagiarism' => (new PlagiarismResult())->forSubmission($id),
            'ai'         => (new AiDetectionResult())->forSubmission($id),
        ]);
    }

    public function download(int $id): void
    {
        $student = $this->student();
        $submission = (new Submission())->find($id);
        if (!$submission || !$student || (int) $submission['student_id'] !== (int) $student['id']) {
            Response::abort(404);
        }
        $this->sendFile($submission);
    }

    private function sendFile(array $submission): void
    {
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
}
