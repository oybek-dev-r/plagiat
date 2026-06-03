<div class="page-header">
    <div>
        <h4 class="mb-0"><i class="bi bi-bank me-2"></i>Universitetlar</h4>
        <small class="text-muted">Universitetlarni boshqarish</small>
    </div>
    <button class="btn btn-primary" id="btnAdd"><i class="bi bi-plus-lg me-1"></i> Yangi universitet</button>
</div>

<div class="card">
    <div class="card-body">
        <table id="dt" class="table table-hover align-middle w-100">
            <thead><tr>
                <th>#</th><th>Nomi</th><th>Kodi</th><th>Manzil</th>
                <th>Guruhlar</th><th>Talabalar</th><th class="text-end">Amallar</th>
            </tr></thead>
        </table>
    </div>
</div>

<div class="modal fade" id="crudModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="crudForm" action="/admin/universities" method="POST">
                <input type="hidden" name="_method" value="POST">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Yangi universitet</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nomi <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Kodi</label>
                            <input type="text" name="code" class="form-control" placeholder="TDPU">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Manzil</label>
                            <input type="text" name="address" class="form-control">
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
    App.crud({
        resource: '/admin/universities',
        table: '#dt', form: '#crudForm', modal: '#crudModal',
        addTitle: 'Yangi universitet', editTitle: 'Universitetni tahrirlash',
        columns: [
            { data: 'id' },
            { data: 'name' },
            { data: 'code', render: d => d || '—' },
            { data: 'address', render: d => d || '—' },
            { data: 'group_count', render: c => `<span class="badge bg-secondary">${c}</span>` },
            { data: 'student_count', render: c => `<span class="badge bg-info">${c}</span>` },
            { data: 'id', orderable: false, className: 'text-end', render: id =>
                `<button class="btn btn-sm btn-outline-primary btn-edit" data-id="${id}"><i class="bi bi-pencil"></i></button>
                 <button class="btn btn-sm btn-outline-danger btn-delete ms-1" data-id="${id}"><i class="bi bi-trash"></i></button>` }
        ]
    });
});
</script>
