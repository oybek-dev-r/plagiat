<div class="page-header">
    <div>
        <h4 class="mb-0"><i class="bi bi-calendar3 me-2"></i>O'quv yillari</h4>
        <small class="text-muted">O'quv yillarini boshqarish</small>
    </div>
    <button class="btn btn-primary" id="btnAdd"><i class="bi bi-plus-lg me-1"></i> Yangi o'quv yili</button>
</div>

<div class="card">
    <div class="card-body">
        <table id="dt" class="table table-hover align-middle w-100">
            <thead>
                <tr><th>#</th><th>Nomi</th><th>Boshlanish</th><th>Tugash</th><th>Holat</th><th class="text-end">Amallar</th></tr>
            </thead>
        </table>
    </div>
</div>

<div class="modal fade" id="crudModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="crudForm" action="/admin/academic-years" method="POST">
                <input type="hidden" name="_method" value="POST">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Yangi o'quv yili</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Nomi <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="2025-2026" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Boshlanish sanasi</label>
                            <input type="date" name="start_date" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tugash sanasi</label>
                            <input type="date" name="end_date" class="form-control">
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="isActive">
                                <label class="form-check-label" for="isActive">Joriy (faol) o'quv yili</label>
                            </div>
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
        resource: '/admin/academic-years',
        table: '#dt', form: '#crudForm', modal: '#crudModal',
        addTitle: "Yangi o'quv yili", editTitle: "O'quv yilini tahrirlash",
        onEditFill: (d, form) => {
            App.fillForm(form, d);
            form.querySelector('[name=is_active]').checked = (d.is_active == 1);
        },
        columns: [
            { data: 'id' },
            { data: 'name' },
            { data: 'start_date', render: d => d || '—' },
            { data: 'end_date', render: d => d || '—' },
            { data: 'is_active', render: v => v == 1
                ? '<span class="badge bg-success">Faol</span>'
                : '<span class="badge bg-secondary">Nofaol</span>' },
            { data: 'id', orderable: false, className: 'text-end', render: id =>
                `<button class="btn btn-sm btn-outline-primary btn-edit" data-id="${id}"><i class="bi bi-pencil"></i></button>
                 <button class="btn btn-sm btn-outline-danger btn-delete ms-1" data-id="${id}"><i class="bi bi-trash"></i></button>` }
        ]
    });
});
</script>
