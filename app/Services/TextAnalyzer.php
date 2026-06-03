<?php

namespace App\Services;

/**
 * Shared NLP utilities: tokenization, sentence splitting, n-grams,
 * term frequency vectors. Used by the plagiarism and AI-detection engines.
 */
class TextAnalyzer
{
    /** Lowercase + remove punctuation, returns word tokens. */
    public static function tokenize(string $text): array
    {
        $text = mb_strtolower($text, 'UTF-8');
        // Keep letters/digits (latin + cyrillic), split on everything else
        $text = preg_replace('/[^\p{L}\p{Nd}\s]+/u', ' ', $text) ?? '';
        $tokens = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);
        return $tokens ?: [];
    }

    /** Split text into sentences. */
    public static function sentences(string $text): array
    {
        $parts = preg_split('/(?<=[.!?])\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);
        return array_values(array_filter(array_map('trim', $parts ?: []), fn($s) => $s !== ''));
    }

    /** Word-level n-grams. */
    public static function ngrams(array $tokens, int $n = 3): array
    {
        $grams = [];
        $count = count($tokens);
        if ($count < $n) {
            return $tokens ? [implode(' ', $tokens)] : [];
        }
        for ($i = 0; $i <= $count - $n; $i++) {
            $grams[] = implode(' ', array_slice($tokens, $i, $n));
        }
        return $grams;
    }

    /** Term frequency map. */
    public static function termFrequency(array $tokens): array
    {
        $tf = [];
        foreach ($tokens as $t) {
            $tf[$t] = ($tf[$t] ?? 0) + 1;
        }
        return $tf;
    }

    /**
     * Cosine similarity between two TF (or TF-IDF) vectors (assoc arrays).
     * Returns 0..1.
     */
    public static function cosine(array $vecA, array $vecB): float
    {
        $dot = 0.0;
        foreach ($vecA as $term => $weight) {
            if (isset($vecB[$term])) {
                $dot += $weight * $vecB[$term];
            }
        }
        $magA = sqrt(array_sum(array_map(fn($w) => $w * $w, $vecA)));
        $magB = sqrt(array_sum(array_map(fn($w) => $w * $w, $vecB)));
        if ($magA == 0.0 || $magB == 0.0) {
            return 0.0;
        }
        return $dot / ($magA * $magB);
    }

    /**
     * Jaccard similarity between two sets (e.g. n-gram or fingerprint sets).
     * Returns 0..1.
     */
    public static function jaccard(array $setA, array $setB): float
    {
        if (empty($setA) && empty($setB)) {
            return 0.0;
        }
        $a = array_flip($setA);
        $b = array_flip($setB);
        $intersect = count(array_intersect_key($a, $b));
        $union = count($a + $b);
        return $union === 0 ? 0.0 : $intersect / $union;
    }

    /**
     * Winnowing-style fingerprint set: hash each k-gram, keep the
     * minimum hash within a sliding window of size w.
     */
    public static function fingerprints(array $tokens, int $k = 5, int $w = 4): array
    {
        $grams = self::ngrams($tokens, $k);
        if (empty($grams)) {
            return [];
        }
        $hashes = array_map(fn($g) => crc32($g), $grams);
        $fingerprints = [];
        $n = count($hashes);
        if ($n <= $w) {
            return array_values(array_unique([min($hashes)]));
        }
        for ($i = 0; $i <= $n - $w; $i++) {
            $window = array_slice($hashes, $i, $w);
            $fingerprints[(string) min($window)] = true;
        }
        return array_map('intval', array_keys($fingerprints));
    }

    /** Standard deviation of a numeric array. */
    public static function stdDev(array $values): float
    {
        $n = count($values);
        if ($n < 2) {
            return 0.0;
        }
        $mean = array_sum($values) / $n;
        $variance = 0.0;
        foreach ($values as $v) {
            $variance += ($v - $mean) ** 2;
        }
        return sqrt($variance / $n);
    }

    public static function mean(array $values): float
    {
        $n = count($values);
        return $n ? array_sum($values) / $n : 0.0;
    }
}
