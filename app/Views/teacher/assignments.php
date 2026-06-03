<?php /** @var array $groups */ ?>

<div class="page-header">
    <div>
        <h4 class="mb-0"><i class="bi bi-journal-text me-2"></i>Topshiriqlar</h4>
        <small class="text-muted">O'z fanlaringiz bo'yicha topshiriqlar</small>
    </div>
    <button class="btn btn-primary" id="btnAdd"><i class="bi bi-plus-lg me-1"></i> Yangi topshiriq</button>
</div>

<div class="card">
    <div class="card-body">
        <table id="dt" class="table table-hover align-middle w-100">
            <thead><tr>
                <th>#</th><th>Nomi</th><th>Fan</th><th>Deadline</th>
                <th>Maks ball</th><th>Ishlar</th><th>Holat</th><th class="text-end">Amallar</th>
            </tr></thead>
        </table>
    </div>
</div>

<div class="modal fade" id="crudModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form id="crudForm" action="/teacher/assignments" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="_method" value="POST">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Yangi topshiriq</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Nomi <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Fan <span class="text-danger">*</span></label>
                            <input type="text" name="subject" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Tavsif</label>
                            <textarea name="description" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Deadline</label>
                            <input type="datetime-local" name="deadline" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Maks ball <span class="text-danger">*</span></label>
                            <input type="number" step="0.5" name="max_score" class="form-control" value="100" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Holat</label>
                            <select name="status" class="form-select">
                                <option value="active">Faol</option>
                                <option value="closed">Yopiq</option>
                                <option value="draft">Qoralama</option>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Biriktirilgan guruhlar <span class="text-danger">*</span></label>
                            <select name="groups[]" class="form-select" multiple size="5" required>
                                <?php foreach ($groups as $g): ?>
                                    <option value="<?= $g['id'] ?>"><?= e($g['name']) ?> — <?= e($g['department_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">Ctrl/Cmd bilan bir nechta tanlang</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Fayl biriktirish</label>
                            <input type="file" name="attachment" class="form-control" accept=".pdf,.docx,.doc,.txt">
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
        resource: '/teacher/assignments',
        table: '#dt', form: '#crudForm', modal: '#crudModal',
        addTitle: 'Yangi topshiriq', editTitle: 'Topshiriqni tahrirlash',
        onEditFill: (d, form) => {
            form.querySelector('[name=title]').value = d.title || '';
            form.querySelector('[name=subject]').value = d.subject || '';
            form.querySelector('[name=description]').value = d.description || '';
            form.querySelector('[name=max_score]').value = d.max_score || 100;
            form.querySelector('[name=status]').value = d.status || 'active';
            form.querySelector('[name=deadline]').value = d.deadline ? d.deadline.replace(' ', 'T').slice(0,16) : '';
            const sel = form.querySelector('[name="groups[]"]');
            const ids = (d.groups || []).map(String);
            Array.from(sel.options).forEach(o => { o.selected = ids.includes(o.value); });
        },
        columns: [
            { data: 'id' },
            { data: 'title' },
            { data: 'subject' },
            { data: 'deadline', render: d => d ? d.slice(0,16).replace('T',' ') : 'Muddatsiz' },
            { data: 'max_score', render: d => parseFloat(d) },
            { data: 'submission_count', render: c => `<span class="badge bg-info">${c}</span>` },
            { data: 'status', render: s => {
                const m = { active:['success','Faol'], closed:['secondary','Yopiq'], draft:['warning','Qoralama'] };
                const [c,t] = m[s] || ['secondary', s]; return `<span class="badge bg-${c}">${t}</span>`; } },
            { data: 'id', orderable: false, className: 'text-end', render: id =>
                `<button class="btn btn-sm btn-outline-primary btn-edit" data-id="${id}"><i class="bi bi-pencil"></i></button>
                 <button class="btn btn-sm btn-outline-danger btn-delete ms-1" data-id="${id}"><i class="bi bi-trash"></i></button>` }
        ]
    });
});
</script>
