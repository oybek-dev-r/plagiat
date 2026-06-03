<?php /** @var array $logs */ ?>

<div class="page-header">
    <div>
        <h4 class="mb-0"><i class="bi bi-clock-history me-2"></i>Audit log</h4>
        <small class="text-muted">Tizimdagi so'nggi harakatlar</small>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <table id="dt" class="table table-hover align-middle w-100">
            <thead>
                <tr><th>#</th><th>Vaqt</th><th>Foydalanuvchi</th><th>Amal</th><th>Modul</th><th>Tavsif</th><th>IP</th></tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?= $log['id'] ?></td>
                    <td class="text-nowrap small"><?= format_date($log['created_at']) ?></td>
                    <td><?= e($log['user_name'] ?? 'Tizim') ?></td>
                    <td><span class="badge bg-light text-dark border"><?= e($log['action']) ?></span></td>
                    <td><?= e($log['module'] ?? '—') ?></td>
                    <td class="small"><?= e($log['description'] ?? '') ?></td>
                    <td class="small text-muted"><?= e($log['ip_address'] ?? '') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    App.dataTable('#dt', { order: [[0, 'desc']], pageLength: 25 });
});
</script>
