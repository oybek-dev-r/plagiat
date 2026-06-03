<?php /** @var array $stats; @var array $pending */ ?>

<div class="row g-3 mb-4">
    <?php
    $cards = [
        ['Mening topshiriqlarim', $stats['assignments'], 'bi-journal-text', 'primary', '/teacher/assignments'],
        ['Menga yuborilgan ishlar', $stats['received'], 'bi-inbox', 'info', '/teacher/submissions'],
        ['Baholangan ishlar', $stats['graded'], 'bi-check2-circle', 'success', '/teacher/submissions'],
        ['Baholash kutilmoqda', $stats['pending'], 'bi-hourglass-split', 'warning', '/teacher/submissions'],
    ];
    foreach ($cards as [$label, $value, $icon, $color, $link]): ?>
    <div class="col-md-3 col-6">
        <a href="<?= $link ?>" class="text-decoration-none">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-<?= $color ?> bg-opacity-10 text-<?= $color ?>"><i class="bi <?= $icon ?>"></i></div>
                <div><div class="stat-value text-dark"><?= number_format($value) ?></div><div class="stat-label"><?= e($label) ?></div></div>
            </div>
        </div>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-bell me-2"></i>Baholash kutilayotgan ishlar</div>
    <div class="card-body">
        <?php if (empty($pending)): ?>
            <p class="text-muted text-center my-3 mb-0">Baholash kutayotgan ishlar yo'q.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Talaba</th><th>Topshiriq</th><th>Plagiat</th><th>AI</th><th>Sana</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($pending as $p): ?>
                    <tr>
                        <td><?= e($p['student_name']) ?></td>
                        <td><?= e($p['assignment_title']) ?></td>
                        <td><span class="badge bg-<?= percent_color((float)$p['plagiarism_percent']) ?>"><?= number_format((float)$p['plagiarism_percent'],1) ?>%</span></td>
                        <td><span class="badge bg-<?= percent_color((float)$p['ai_usage_percent']) ?>"><?= number_format((float)$p['ai_usage_percent'],1) ?>%</span></td>
                        <td class="small text-muted text-nowrap"><?= format_date($p['submitted_at']) ?></td>
                        <td><a href="/teacher/submissions/<?= $p['id'] ?>" class="btn btn-sm btn-primary">Ko'rib chiqish</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>
