<?php

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Models\Submission;
use App\Models\PlagiarismResult;
use App\Models\AiDetectionResult;
use App\Models\Notification;
use App\Models\Assignment;

/**
 * Orchestrates the full processing pipeline for a submitted document:
 *
 *   1. Extract text from the uploaded file.
 *   2. Run the plagiarism engine against the corpus of existing works.
 *   3. Run the AI-detection engine.
 *   4. Persist both result sets.
 *   5. Apply the decision logic and set the submission status.
 *   6. Notify the teacher when review is required.
 *
 * Decision logic (per project requirements):
 *   IF plagiarism >= THRESHOLD OR ai_usage >= THRESHOLD
 *       -> status = waiting_review  (teacher is notified)
 *   ELSE
 *       -> status = rejected_auto
 */
class SubmissionProcessor
{
    private Submission $submissions;
    private TextExtractor $extractor;
    private PlagiarismService $plagiarism;
    private AiDetectionService $aiDetection;

    public function __construct()
    {
        $this->submissions = new Submission();
        $this->extractor   = new TextExtractor();
        $this->plagiarism  = new PlagiarismService();
        $this->aiDetection = new AiDetectionService();
    }

    /**
     * Process a submission row (must already exist in DB).
     * @return array Summary of the result.
     */
    public function process(int $submissionId, string $absoluteFilePath): array
    {
        $submission = $this->submissions->find($submissionId);
        if (!$submission) {
            throw new \RuntimeException("Submission #{$submissionId} topilmadi.");
        }

        $this->submissions->update($submissionId, ['status' => 'processing']);

        // 1. Extract text
        $text = $this->extractor->extract($absoluteFilePath, $submission['file_type']);
        $wordCount = TextExtractor::wordCount($text);

        // 2. Plagiarism
        $corpus = $this->submissions->corpusExcept($submissionId);
        $plag = $this->plagiarism->analyze($text, $corpus);

        // 3. AI detection
        $ai = $this->aiDetection->analyze($text);

        $plagPercent = (float) $plag['overall_percent'];
        $aiPercent   = (float) $ai['overall_percent'];

        $db = Database::instance();
        $db->beginTransaction();
        try {
            // 4. Persist text + scores on the submission
            $this->submissions->update($submissionId, [
                'extracted_text'    => $text,
                'word_count'        => $wordCount,
                'plagiarism_percent'=> $plagPercent,
                'ai_usage_percent'  => $aiPercent,
            ]);

            // Plagiarism result
            (new PlagiarismResult())->create([
                'submission_id'         => $submissionId,
                'overall_percent'       => $plagPercent,
                'cosine_similarity'     => $plag['cosine_similarity'],
                'tfidf_score'           => $plag['tfidf_score'],
                'ngram_score'           => $plag['ngram_score'],
                'fingerprint_score'     => $plag['fingerprint_score'],
                'matched_submission_id' => $plag['matched_submission_id'],
                'details'               => json_encode($plag['details'], JSON_UNESCAPED_UNICODE),
            ]);

            // AI result
            (new AiDetectionResult())->create([
                'submission_id'          => $submissionId,
                'overall_percent'        => $aiPercent,
                'perplexity_score'       => $ai['perplexity_score'],
                'burstiness_score'       => $ai['burstiness_score'],
                'sentence_pattern_score' => $ai['sentence_pattern_score'],
                'statistical_score'      => $ai['statistical_score'],
                'details'                => json_encode($ai['details'], JSON_UNESCAPED_UNICODE),
            ]);

            // 5. Decision logic
            $threshold = [
                'plag' => (int) Config::get('detection.plagiarism_threshold', 60),
                'ai'   => (int) Config::get('detection.ai_usage_threshold', 60),
            ];
            $needsReview = $plagPercent >= $threshold['plag'] || $aiPercent >= $threshold['ai'];
            $status = $needsReview ? 'waiting_review' : 'rejected_auto';

            $this->submissions->update($submissionId, ['status' => $status]);

            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            $this->submissions->update($submissionId, ['status' => 'pending']);
            throw $e;
        }

        // 6. Notify teacher when review is required
        if ($status === 'waiting_review') {
            $this->notifyTeacher($submissionId);
        }

        return [
            'status'             => $status,
            'plagiarism_percent' => $plagPercent,
            'ai_usage_percent'   => $aiPercent,
            'word_count'         => $wordCount,
            'needs_review'       => $status === 'waiting_review',
        ];
    }

    private function notifyTeacher(int $submissionId): void
    {
        $details = $this->submissions->findWithDetails($submissionId);
        if (!$details) {
            return;
        }
        $teacher = (new Assignment())->find((int) $details['assignment_id']);
        if (!$teacher) {
            return;
        }
        // Resolve teacher's user_id
        $teacherUserId = Database::instance()->fetchColumn(
            "SELECT u.id FROM assignments a
             JOIN teachers t ON t.id = a.teacher_id
             JOIN users u ON u.id = t.user_id
             WHERE a.id = ? LIMIT 1",
            [(int) $details['assignment_id']]
        );
        if (!$teacherUserId) {
            return;
        }

        (new Notification())->push(
            (int) $teacherUserId,
            'Baholash uchun yangi ish keldi',
            sprintf(
                '%s — "%s" (Plagiat: %s%%, AI: %s%%)',
                $details['student_name'],
                $details['assignment_title'],
                rtrim(rtrim(number_format((float) $details['plagiarism_percent'], 1), '0'), '.'),
                rtrim(rtrim(number_format((float) $details['ai_usage_percent'], 1), '0'), '.')
            ),
            '/teacher/submissions/' . $submissionId,
            'warning'
        );
    }
}
