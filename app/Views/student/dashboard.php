<?php /** @var array $stats; @var array $recent; @var array $student */ ?>

<div class="row g-3 mb-4">
    <?php
    $cards = [
        ['Topshiriqlar', $stats['assignments'], 'bi-journal-text', 'primary'],
        ['Topshirilgan', $stats['submitted'], 'bi-cloud-upload', 'info'],
        ['Tasdiqlangan', $stats['approved'], 'bi-check-circle', 'success'],
        ['Rad etilgan', $stats['rejected'], 'bi-x-circle', 'danger'],
    ];
    foreach ($cards as [$label, $value, $icon, $color]): ?>
    <div class="col-md-3 col-6">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-<?= $color ?> bg-opacity-10 text-<?= $color ?>"><i class="bi <?= $icon ?>"></i></div>
                <div><div class="stat-value"><?= number_format($value) ?></div><div class="stat-label"><?= e($label) ?></div></div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-clock-history me-2"></i>So'nggi topshirilgan ishlar</span>
        <a href="/student/assignments" class="btn btn-sm btn-primary">Topshiriqlarga o'tish</a>
    </div>
    <div class="card-body">
        <?php if (empty($recent)): ?>
            <p class="text-muted text-center my-3 mb-0">Hali ish topshirmadingiz.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Topshiriq</th><th>Fan</th><th>Plagiat</th><th>AI</th><th>Status</th><th>Sana</th></tr></thead>
                <tbody>
                <?php foreach ($recent as $r): [$bc, $bt] = status_badge($r['status']); ?>
                    <tr onclick="location.href='/student/submissions/<?= $r['id'] ?>'" style="cursor:pointer">
                        <td><?= e($r['assignment_title']) ?></td>
                        <td><?= e($r['subject']) ?></td>
                        <td><span class="text-<?= percent_color((float)$r['plagiarism_percent']) ?>"><?= number_format((float)$r['plagiarism_percent'],1) ?>%</span></td>
                        <td><span class="text-<?= percent_color((float)$r['ai_usage_percent']) ?>"><?= number_format((float)$r['ai_usage_percent'],1) ?>%</span></td>
                        <td><span class="badge bg-<?= $bc ?>"><?= $bt ?></span></td>
                        <td class="small text-muted"><?= format_date($r['submitted_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>
