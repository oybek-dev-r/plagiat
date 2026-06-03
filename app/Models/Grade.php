<?php

namespace App\Models;

use App\Core\Model;

class Grade extends Model
{
    protected string $table = 'grades';
    protected array $fillable = [
        'submission_id', 'teacher_id', 'score', 'max_score', 'comment', 'status'
    ];

    public function forSubmission(int $submissionId): ?array
    {
        return $this->findBy('submission_id', $submissionId);
    }

    /** Insert or update the grade for a submission. */
    public function upsert(int $submissionId, array $data): void
    {
        $existing = $this->forSubmission($submissionId);
        if ($existing) {
            $this->update((int) $existing['id'], $data);
        } else {
            $this->create(array_merge(['submission_id' => $submissionId], $data));
        }
    }
}
