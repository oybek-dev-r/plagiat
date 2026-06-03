<?php
/** @var array $submission; @var ?array $plagiarism; @var ?array $ai */
use App\Core\View;
[$bc, $bt] = status_badge($submission['status']);
?>

<div class="page-header">
    <div>
        <h4 class="mb-0"><i class="bi bi-file-earmark-check me-2"></i><?= e($submission['assignment_title']) ?></h4>
        <small class="text-muted"><?= e($submission['subject']) ?></small>
    </div>
    <a href="/student/submissions" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i>Orqaga</a>
</div>

<div class="card mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="text-muted small">Holat</div>
            <span class="badge bg-<?= $bc ?> fs-6"><?= $bt ?></span>
        </div>
        <div>
            <div class="text-muted small">Fayl</div>
            <a href="/student/submissions/<?= $submission['id'] ?>/download"><?= e($submission['file_name']) ?></a>
        </div>
        <div><div class="text-muted small">So'zlar</div><b><?= number_format((int)$submission['word_count']) ?></b></div>
        <div><div class="text-muted small">Yuklangan</div><b><?= format_date($submission['submitted_at']) ?></b></div>
    </div>
</div>

<?php if ($submission['status'] === 'rejected_auto'): ?>
    <div class="alert alert-danger"><i class="bi bi-x-circle me-2"></i>
        Ishingiz avtomatik rad etildi: plagiat va AI ko'rsatkichlari belgilangan chegaradan past bo'ldi.</div>
<?php elseif ($submission['status'] === 'waiting_review'): ?>
    <div class="alert alert-warning"><i class="bi bi-hourglass-split me-2"></i>
        Ishingiz o'qituvchi tekshiruvini kutmoqda.</div>
<?php elseif ($submission['status'] === 'approved'): ?>
    <div class="alert alert-success"><i class="bi bi-check-circle me-2"></i>Ishingiz tasdiqlandi.</div>
<?php elseif ($submission['status'] === 'rejected'): ?>
    <div class="alert alert-danger"><i class="bi bi-x-circle me-2"></i>Ishingiz o'qituvchi tomonidan rad etildi.</div>
<?php endif; ?>

<?= View::renderPartial('partials.result_breakdown', compact('submission', 'plagiarism', 'ai')) ?>
