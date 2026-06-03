<?php /** @var array $assignment; @var ?array $submission */ ?>

<div class="page-header">
    <div>
        <h4 class="mb-0"><i class="bi bi-journal-text me-2"></i><?= e($assignment['title']) ?></h4>
        <small class="text-muted"><?= e($assignment['subject']) ?> · <?= e($assignment['teacher_name']) ?></small>
    </div>
    <a href="/student/assignments" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i>Orqaga</a>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><i class="bi bi-info-circle me-2"></i>Topshiriq tafsilotlari</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4 text-muted">Fan</dt><dd class="col-sm-8"><?= e($assignment['subject']) ?></dd>
                    <dt class="col-sm-4 text-muted">O'qituvchi</dt><dd class="col-sm-8"><?= e($assignment['teacher_name']) ?></dd>
                    <dt class="col-sm-4 text-muted">Deadline</dt><dd class="col-sm-8"><?= $assignment['deadline'] ? format_date($assignment['deadline']) : 'Muddatsiz' ?></dd>
                    <dt class="col-sm-4 text-muted">Maksimal ball</dt><dd class="col-sm-8"><?= number_format((float)$assignment['max_score'], 0) ?></dd>
                </dl>
                <?php if (!empty($assignment['description'])): ?>
                    <hr><h6>Tavsif</h6><p class="mb-0" style="white-space:pre-line"><?= e($assignment['description']) ?></p>
                <?php endif; ?>
                <?php if (!empty($assignment['attachment_path'])): ?>
                    <hr><a href="/<?= e($assignment['attachment_path']) ?>" class="btn btn-sm btn-outline-secondary" download>
                        <i class="bi bi-paperclip me-1"></i><?= e($assignment['attachment_name'] ?? 'Biriktirilgan fayl') ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><i class="bi bi-cloud-upload me-2"></i>Ish yuklash</div>
            <div class="card-body">
                <?php if ($submission): [$bc,$bt] = status_badge($submission['status']); ?>
                    <div class="text-center py-2">
                        <div class="mb-2"><span class="badge bg-<?= $bc ?> fs-6"><?= $bt ?></span></div>
                        <p class="text-muted small">Siz bu topshiriqni topshirgansiz.</p>
                        <div class="row text-center g-2 my-3">
                            <div class="col-6"><div class="border rounded p-2">
                                <div class="fs-4 fw-bold text-<?= percent_color((float)$submission['plagiarism_percent']) ?>"><?= number_format((float)$submission['plagiarism_percent'],1) ?>%</div>
                                <div class="small text-muted">Plagiat</div></div></div>
                            <div class="col-6"><div class="border rounded p-2">
                                <div class="fs-4 fw-bold text-<?= percent_color((float)$submission['ai_usage_percent']) ?>"><?= number_format((float)$submission['ai_usage_percent'],1) ?>%</div>
                                <div class="small text-muted">AI</div></div></div>
                        </div>
                        <a href="/student/submissions/<?= $submission['id'] ?>" class="btn btn-primary w-100">
                            <i class="bi bi-graph-up me-1"></i>To'liq natijani ko'rish
                        </a>
                    </div>
                <?php else: ?>
                    <form id="uploadForm" action="/student/assignments/<?= $assignment['id'] ?>/submit" method="POST" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label">Fayl (PDF, DOCX, DOC, TXT)</label>
                            <input type="file" name="document" class="form-control" accept=".pdf,.docx,.doc,.txt" required>
                            <div class="form-text">Maksimal hajm: <?= round((int)config('upload.max_size')/1048576) ?> MB</div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-upload me-1"></i>Yuklash va tekshirish
                        </button>
                    </form>
                    <div id="uploadProgress" class="d-none text-center py-3">
                        <div class="spinner-border text-primary"></div>
                        <p class="text-muted small mt-2 mb-0">Matn ajratilmoqda, plagiat va AI tekshirilmoqda...</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (!$submission): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('uploadForm');
    const progress = document.getElementById('uploadProgress');
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        form.classList.add('d-none');
        progress.classList.remove('d-none');

        const { ok, data } = await App.request(form.action, {
            method: 'POST', body: new FormData(form), isForm: true
        });

        progress.classList.add('d-none');
        if (ok && data.success) {
            await Swal.fire({
                icon: data.result.needs_review ? 'info' : 'warning',
                title: 'Tahlil yakunlandi',
                html: `<div class="text-start">
                    <p><b>Plagiat:</b> ${data.result.plagiarism_percent}%</p>
                    <p><b>AI ehtimoli:</b> ${data.result.ai_usage_percent}%</p>
                    <hr><p>${data.status_text}</p></div>`,
                confirmButtonText: 'Natijani ko\'rish'
            });
            location.href = data.redirect;
        } else {
            form.classList.remove('d-none');
            App.toast('error', data.message || 'Xatolik yuz berdi');
        }
    });
});
</script>
<?php endif; ?>
