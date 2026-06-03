<?php /** @var array $assignments */ ?>

<div class="page-header">
    <div>
        <h4 class="mb-0"><i class="bi bi-inbox me-2"></i>Kelgan ishlar</h4>
        <small class="text-muted">Talabalar topshirgan ishlar</small>
    </div>
    <select id="filterAssignment" class="form-select" style="max-width:260px">
        <option value="">Barcha topshiriqlar</option>
        <?php foreach ($assignments as $a): ?>
            <option value="<?= $a['id'] ?>"><?= e($a['title']) ?></option>
        <?php endforeach; ?>
    </select>
</div>

<div class="card">
    <div class="card-body">
        <table id="dt" class="table table-hover align-middle w-100">
            <thead><tr>
                <th>#</th><th>Talaba</th><th>Guruh</th><th>Topshiriq</th>
                <th>Plagiat</th><th>AI</th><th>Status</th><th>Sana</th><th class="text-end"></th>
            </tr></thead>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const pc = (v) => v >= 60 ? 'danger' : (v >= 30 ? 'warning' : 'success');
    const statusBadge = (s) => {
        const m = { pending:['secondary','Kutilmoqda'], processing:['info','Tekshirilmoqda'],
            waiting_review:['warning','Tekshiruv kutilmoqda'], under_review:['primary','Ko\'rilmoqda'],
            approved:['success','Tasdiqlangan'], rejected:['danger','Rad etilgan'], rejected_auto:['danger','Avto rad'] };
        const [c,t] = m[s] || ['secondary', s]; return `<span class="badge bg-${c}">${t}</span>`;
    };
    const dt = $('#dt').DataTable({
        ajax: { url: '/teacher/submissions/list', dataSrc: 'data',
            data: d => { d.assignment_id = document.getElementById('filterAssignment').value; } },
        language: { search:'Qidirish:', lengthMenu:'_MENU_ ta', info:'_TOTAL_ tadan _START_–_END_',
            infoEmpty:"Ma'lumot yo'q", zeroRecords:'Topilmadi', paginate:{ next:'›', previous:'‹' } },
        responsive: true, order: [[7,'desc']], pageLength: 15,
        columns: [
            { data: 'id' },
            { data: 'student_name' },
            { data: 'group_name', render: d => d || '—' },
            { data: 'assignment_title' },
            { data: 'plagiarism_percent', render: v => `<span class="badge bg-${pc(+v)}">${(+v).toFixed(1)}%</span>` },
            { data: 'ai_usage_percent', render: v => `<span class="badge bg-${pc(+v)}">${(+v).toFixed(1)}%</span>` },
            { data: 'status', render: statusBadge },
            { data: 'submitted_at', render: d => d ? d.slice(0,16).replace('T',' ') : '' },
            { data: 'id', orderable:false, className:'text-end', render: id =>
                `<a href="/teacher/submissions/${id}" class="btn btn-sm btn-primary"><i class="bi bi-eye me-1"></i>Ko'rish</a>` }
        ]
    });
    document.getElementById('filterAssignment').addEventListener('change', () => dt.ajax.reload());
});
</script>
