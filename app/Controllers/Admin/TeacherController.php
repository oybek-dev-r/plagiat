<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Models\User;
use App\Models\Teacher;
use App\Models\Role;
use App\Models\Department;
use App\Models\ActivityLog;

class TeacherController extends Controller
{
    private Teacher $teachers;
    private User $users;

    public function __construct()
    {
        parent::__construct();
        $this->teachers = new Teacher();
        $this->users    = new User();
    }

    public function index(): void
    {
        $this->view('admin.teachers', [
            'title'       => "O'qituvchilar",
            'departments' => (new Department())->allWithFaculty(),
        ]);
    }

    public function list(): void
    {
        $this->json(['data' => $this->teachers->allWithDetails()]);
    }

    public function store(): void
    {
        $this->verifyCsrf();
        $validator = $this->validate([
            'full_name' => 'required|min:3|max:200',
            'username'  => 'required|min:3|max:100',
            'password'  => 'required|min:5',
            'email'     => 'email',
        ], ['full_name' => 'F.I.O', 'username' => 'Login', 'password' => 'Parol']);

        if ($validator->fails()) {
            $this->json(['success' => false, 'message' => $validator->firstError()], 422);
        }
        if ($this->users->usernameExists($this->request->input('username'))) {
            $this->json(['success' => false, 'message' => 'Bu login band.'], 422);
        }

        $db = Database::instance();
        $db->beginTransaction();
        try {
            $roleId = (int) (new Role())->findBy('slug', 'teacher')['id'];
            $userId = $this->users->create([
                'role_id'   => $roleId,
                'full_name' => $this->request->input('full_name'),
                'username'  => $this->request->input('username'),
                'email'     => $this->request->input('email') ?: null,
                'phone'     => $this->request->input('phone') ?: null,
                'password'  => password_hash($this->request->input('password'), PASSWORD_BCRYPT),
                'status'    => 'active',
            ]);
            $this->teachers->create([
                'user_id'       => $userId,
                'department_id' => $this->request->input('department_id') ?: null,
            ]);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            $this->json(['success' => false, 'message' => 'Xatolik: ' . $e->getMessage()], 500);
        }

        ActivityLog::record('create', 'teachers', $this->request->input('full_name'));
        $this->json(['success' => true, 'message' => "O'qituvchi qo'shildi."]);
    }

    public function edit(int $id): void
    {
        $teacher = $this->teachers->findWithDetails($id);
        if (!$teacher) {
            $this->json(['success' => false, 'message' => 'Topilmadi'], 404);
        }
        $teacher['department_id'] = $this->teachers->find($id)['department_id'] ?? null;
        $this->json(['success' => true, 'data' => $teacher]);
    }

    public function update(int $id): void
    {
        $this->verifyCsrf();
        $teacher = $this->teachers->find($id);
        if (!$teacher) {
            $this->json(['success' => false, 'message' => 'Topilmadi'], 404);
        }
        $userId = (int) $teacher['user_id'];

        $validator = $this->validate([
            'full_name' => 'required|min:3|max:200',
            'username'  => 'required|min:3|max:100',
            'email'     => 'email',
        ], ['full_name' => 'F.I.O', 'username' => 'Login']);
        if ($validator->fails()) {
            $this->json(['success' => false, 'message' => $validator->firstError()], 422);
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
        $this->teachers->update($id, ['department_id' => $this->request->input('department_id') ?: null]);

        ActivityLog::record('update', 'teachers', $this->request->input('full_name'));
        $this->json(['success' => true, 'message' => 'Saqlandi.']);
    }

    public function destroy(int $id): void
    {
        $this->verifyCsrf();
        $teacher = $this->teachers->find($id);
        if (!$teacher) {
            $this->json(['success' => false, 'message' => 'Topilmadi'], 404);
        }
        // Deleting the user cascades to the teacher profile.
        $this->users->delete((int) $teacher['user_id']);
        ActivityLog::record('delete', 'teachers', "Teacher #{$id}");
        $this->json(['success' => true, 'message' => "O'chirildi."]);
    }
}
