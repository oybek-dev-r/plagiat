<?php /** @var array $universities; @var array $faculties; @var array $departments; @var array $academic_years */ ?>

<div class="page-header">
    <div>
        <h4 class="mb-0"><i class="bi bi-people me-2"></i>Guruhlar</h4>
        <small class="text-muted">Guruhlarni boshqarish</small>
    </div>
    <button class="btn btn-primary" id="btnAdd"><i class="bi bi-plus-lg me-1"></i> Yangi guruh</button>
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
            <thead><tr>
                <th>#</th><th>Nomi</th><th>Universitet</th><th>Fakultet</th><th>Kafedra</th>
                <th>O'quv yili</th><th>Talabalar</th><th class="text-end">Amallar</th>
            </tr></thead>
        </table>
    </div>
</div>

<div class="modal fade" id="crudModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="crudForm" action="/admin/groups" method="POST">
                <input type="hidden" name="_method" value="POST">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Yangi guruh</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label class="form-label">Guruh nomi <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="DI-21-01" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">Universitet <span class="text-danger">*</span></label>
                            <select name="university_id" class="form-select" required>
                                <option value="">— Tanlang —</option>
                                <?php foreach ($universities as $u): ?>
                                    <option value="<?= $u['id'] ?>"><?= e($u['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Fakultet <span class="text-danger">*</span></label>
                            <select name="faculty_id" class="form-select" required>
                                <option value="">— Tanlang —</option>
                                <?php foreach ($faculties as $f): ?>
                                    <option value="<?= $f['id'] ?>"><?= e($f['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kafedra <span class="text-danger">*</span></label>
                            <select name="department_id" class="form-select" required>
                                <option value="">— Tanlang —</option>
                                <?php foreach ($departments as $d): ?>
                                    <option value="<?= $d['id'] ?>" data-faculty="<?= $d['faculty_id'] ?>"><?= e($d['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">O'quv yili <span class="text-danger">*</span></label>
                            <select name="academic_year_id" class="form-select" required>
                                <option value="">— Tanlang —</option>
                                <?php foreach ($academic_years as $ay): ?>
                                    <option value="<?= $ay['id'] ?>"><?= e($ay['name']) ?></option>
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
    const crud = App.crud({
        resource: '/admin/groups',
        table: '#dt', form: '#crudForm', modal: '#crudModal',
        addTitle: 'Yangi guruh', editTitle: 'Guruhni tahrirlash',
        columns: [
            { data: 'id' },
            { data: 'name' },
            { data: 'university_name' },
            { data: 'faculty_name' },
            { data: 'department_name' },
            { data: 'academic_year_name' },
            { data: 'student_count', render: c => `<span class="badge bg-info">${c}</span>` },
            { data: 'id', orderable: false, className: 'text-end', render: id =>
                `<button class="btn btn-sm btn-outline-primary btn-edit" data-id="${id}"><i class="bi bi-pencil"></i></button>
                 <button class="btn btn-sm btn-outline-danger btn-delete ms-1" data-id="${id}"><i class="bi bi-trash"></i></button>` }
        ]
    });

    // University filter (exact match on the Universitet column, index 2)
    document.getElementById('filterUniversity').addEventListener('change', function () {
        const v = this.value;
        const term = v ? '^' + v.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '$' : '';
        crud.dt.column(2).search(term, true, false).draw();
    });
});
</script>
