<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Models\Role;
use App\Models\Permission;
use App\Models\ActivityLog;

class RoleController extends Controller
{
    private Role $roles;
    private Permission $permissions;

    public function __construct()
    {
        parent::__construct();
        $this->roles = new Role();
        $this->permissions = new Permission();
    }

    public function index(): void
    {
        $this->view('admin.roles', [
            'title'       => 'Rollar va ruxsatlar',
            'permissions' => $this->permissions->groupedByModule(),
        ]);
    }

    public function list(): void
    {
        $this->json(['data' => $this->roles->withPermissionCounts()]);
    }

    public function store(): void
    {
        $this->verifyCsrf();
        $v = $this->validate(['name' => 'required|min:3|max:100'], ['name' => 'Nomi']);
        if ($v->fails()) {
            $this->json(['success' => false, 'message' => $v->firstError()], 422);
        }
        $name = $this->request->input('name');
        $slug = $this->slugify($name);
        if ($this->roles->findBy('slug', $slug)) {
            $this->json(['success' => false, 'message' => 'Bunday rol mavjud.'], 422);
        }
        $id = $this->roles->create([
            'name' => $name, 'slug' => $slug,
            'description' => $this->request->input('description') ?: null, 'is_system' => 0,
        ]);
        $this->roles->syncPermissions($id, (array) $this->request->input('permissions', []));
        ActivityLog::record('create', 'roles', $name);
        $this->json(['success' => true, 'message' => "Rol qo'shildi."]);
    }

    public function edit(int $id): void
    {
        $role = $this->roles->find($id);
        if (!$role) {
            $this->json(['success' => false, 'message' => 'Topilmadi'], 404);
        }
        $role['permissions'] = $this->roles->permissionIds($id);
        $this->json(['success' => true, 'data' => $role]);
    }

    public function update(int $id): void
    {
        $this->verifyCsrf();
        $role = $this->roles->find($id);
        if (!$role) {
            $this->json(['success' => false, 'message' => 'Topilmadi'], 404);
        }
        $v = $this->validate(['name' => 'required|min:3|max:100'], ['name' => 'Nomi']);
        if ($v->fails()) {
            $this->json(['success' => false, 'message' => $v->firstError()], 422);
        }
        $data = [
            'name'        => $this->request->input('name'),
            'description' => $this->request->input('description') ?: null,
        ];
        // Do not allow changing the slug of system roles (admin/teacher/student).
        if (!$role['is_system']) {
            $data['slug'] = $this->slugify($this->request->input('name'));
        }
        $this->roles->update($id, $data);
        $this->roles->syncPermissions($id, (array) $this->request->input('permissions', []));
        ActivityLog::record('update', 'roles', $role['name']);
        $this->json(['success' => true, 'message' => 'Saqlandi.']);
    }

    public function destroy(int $id): void
    {
        $this->verifyCsrf();
        $role = $this->roles->find($id);
        if (!$role) {
            $this->json(['success' => false, 'message' => 'Topilmadi'], 404);
        }
        if ($role['is_system']) {
            $this->json(['success' => false, 'message' => "Tizim rolini o'chirib bo'lmaydi."], 422);
        }
        if ($this->roles->db()->fetchColumn("SELECT COUNT(*) FROM users WHERE role_id = ?", [$id]) > 0) {
            $this->json(['success' => false, 'message' => "Bu rolga biriktirilgan foydalanuvchilar bor."], 422);
        }
        $this->roles->delete($id);
        ActivityLog::record('delete', 'roles', $role['name']);
        $this->json(['success' => true, 'message' => "O'chirildi."]);
    }

    private function slugify(string $text): string
    {
        $text = strtolower(trim($text));
        $text = preg_replace('/[^a-z0-9]+/', '_', $text);
        return trim($text, '_');
    }
}
