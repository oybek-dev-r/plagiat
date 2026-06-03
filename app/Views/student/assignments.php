<?php /** @var array $assignments; @var bool $hasGroup */ ?>

<div class="page-header">
    <div>
        <h4 class="mb-0"><i class="bi bi-journal-text me-2"></i>Topshiriqlar</h4>
        <small class="text-muted">Guruhingizga biriktirilgan topshiriqlar</small>
    </div>
</div>

<?php if (!$hasGroup): ?>
    <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-2"></i>Siz hali guruhga biriktirilmagansiz. Administratorga murojaat qiling.</div>
<?php elseif (empty($assignments)): ?>
    <div class="alert alert-info"><i class="bi bi-info-circle me-2"></i>Hozircha topshiriqlar yo'q.</div>
<?php else: ?>
<div class="row g-3">
    <?php foreach ($assignments as $a):
        $hasSub = !empty($a['submission_id']);
        $overdue = $a['deadline'] && strtotime($a['deadline']) < time();
    ?>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <h5 class="mb-0"><?= e($a['title']) ?></h5>
                    <?php if ($hasSub): [$bc,$bt] = status_badge($a['submission_status']); ?>
                        <span class="badge bg-<?= $bc ?>"><?= $bt ?></span>
                    <?php elseif ($overdue): ?>
                        <span class="badge bg-danger">Muddati o'tgan</span>
                    <?php else: ?>
                        <span class="badge bg-success">Faol</span>
                    <?php endif; ?>
                </div>
                <p class="text-muted small mb-2"><i class="bi bi-book me-1"></i><?= e($a['subject']) ?>
                   &nbsp;·&nbsp; <i class="bi bi-person me-1"></i><?= e($a['teacher_name']) ?></p>
                <?php if (!empty($a['description'])): ?>
                    <p class="small text-truncate-2"><?= e(mb_substr($a['description'], 0, 120)) ?></p>
                <?php endif; ?>
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <span class="small text-muted">
                        <i class="bi bi-calendar-event me-1"></i>
                        <?= $a['deadline'] ? format_date($a['deadline']) : 'Muddatsiz' ?>
                    </span>
                    <a href="/student/assignments/<?= $a['id'] ?>" class="btn btn-sm btn-outline-primary">
                        <?= $hasSub ? "Ko'rish" : "Ochish & yuklash" ?> <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
