<?php

namespace App\Models;

use App\Core\Model;

class AiDetectionResult extends Model
{
    protected string $table = 'ai_detection_results';
    protected array $fillable = [
        'submission_id', 'overall_percent', 'perplexity_score', 'burstiness_score',
        'sentence_pattern_score', 'statistical_score', 'details'
    ];

    public function forSubmission(int $submissionId): ?array
    {
        return $this->findBy('submission_id', $submissionId);
    }
}
