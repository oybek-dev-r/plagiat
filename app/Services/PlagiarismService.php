<?php

namespace App\Services;

/**
 * Internal plagiarism engine.
 *
 * Compares a document against a corpus of previously submitted works using:
 *   - Cosine Similarity (raw term-frequency vectors)
 *   - TF-IDF weighted Cosine Similarity
 *   - N-Gram overlap (Jaccard on word 3-grams)
 *   - Fingerprinting (Winnowing hash set overlap)
 *
 * Produces sub-scores and a weighted overall percentage (0–100).
 */
class PlagiarismService
{
    private int $ngramSize = 3;

    // Weights for the overall score
    private array $weights = [
        'tfidf'       => 0.35,
        'cosine'      => 0.20,
        'ngram'       => 0.30,
        'fingerprint' => 0.15,
    ];

    /**
     * @param string $text   Document under analysis.
     * @param array  $corpus Rows: ['id' => int, 'student_id' => int, 'extracted_text' => string]
     * @return array
     */
    public function analyze(string $text, array $corpus): array
    {
        $queryTokens = TextAnalyzer::tokenize($text);

        $empty = [
            'overall_percent'       => 0.0,
            'cosine_similarity'     => 0.0,
            'tfidf_score'           => 0.0,
            'ngram_score'           => 0.0,
            'fingerprint_score'     => 0.0,
            'matched_submission_id' => null,
            'details'               => ['matches' => [], 'note' => 'Taqqoslash uchun manba topilmadi yoki matn juda qisqa.'],
        ];

        if (count($queryTokens) < 10 || empty($corpus)) {
            return $empty;
        }

        // Pre-compute query representations
        $queryTf       = TextAnalyzer::termFrequency($queryTokens);
        $queryNgrams   = TextAnalyzer::ngrams($queryTokens, $this->ngramSize);
        $queryPrints   = TextAnalyzer::fingerprints($queryTokens);

        // Tokenize corpus once
        $docs = [];
        foreach ($corpus as $row) {
            $tokens = TextAnalyzer::tokenize((string) $row['extracted_text']);
            if (count($tokens) < 10) {
                continue;
            }
            $docs[] = [
                'id'         => (int) $row['id'],
                'student_id' => $row['student_id'] ?? null,
                'tokens'     => $tokens,
                'tf'         => TextAnalyzer::termFrequency($tokens),
            ];
        }
        if (empty($docs)) {
            return $empty;
        }

        // ---- IDF across corpus + query ----
        $idf = $this->computeIdf($queryTf, $docs);
        $queryTfidf = $this->tfidfVector($queryTf, count($queryTokens), $idf);

        $matches = [];
        foreach ($docs as $doc) {
            $cosine = TextAnalyzer::cosine($queryTf, $doc['tf']);
            $tfidf  = TextAnalyzer::cosine($queryTfidf, $this->tfidfVector($doc['tf'], count($doc['tokens']), $idf));
            $ngram  = TextAnalyzer::jaccard($queryNgrams, TextAnalyzer::ngrams($doc['tokens'], $this->ngramSize));
            $finger = TextAnalyzer::jaccard($queryPrints, TextAnalyzer::fingerprints($doc['tokens']));

            $overall = $cosine * $this->weights['cosine']
                     + $tfidf  * $this->weights['tfidf']
                     + $ngram  * $this->weights['ngram']
                     + $finger * $this->weights['fingerprint'];

            $matches[] = [
                'submission_id' => $doc['id'],
                'student_id'    => $doc['student_id'],
                'cosine'        => round($cosine * 100, 2),
                'tfidf'         => round($tfidf * 100, 2),
                'ngram'         => round($ngram * 100, 2),
                'fingerprint'   => round($finger * 100, 2),
                'overall'       => round($overall * 100, 2),
            ];
        }

        // Sort by overall desc, keep best
        usort($matches, fn($a, $b) => $b['overall'] <=> $a['overall']);
        $best = $matches[0];

        return [
            'overall_percent'       => $best['overall'],
            'cosine_similarity'     => $best['cosine'],
            'tfidf_score'           => $best['tfidf'],
            'ngram_score'           => $best['ngram'],
            'fingerprint_score'     => $best['fingerprint'],
            'matched_submission_id' => $best['submission_id'],
            'details'               => ['matches' => array_slice($matches, 0, 5)],
        ];
    }

    /** Inverse document frequency over corpus documents (+ query as one doc). */
    private function computeIdf(array $queryTf, array $docs): array
    {
        $totalDocs = count($docs) + 1;
        $df = [];
        // query doc
        foreach (array_keys($queryTf) as $term) {
            $df[$term] = ($df[$term] ?? 0) + 1;
        }
        foreach ($docs as $doc) {
            foreach (array_keys($doc['tf']) as $term) {
                $df[$term] = ($df[$term] ?? 0) + 1;
            }
        }
        $idf = [];
        foreach ($df as $term => $count) {
            $idf[$term] = log($totalDocs / (1 + $count)) + 1;
        }
        return $idf;
    }

    /** TF-IDF vector: (term count / doc length) * idf. */
    private function tfidfVector(array $tf, int $docLen, array $idf): array
    {
        $vec = [];
        $len = max(1, $docLen);
        foreach ($tf as $term => $count) {
            $vec[$term] = ($count / $len) * ($idf[$term] ?? 0);
        }
        return $vec;
    }
}
