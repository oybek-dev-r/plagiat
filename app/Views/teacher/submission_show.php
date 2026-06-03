<?php
/** @var array $submission; @var ?array $plagiarism; @var ?array $ai; @var ?array $grade */
use App\Core\View;
[$bc, $bt] = status_badge($submission['status']);
$graded = in_array($submission['status'], ['approved', 'rejected'], true);
?>

<div class="page-header">
    <div>
        <h4 class="mb-0"><i class="bi bi-inbox me-2"></i><?= e($submission['assignment_title']) ?></h4>
        <small class="text-muted"><?= e($submission['student_name']) ?> · <?= e($submission['group_name'] ?? '—') ?> · <?= e($submission['subject']) ?></small>
    </div>
    <a href="/teacher/submissions" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i>Orqaga</a>
</div>

<div class="card mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div><div class="text-muted small">Holat</div><span class="badge bg-<?= $bc ?> fs-6"><?= $bt ?></span></div>
        <div><div class="text-muted small">Fayl</div>
            <a href="/teacher/submissions/<?= $submission['id'] ?>/download"><i class="bi bi-download me-1"></i><?= e($submission['file_name']) ?></a></div>
        <div><div class="text-muted small">So'zlar</div><b><?= number_format((int)$submission['word_count']) ?></b></div>
        <div><div class="text-muted small">Yuklangan</div><b><?= format_date($submission['submitted_at']) ?></b></div>
        <div><div class="text-muted small">Maks ball</div><b><?= number_format((float)$submission['max_score'],0) ?></b></div>
    </div>
</div>

<?= View::renderPartial('partials.result_breakdown', compact('submission', 'plagiarism', 'ai')) ?>

<!-- Grading -->
<div class="card mt-3">
    <div class="card-header"><i class="bi bi-pencil-square me-2"></i>Baholash</div>
    <div class="card-body">
        <?php if ($graded && $grade): ?>
            <div class="alert alert-<?= $submission['status']==='approved'?'success':'danger' ?> mb-3">
                Bu ish allaqachon baholangan: <b><?= number_format((float)$grade['score'],1) ?></b> ball
                (<?= $submission['status']==='approved'?'Tasdiqlangan':'Rad etilgan' ?>).
                <?php if (!empty($grade['comment'])): ?><br>Izoh: <?= e($grade['comment']) ?><?php endif; ?>
            </div>
        <?php endif; ?>
        <form id="gradeForm" action="/teacher/submissions/<?= $submission['id'] ?>/grade" method="POST">
            <?= csrf_field() ?>
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Ball (0 – <?= number_format((float)$submission['max_score'],0) ?>)</label>
                    <input type="number" step="0.5" min="0" max="<?= (float)$submission['max_score'] ?>"
                           name="score" class="form-control" value="<?= $grade['score'] ?? '' ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Yakuniy status</label>
                    <select name="status" class="form-select" required>
                        <option value="approved" <?= ($submission['status']==='approved')?'selected':'' ?>>Tasdiqlash (Approved)</option>
                        <option value="rejected" <?= ($submission['status']==='rejected')?'selected':'' ?>>Rad etish (Rejected)</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Izoh</label>
                    <input type="text" name="comment" class="form-control" value="<?= e($grade['comment'] ?? '') ?>" placeholder="Talabaga izoh...">
                </div>
            </div>
            <div class="mt-3 text-end">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Saqlash va xabar berish</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    App.ajaxForm(document.getElementById('gradeForm'), {
        onSuccess: () => setTimeout(() => location.reload(), 800)
    });
});
</script>
