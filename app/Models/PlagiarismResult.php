<?php

namespace App\Models;

use App\Core\Model;

class PlagiarismResult extends Model
{
    protected string $table = 'plagiarism_results';
    protected array $fillable = [
        'submission_id', 'overall_percent', 'cosine_similarity', 'tfidf_score',
        'ngram_score', 'fingerprint_score', 'matched_submission_id', 'details'
    ];

    public function forSubmission(int $submissionId): ?array
    {
        return $this->findBy('submission_id', $submissionId);
    }
}
