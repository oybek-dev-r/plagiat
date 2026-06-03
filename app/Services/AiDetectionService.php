<?php

namespace App\Services;

/**
 * AI-usage detection engine (heuristic).
 *
 * Real AI detectors rely on large language-model probabilities. Without an
 * external model we approximate the well-known signals with deterministic,
 * explainable text statistics:
 *
 *   - Perplexity Analysis        — internal bigram predictability / repetition.
 *   - Burstiness Analysis        — variance of sentence lengths (humans burst).
 *   - Sentence Pattern Analysis  — uniformity of structure & sentence openings.
 *   - Statistical Language        — lexical diversity, stopword & punctuation profile.
 *
 * Each signal yields a 0–100 "AI likelihood" sub-score; the overall is a
 * weighted blend. Intended as an internal indicator, not a definitive verdict.
 */
class AiDetectionService
{
    private array $weights = [
        'perplexity'       => 0.30,
        'burstiness'       => 0.30,
        'sentence_pattern' => 0.20,
        'statistical'      => 0.20,
    ];

    /** Common function words (multi-language) for statistical analysis. */
    private array $stopwords = [
        'the','a','an','and','or','but','of','to','in','on','for','with','as','by','at','is','are','was','were','be','this','that','it','from',
        've','va','bu','uchun','bilan','ham','lekin','ammo','yoki','ning','ga','da','dan','bir',
        'и','в','на','с','по','что','как','это','для','не','от','к','а','но',
    ];

    public function analyze(string $text): array
    {
        $tokens    = TextAnalyzer::tokenize($text);
        $sentences = TextAnalyzer::sentences($text);

        if (count($tokens) < 20 || count($sentences) < 2) {
            return [
                'overall_percent'        => 0.0,
                'perplexity_score'       => 0.0,
                'burstiness_score'       => 0.0,
                'sentence_pattern_score' => 0.0,
                'statistical_score'      => 0.0,
                'details'                => ['note' => 'Matn tahlil uchun juda qisqa.'],
            ];
        }

        $perplexity = $this->perplexityScore($tokens);
        $burstiness = $this->burstinessScore($sentences);
        $pattern    = $this->sentencePatternScore($sentences);
        $statistic  = $this->statisticalScore($tokens);

        $overall = $perplexity * $this->weights['perplexity']
                 + $burstiness * $this->weights['burstiness']
                 + $pattern    * $this->weights['sentence_pattern']
                 + $statistic  * $this->weights['statistical'];

        return [
            'overall_percent'        => round($overall, 2),
            'perplexity_score'       => round($perplexity, 2),
            'burstiness_score'       => round($burstiness, 2),
            'sentence_pattern_score' => round($pattern, 2),
            'statistical_score'      => round($statistic, 2),
            'details' => [
                'token_count'    => count($tokens),
                'sentence_count' => count($sentences),
                'note'           => 'Heuristik baholash (ichki statistik signallar asosida).',
            ],
        ];
    }

    /**
     * Perplexity proxy: AI text is more predictable (repetitive bigrams,
     * low surprise). High repetition => low perplexity => higher AI score.
     */
    private function perplexityScore(array $tokens): float
    {
        $bigrams = [];
        $n = count($tokens);
        for ($i = 0; $i < $n - 1; $i++) {
            $bigrams[] = $tokens[$i] . ' ' . $tokens[$i + 1];
        }
        $total = count($bigrams);
        if ($total === 0) {
            return 0.0;
        }
        $unique = count(array_unique($bigrams));
        $repetition = 1 - ($unique / $total);   // 0 (all unique) .. ~1 (very repetitive)

        // Type-token ratio: low diversity also lowers perplexity
        $ttr = count(array_unique($tokens)) / $n;
        $lowDiversity = 1 - min(1.0, $ttr / 0.6);  // ttr>=0.6 => 0

        $score = ($repetition * 0.6 + $lowDiversity * 0.4) * 140;
        return $this->clamp($score);
    }

    /**
     * Burstiness: humans vary sentence length a lot; AI is uniform.
     * B = (sd - mean) / (sd + mean) in [-1, 1]; low burstiness => AI.
     */
    private function burstinessScore(array $sentences): float
    {
        $lengths = array_map(fn($s) => count(TextAnalyzer::tokenize($s)), $sentences);
        $mean = TextAnalyzer::mean($lengths);
        $sd   = TextAnalyzer::stdDev($lengths);
        if ($mean + $sd == 0.0) {
            return 50.0;
        }
        $burstiness = ($sd - $mean) / ($sd + $mean); // [-1, 1]
        $humanlike = ($burstiness + 1) / 2;          // 0..1 (1 = very human)
        return $this->clamp((1 - $humanlike) * 100);
    }

    /**
     * Sentence pattern: uniform sentence lengths + repeated sentence openings
     * indicate templated/AI structure.
     */
    private function sentencePatternScore(array $sentences): float
    {
        $lengths = array_map(fn($s) => count(TextAnalyzer::tokenize($s)), $sentences);
        $mean = TextAnalyzer::mean($lengths);
        $sd   = TextAnalyzer::stdDev($lengths);
        $cv   = $mean > 0 ? $sd / $mean : 0;          // coefficient of variation
        $uniformity = 1 - min(1.0, $cv / 0.6);        // low CV => high uniformity

        // Diversity of sentence-opening words
        $firstWords = [];
        foreach ($sentences as $s) {
            $t = TextAnalyzer::tokenize($s);
            if ($t) {
                $firstWords[] = $t[0];
            }
        }
        $openingDiversity = $firstWords ? count(array_unique($firstWords)) / count($firstWords) : 1;
        $lowOpening = 1 - $openingDiversity;          // repeated openings => higher

        $score = ($uniformity * 0.6 + $lowOpening * 0.4) * 100;
        return $this->clamp($score);
    }

    /**
     * Statistical language profile: lexical diversity, stopword ratio and
     * average word length. AI text tends toward smooth, "average" values.
     */
    private function statisticalScore(array $tokens): float
    {
        $n = count($tokens);
        $ttr = count(array_unique($tokens)) / $n;

        $stop = array_flip($this->stopwords);
        $stopCount = 0;
        $lenSum = 0;
        foreach ($tokens as $t) {
            if (isset($stop[$t])) {
                $stopCount++;
            }
            $lenSum += mb_strlen($t);
        }
        $stopRatio = $stopCount / $n;
        $avgWordLen = $lenSum / $n;

        // Low diversity contributes to AI likelihood
        $lowDiversity = 1 - min(1.0, $ttr / 0.6);

        // Stopword ratio "too regular" (~0.35–0.5 typical of fluent generated prose)
        $stopRegularity = 1 - min(1.0, abs($stopRatio - 0.45) / 0.45);

        // Average word length close to ~4.7 (typical) => smoother
        $lenRegularity = 1 - min(1.0, abs($avgWordLen - 4.7) / 4.7);

        $score = ($lowDiversity * 0.5 + $stopRegularity * 0.25 + $lenRegularity * 0.25) * 100;
        return $this->clamp($score);
    }

    private function clamp(float $v): float
    {
        return max(0.0, min(100.0, $v));
    }
}
