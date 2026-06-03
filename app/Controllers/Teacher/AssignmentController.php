<?php

namespace App\Controllers\Teacher;

use App\Core\Controller;
use App\Core\Auth;
use App\Models\Teacher;
use App\Models\Assignment;
use App\Models\Group;
use App\Models\AcademicYear;
use App\Services\FileUploader;
use App\Models\ActivityLog;

class AssignmentController extends Controller
{
    private function teacherId(): ?int
    {
        $t = (new Teacher())->findByUserId(Auth::id());
        return $t ? (int) $t['id'] : null;
    }

    public function index(): void
    {
        $this->view('teacher.assignments', [
            'title'  => 'Topshiriqlar',
            'groups' => (new Group())->allWithDetails(),
        ]);
    }

    public function list(): void
    {
        $tid = $this->teacherId();
        $this->json(['data' => $tid ? (new Assignment())->forTeacher($tid) : []]);
    }

    public function store(): void
    {
        $this->verifyCsrf();
        $tid = $this->teacherId();
        if (!$tid) {
            $this->json(['success' => false, 'message' => "O'qituvchi profili topilmadi."], 403);
        }

        $v = $this->validate([
            'title'     => 'required|min:3|max:255',
            'subject'   => 'required|min:2|max:200',
            'max_score' => 'required|numeric',
        ], ['title' => 'Nomi', 'subject' => 'Fan', 'max_score' => 'Maksimal ball']);
        if ($v->fails()) {
            $this->json(['success' => false, 'message' => $v->firstError()], 422);
        }

        $groups = (array) $this->request->input('groups', []);
        if (empty($groups)) {
            $this->json(['success' => false, 'message' => 'Kamida bitta guruh tanlang.'], 422);
        }

        $attachment = $this->handleAttachment();

        $assignments = new Assignment();
        $activeYear = (new AcademicYear())->active();
        $id = $assignments->create([
            'teacher_id'       => $tid,
            'academic_year_id' => $activeYear['id'] ?? null,
            'title'            => $this->request->input('title'),
            'description'      => $this->request->input('description') ?: null,
            'subject'          => $this->request->input('subject'),
            'deadline'         => $this->request->input('deadline') ?: null,
            'max_score'        => (float) $this->request->input('max_score'),
            'attachment_path'  => $attachment['path'] ?? null,
            'attachment_name'  => $attachment['name'] ?? null,
            'status'           => 'active',
        ]);
        $assignments->syncGroups($id, array_map('intval', $groups));

        ActivityLog::record('create', 'assignments', $this->request->input('title'));
        $this->json(['success' => true, 'message' => "Topshiriq yaratildi."]);
    }

    public function edit(int $id): void
    {
        $assignment = $this->ownedOrFail($id);
        $assignment['groups'] = (new Assignment())->groupIds($id);
        $this->json(['success' => true, 'data' => $assignment]);
    }

    public function update(int $id): void
    {
        $this->verifyCsrf();
        $this->ownedOrFail($id);

        $v = $this->validate([
            'title'     => 'required|min:3|max:255',
            'subject'   => 'required|min:2|max:200',
            'max_score' => 'required|numeric',
        ], ['title' => 'Nomi', 'subject' => 'Fan', 'max_score' => 'Maksimal ball']);
        if ($v->fails()) {
            $this->json(['success' => false, 'message' => $v->firstError()], 422);
        }

        $assignments = new Assignment();
        $data = [
            'title'       => $this->request->input('title'),
            'description' => $this->request->input('description') ?: null,
            'subject'     => $this->request->input('subject'),
            'deadline'    => $this->request->input('deadline') ?: null,
            'max_score'   => (float) $this->request->input('max_score'),
            'status'      => $this->request->input('status') ?: 'active',
        ];
        $attachment = $this->handleAttachment();
        if ($attachment) {
            $data['attachment_path'] = $attachment['path'];
            $data['attachment_name'] = $attachment['name'];
        }
        $assignments->update($id, $data);

        $groups = (array) $this->request->input('groups', []);
        if (!empty($groups)) {
            $assignments->syncGroups($id, array_map('intval', $groups));
        }

        ActivityLog::record('update', 'assignments', $this->request->input('title'));
        $this->json(['success' => true, 'message' => 'Saqlandi.']);
    }

    public function destroy(int $id): void
    {
        $this->verifyCsrf();
        $this->ownedOrFail($id);
        (new Assignment())->delete($id);
        ActivityLog::record('delete', 'assignments', "#{$id}");
        $this->json(['success' => true, 'message' => "O'chirildi."]);
    }

    private function ownedOrFail(int $id): array
    {
        $assignment = (new Assignment())->find($id);
        if (!$assignment || (int) $assignment['teacher_id'] !== $this->teacherId()) {
            $this->json(['success' => false, 'message' => 'Topshiriq topilmadi yoki ruxsat yo\'q.'], 404);
        }
        return $assignment;
    }

    private function handleAttachment(): ?array
    {
        $file = $this->request->file('attachment');
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $uploader = new FileUploader();
        $stored = $uploader->store($file, 'assignments');
        return $stored ?: null;
    }
}
