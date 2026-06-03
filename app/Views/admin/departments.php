<?php /** @var array $faculties */ ?>

<div class="page-header">
    <div>
        <h4 class="mb-0"><i class="bi bi-diagram-3 me-2"></i>Kafedralar</h4>
        <small class="text-muted">Kafedralarni boshqarish</small>
    </div>
    <button class="btn btn-primary" id="btnAdd"><i class="bi bi-plus-lg me-1"></i> Yangi kafedra</button>
</div>

<div class="card">
    <div class="card-body">
        <table id="dt" class="table table-hover align-middle w-100">
            <thead><tr><th>#</th><th>Nomi</th><th>Kodi</th><th>Fakultet</th><th class="text-end">Amallar</th></tr></thead>
        </table>
    </div>
</div>

<div class="modal fade" id="crudModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="crudForm" action="/admin/departments" method="POST">
                <input type="hidden" name="_method" value="POST">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Yangi kafedra</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Fakultet <span class="text-danger">*</span></label>
                        <select name="faculty_id" class="form-select" required>
                            <option value="">— Tanlang —</option>
                            <?php foreach ($faculties as $f): ?>
                                <option value="<?= $f['id'] ?>"><?= e($f['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nomi <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Kodi</label>
                        <input type="text" name="code" class="form-control">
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
        resource: '/admin/departments',
        table: '#dt', form: '#crudForm', modal: '#crudModal',
        addTitle: 'Yangi kafedra', editTitle: 'Kafedrani tahrirlash',
        columns: [
            { data: 'id' },
            { data: 'name' },
            { data: 'code', render: d => d || '—' },
            { data: 'faculty_name' },
            { data: 'id', orderable: false, className: 'text-end', render: id =>
                `<button class="btn btn-sm btn-outline-primary btn-edit" data-id="${id}"><i class="bi bi-pencil"></i></button>
                 <button class="btn btn-sm btn-outline-danger btn-delete ms-1" data-id="${id}"><i class="bi bi-trash"></i></button>` }
        ]
    });
});
</script>
