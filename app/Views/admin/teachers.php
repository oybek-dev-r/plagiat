<?php /** @var array $departments */ ?>

<div class="page-header">
    <div>
        <h4 class="mb-0"><i class="bi bi-person-video3 me-2"></i>O'qituvchilar</h4>
        <small class="text-muted">Tizim o'qituvchilarini boshqarish</small>
    </div>
    <button class="btn btn-primary" id="btnAdd"><i class="bi bi-plus-lg me-1"></i> Yangi o'qituvchi</button>
</div>

<div class="card">
    <div class="card-body">
        <table id="dt" class="table table-hover align-middle w-100">
            <thead>
                <tr>
                    <th>#</th><th>F.I.O</th><th>Login</th><th>Email</th>
                    <th>Telefon</th><th>Kafedra</th><th>Holat</th><th class="text-end">Amallar</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="crudModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="crudForm" action="/admin/teachers" method="POST">
                <input type="hidden" name="_method" value="POST">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Yangi o'qituvchi</h5>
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
                            <label class="form-label">Parol <small class="text-muted">(tahrirda — bo'sh = o'zgarmaydi)</small></label>
                            <input type="text" name="password" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Telefon</label>
                            <input type="text" name="phone" class="form-control" placeholder="+998...">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Kafedra</label>
                            <select name="department_id" class="form-select">
                                <option value="">— Tanlanmagan —</option>
                                <?php foreach ($departments as $d): ?>
                                    <option value="<?= $d['id'] ?>"><?= e($d['name']) ?> (<?= e($d['faculty_name']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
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
    App.crud({
        resource: '/admin/teachers',
        table: '#dt', form: '#crudForm', modal: '#crudModal',
        addTitle: "Yangi o'qituvchi", editTitle: "O'qituvchini tahrirlash",
        columns: [
            { data: 'id' },
            { data: 'full_name' },
            { data: 'username' },
            { data: 'email', render: d => d || '—' },
            { data: 'phone', render: d => d || '—' },
            { data: 'department_name', render: d => d || '—' },
            { data: 'status', render: statusBadge },
            { data: 'id', orderable: false, className: 'text-end', render: id =>
                `<button class="btn btn-sm btn-outline-primary btn-edit" data-id="${id}"><i class="bi bi-pencil"></i></button>
                 <button class="btn btn-sm btn-outline-danger btn-delete ms-1" data-id="${id}"><i class="bi bi-trash"></i></button>` }
        ]
    });
});
</script>
