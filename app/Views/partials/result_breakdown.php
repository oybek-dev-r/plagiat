<?php
/**
 * Shared plagiarism + AI result breakdown.
 * @var array $submission
 * @var ?array $plagiarism
 * @var ?array $ai
 */
$plagPercent = (float) ($submission['plagiarism_percent'] ?? 0);
$aiPercent   = (float) ($submission['ai_usage_percent'] ?? 0);

$bar = function (string $label, float $value): string {
    $color = $value >= 60 ? '#dc3545' : ($value >= 30 ? '#ffc107' : '#198754');
    $val = number_format($value, 1);
    return "<div class='mb-2'><div class='d-flex justify-content-between small mb-1'>"
        . "<span>" . e($label) . "</span><span class='fw-semibold'>{$val}%</span></div>"
        . "<div class='meter'><div class='meter-fill' style='width:{$val}%;background:{$color}'></div></div></div>";
};
?>

<div class="row g-3">
    <!-- Plagiarism -->
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-files me-2"></i>Plagiat tahlili</span>
                <span class="badge bg-<?= percent_color($plagPercent) ?> fs-6"><?= number_format($plagPercent,1) ?>%</span>
            </div>
            <div class="card-body">
                <?php if ($plagiarism): ?>
                    <?= $bar('Cosine Similarity', (float)$plagiarism['cosine_similarity']) ?>
                    <?= $bar('TF-IDF', (float)$plagiarism['tfidf_score']) ?>
                    <?= $bar('N-Gram Analysis', (float)$plagiarism['ngram_score']) ?>
                    <?= $bar('Fingerprinting', (float)$plagiarism['fingerprint_score']) ?>
                    <?php
                    $details = json_decode($plagiarism['details'] ?? '[]', true);
                    if (!empty($details['matches'])): ?>
                        <hr><h6 class="small text-muted">Eng yaqin mosliklar</h6>
                        <table class="table table-sm mb-0">
                            <thead><tr><th>Ish #</th><th>Umumiy</th><th>N-Gram</th></tr></thead>
                            <tbody>
                            <?php foreach (array_slice($details['matches'], 0, 3) as $m): ?>
                                <tr><td>#<?= (int)$m['submission_id'] ?></td>
                                    <td><?= $m['overall'] ?>%</td><td><?= $m['ngram'] ?>%</td></tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php elseif (!empty($details['note'])): ?>
                        <p class="small text-muted mb-0 mt-2"><?= e($details['note']) ?></p>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="text-muted mb-0">Natija mavjud emas.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- AI -->
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-robot me-2"></i>AI foydalanish tahlili</span>
                <span class="badge bg-<?= percent_color($aiPercent) ?> fs-6"><?= number_format($aiPercent,1) ?>%</span>
            </div>
            <div class="card-body">
                <?php if ($ai): ?>
                    <?= $bar('Perplexity Analysis', (float)$ai['perplexity_score']) ?>
                    <?= $bar('Burstiness Analysis', (float)$ai['burstiness_score']) ?>
                    <?= $bar('Sentence Pattern', (float)$ai['sentence_pattern_score']) ?>
                    <?= $bar('Statistical Language', (float)$ai['statistical_score']) ?>
                    <?php $aiDetails = json_decode($ai['details'] ?? '[]', true);
                    if (!empty($aiDetails['note'])): ?>
                        <p class="small text-muted mb-0 mt-3"><i class="bi bi-info-circle me-1"></i><?= e($aiDetails['note']) ?></p>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="text-muted mb-0">Natija mavjud emas.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
