<?php /** @var array $permissions  grouped by module */
$moduleLabels = [
    'users' => 'Foydalanuvchilar', 'structure' => 'Tashkiliy tuzilma', 'roles' => 'Rollar',
    'assignments' => 'Topshiriqlar', 'submissions' => 'Ishlar', 'reports' => 'Hisobotlar', 'general' => 'Umumiy',
];
?>

<div class="page-header">
    <div>
        <h4 class="mb-0"><i class="bi bi-shield-lock me-2"></i>Rollar va ruxsatlar</h4>
        <small class="text-muted">RBAC — rollarni va ularning ruxsatlarini boshqarish</small>
    </div>
    <button class="btn btn-primary" id="btnAdd"><i class="bi bi-plus-lg me-1"></i> Yangi rol</button>
</div>

<div class="card">
    <div class="card-body">
        <table id="dt" class="table table-hover align-middle w-100">
            <thead><tr>
                <th>#</th><th>Nomi</th><th>Slug</th><th>Tavsif</th>
                <th>Ruxsatlar</th><th>Foydalanuvchilar</th><th>Tur</th><th class="text-end">Amallar</th>
            </tr></thead>
        </table>
    </div>
</div>

<div class="modal fade" id="crudModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form id="crudForm" action="/admin/roles" method="POST">
                <input type="hidden" name="_method" value="POST">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Yangi rol</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label class="form-label">Rol nomi <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label">Tavsif</label>
                            <input type="text" name="description" class="form-control">
                        </div>
                    </div>
                    <label class="form-label fw-semibold">Ruxsatlar</label>
                    <div class="row g-3">
                        <?php foreach ($permissions as $module => $perms): ?>
                        <div class="col-md-6">
                            <div class="border rounded p-2 h-100">
                                <div class="fw-semibold small text-uppercase text-muted mb-2">
                                    <?= e($moduleLabels[$module] ?? $module) ?>
                                </div>
                                <?php foreach ($perms as $p): ?>
                                <div class="form-check">
                                    <input class="form-check-input perm-check" type="checkbox"
                                           name="permissions[]" value="<?= $p['id'] ?>" id="perm<?= $p['id'] ?>">
                                    <label class="form-check-label small" for="perm<?= $p['id'] ?>"><?= e($p['name']) ?></label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Bekor qilish</button>
                    <button type="submit" class="btn btn-primary">Saqlash</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    App.crud({
        resource: '/admin/roles',
        table: '#dt', form: '#crudForm', modal: '#crudModal',
        addTitle: 'Yangi rol', editTitle: 'Rolni tahrirlash',
        onEditFill: (d, form) => {
            form.querySelector('[name=name]').value = d.name || '';
            form.querySelector('[name=description]').value = d.description || '';
            form.querySelectorAll('.perm-check').forEach(c => {
                c.checked = (d.permissions || []).map(String).includes(c.value);
            });
        },
        columns: [
            { data: 'id' },
            { data: 'name' },
            { data: 'slug' },
            { data: 'description', render: d => d || '—' },
            { data: 'permission_count', render: c => `<span class="badge bg-primary">${c}</span>` },
            { data: 'user_count', render: c => `<span class="badge bg-secondary">${c}</span>` },
            { data: 'is_system', render: v => v == 1
                ? '<span class="badge bg-dark">Tizim</span>'
                : '<span class="badge bg-light text-dark border">Maxsus</span>' },
            { data: null, orderable: false, className: 'text-end', render: (row) => {
                const sys = row.is_system == 1;
                return `<button class="btn btn-sm btn-outline-primary btn-edit" data-id="${row.id}"><i class="bi bi-pencil"></i></button>
                 <button class="btn btn-sm btn-outline-danger btn-delete ms-1" data-id="${row.id}" ${sys ? 'disabled' : ''}><i class="bi bi-trash"></i></button>`;
            } }
        ]
    });
});
</script>
