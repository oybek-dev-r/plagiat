<?php /** @var array $items */ ?>

<div class="page-header">
    <div>
        <h4 class="mb-0"><i class="bi bi-file-earmark-check me-2"></i>Mening ishlarim</h4>
        <small class="text-muted">Topshirilgan barcha ishlar</small>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <table id="dt" class="table table-hover align-middle w-100">
            <thead><tr>
                <th>#</th><th>Topshiriq</th><th>Fan</th><th>Plagiat</th><th>AI</th><th>Status</th><th>Sana</th><th></th>
            </tr></thead>
            <tbody>
            <?php foreach ($items as $s): [$bc,$bt] = status_badge($s['status']); ?>
                <tr>
                    <td><?= $s['id'] ?></td>
                    <td><?= e($s['assignment_title']) ?></td>
                    <td><?= e($s['subject']) ?></td>
                    <td><span class="text-<?= percent_color((float)$s['plagiarism_percent']) ?>"><?= number_format((float)$s['plagiarism_percent'],1) ?>%</span></td>
                    <td><span class="text-<?= percent_color((float)$s['ai_usage_percent']) ?>"><?= number_format((float)$s['ai_usage_percent'],1) ?>%</span></td>
                    <td><span class="badge bg-<?= $bc ?>"><?= $bt ?></span></td>
                    <td class="small text-muted text-nowrap"><?= format_date($s['submitted_at']) ?></td>
                    <td><a href="/student/submissions/<?= $s['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>document.addEventListener('DOMContentLoaded', () => App.dataTable('#dt', { order: [[0,'desc']] }));</script>
