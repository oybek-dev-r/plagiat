<?php

namespace App\Controllers\Student;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Response;
use App\Models\Student;
use App\Models\Assignment;
use App\Models\Submission;

class AssignmentController extends Controller
{
    private function student(): ?array
    {
        return (new Student())->findByUserId(Auth::id());
    }

    public function index(): void
    {
        $student = $this->student();
        $assignments = [];
        if ($student && $student['group_id']) {
            $assignments = (new Assignment())->forStudent((int) $student['id'], (int) $student['group_id']);
        }
        $this->view('student.assignments', [
            'title'       => 'Topshiriqlar',
            'assignments' => $assignments,
            'hasGroup'    => (bool) ($student['group_id'] ?? false),
        ]);
    }

    public function show(int $id): void
    {
        $student = $this->student();
        if (!$student) {
            Response::abort(403, 'Talaba profili topilmadi.');
        }
        $assignment = (new Assignment())->findWithTeacher($id);
        if (!$assignment) {
            Response::abort(404, 'Topshiriq topilmadi.');
        }
        // Verify the assignment belongs to the student's group
        $groupIds = (new Assignment())->groupIds($id);
        if (!in_array((int) $student['group_id'], $groupIds, true)) {
            Response::abort(403, 'Bu topshiriq sizning guruhingizga tegishli emas.');
        }

        $submission = (new Submission())->forStudentAssignment((int) $student['id'], $id);

        $this->view('student.assignment_show', [
            'title'      => $assignment['title'],
            'assignment' => $assignment,
            'submission' => $submission,
        ]);
    }
}
