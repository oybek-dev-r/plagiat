<?php /** @var array $groups; @var array $universities */ ?>

<div class="page-header">
    <div>
        <h4 class="mb-0"><i class="bi bi-mortarboard me-2"></i>Talabalar</h4>
        <small class="text-muted">Tizim talabalarini boshqarish</small>
    </div>
    <button class="btn btn-primary" id="btnAdd"><i class="bi bi-plus-lg me-1"></i> Yangi talaba</button>
</div>

<div class="card">
    <div class="card-body">
        <div class="row g-2 mb-3">
            <div class="col-md-4">
                <select id="filterUniversity" class="form-select">
                    <option value="">Barcha universitetlar</option>
                    <?php foreach ($universities as $u): ?>
                        <option value="<?= e($u['name']) ?>"><?= e($u['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <table id="dt" class="table table-hover align-middle w-100">
            <thead>
                <tr>
                    <th>#</th><th>F.I.O</th><th>Login</th><th>Talaba ID</th>
                    <th>Universitet</th><th>Guruh</th><th>Telefon</th><th>Holat</th><th class="text-end">Amallar</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<div class="modal fade" id="crudModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="crudForm" action="/admin/students" method="POST">
                <input type="hidden" name="_method" value="POST">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Yangi talaba</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">F.I.O <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Login <span class="text-danger">*</span></label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Parol <small class="text-muted">(bo'sh = o'zgarmaydi)</small></label>
                            <input type="text" name="password" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Talaba ID raqami</label>
                            <input type="text" name="student_no" class="form-control" placeholder="STU-2025-001">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Guruh</label>
                            <select name="group_id" class="form-select">
                                <option value="">— Tanlanmagan —</option>
                                <?php foreach ($groups as $g): ?>
                                    <option value="<?= $g['id'] ?>"><?= e($g['name']) ?> — <?= e($g['department_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Telefon</label>
                            <input type="text" name="phone" class="form-control" placeholder="+998...">
                        </div>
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
    const statusBadge = (s) => {
        const map = { active: ['success','Faol'], inactive: ['secondary','Nofaol'], blocked: ['danger','Bloklangan'] };
        const [c, t] = map[s] || ['secondary', s];
        return `<span class="badge bg-${c}">${t}</span>`;
    };
    const crud = App.crud({
        resource: '/admin/students',
        table: '#dt', form: '#crudForm', modal: '#crudModal',
        addTitle: 'Yangi talaba', editTitle: 'Talabani tahrirlash',
        columns: [
            { data: 'id' },
            { data: 'full_name' },
            { data: 'username' },
            { data: 'student_no', render: d => d || '—' },
            { data: 'university_name', render: d => d || '—' },
            { data: 'group_name', render: d => d || '—' },
            { data: 'phone', render: d => d || '—' },
            { data: 'status', render: statusBadge },
            { data: 'id', orderable: false, className: 'text-end', render: id =>
                `<button class="btn btn-sm btn-outline-primary btn-edit" data-id="${id}"><i class="bi bi-pencil"></i></button>
                 <button class="btn btn-sm btn-outline-danger btn-delete ms-1" data-id="${id}"><i class="bi bi-trash"></i></button>` }
        ]
    });

    // University filter (exact match on the Universitet column, index 4)
    document.getElementById('filterUniversity').addEventListener('change', function () {
        const v = this.value;
        const term = v ? '^' + v.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '$' : '';
        crud.dt.column(4).search(term, true, false).draw();
    });
});
</script>
