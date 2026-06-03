<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Models\User;
use App\Models\Student;
use App\Models\Role;
use App\Models\Group;
use App\Models\University;
use App\Models\ActivityLog;

class StudentController extends Controller
{
    private Student $students;
    private User $users;

    public function __construct()
    {
        parent::__construct();
        $this->students = new Student();
        $this->users    = new User();
    }

    public function index(): void
    {
        $this->view('admin.students', [
            'title'        => 'Talabalar',
            'groups'       => (new Group())->allWithDetails(),
            'universities' => (new University())->all('name', 'ASC'),
        ]);
    }

    public function list(): void
    {
        $this->json(['data' => $this->students->allWithDetails()]);
    }

    public function store(): void
    {
        $this->verifyCsrf();
        $v = $this->validate([
            'full_name' => 'required|min:3|max:200',
            'username'  => 'required|min:3|max:100',
            'password'  => 'required|min:5',
            'email'     => 'email',
        ], ['full_name' => 'F.I.O', 'username' => 'Login', 'password' => 'Parol']);
        if ($v->fails()) {
            $this->json(['success' => false, 'message' => $v->firstError()], 422);
        }
        if ($this->users->usernameExists($this->request->input('username'))) {
            $this->json(['success' => false, 'message' => 'Bu login band.'], 422);
        }

        $db = Database::instance();
        $db->beginTransaction();
        try {
            $roleId = (int) (new Role())->findBy('slug', 'student')['id'];
            $userId = $this->users->create([
                'role_id'   => $roleId,
                'full_name' => $this->request->input('full_name'),
                'username'  => $this->request->input('username'),
                'email'     => $this->request->input('email') ?: null,
                'phone'     => $this->request->input('phone') ?: null,
                'password'  => password_hash($this->request->input('password'), PASSWORD_BCRYPT),
                'status'    => 'active',
            ]);
            $this->students->create([
                'user_id'    => $userId,
                'group_id'   => $this->request->input('group_id') ?: null,
                'student_no' => $this->request->input('student_no') ?: null,
            ]);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            $this->json(['success' => false, 'message' => 'Xatolik: ' . $e->getMessage()], 500);
        }

        ActivityLog::record('create', 'students', $this->request->input('full_name'));
        $this->json(['success' => true, 'message' => "Talaba qo'shildi."]);
    }

    public function edit(int $id): void
    {
        $student = $this->students->findWithDetails($id);
        if (!$student) {
            $this->json(['success' => false, 'message' => 'Topilmadi'], 404);
        }
        $student['group_id'] = $this->students->find($id)['group_id'] ?? null;
        $this->json(['success' => true, 'data' => $student]);
    }

    public function update(int $id): void
    {
        $this->verifyCsrf();
        $student = $this->students->find($id);
        if (!$student) {
            $this->json(['success' => false, 'message' => 'Topilmadi'], 404);
        }
        $userId = (int) $student['user_id'];

        $v = $this->validate([
            'full_name' => 'required|min:3|max:200',
            'username'  => 'required|min:3|max:100',
            'email'     => 'email',
        ], ['full_name' => 'F.I.O', 'username' => 'Login']);
        if ($v->fails()) {
            $this->json(['success' => false, 'message' => $v->firstError()], 422);
        }
        if ($this->users->usernameExists($this->request->input('username'), $userId)) {
            $this->json(['success' => false, 'message' => 'Bu login band.'], 422);
        }

        $userData = [
            'full_name' => $this->request->input('full_name'),
            'username'  => $this->request->input('username'),
            'email'     => $this->request->input('email') ?: null,
            'phone'     => $this->request->input('phone') ?: null,
        ];
        if ($this->request->input('password')) {
            $userData['password'] = password_hash($this->request->input('password'), PASSWORD_BCRYPT);
        }
        $this->users->update($userId, $userData);
        $this->students->update($id, [
            'group_id'   => $this->request->input('group_id') ?: null,
            'student_no' => $this->request->input('student_no') ?: null,
        ]);

        ActivityLog::record('update', 'students', $this->request->input('full_name'));
        $this->json(['success' => true, 'message' => 'Saqlandi.']);
    }

    public function destroy(int $id): void
    {
        $this->verifyCsrf();
        $student = $this->students->find($id);
        if (!$student) {
            $this->json(['success' => false, 'message' => 'Topilmadi'], 404);
        }
        $this->users->delete((int) $student['user_id']);
        ActivityLog::record('delete', 'students', "Student #{$id}");
        $this->json(['success' => true, 'message' => "O'chirildi."]);
    }
}
