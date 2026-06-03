<?php

namespace App\Services;

/**
 * Extracts plain text from uploaded documents (PDF, DOCX, DOC, TXT).
 *
 * Uses optional Composer libraries when available
 * (smalot/pdfparser, phpoffice/phpword) and falls back to native
 * extraction (ZipArchive for DOCX, stream parsing for PDF) otherwise.
 */
class TextExtractor
{
    public function extract(string $path, string $extension): string
    {
        $extension = strtolower($extension);
        $text = match ($extension) {
            'txt'  => $this->fromTxt($path),
            'docx' => $this->fromDocx($path),
            'doc'  => $this->fromDoc($path),
            'pdf'  => $this->fromPdf($path),
            default => '',
        };
        return $this->normalize($text);
    }

    // ---------------------------------------------------------------
    private function fromTxt(string $path): string
    {
        $content = @file_get_contents($path) ?: '';
        if (!mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'auto');
        }
        return $content;
    }

    // ---------------------------------------------------------------
    private function fromDocx(string $path): string
    {
        // Prefer PhpWord if installed
        if (class_exists(\PhpOffice\PhpWord\IOFactory::class)) {
            try {
                $phpWord = \PhpOffice\PhpWord\IOFactory::load($path);
                $out = [];
                foreach ($phpWord->getSections() as $section) {
                    $out[] = $this->phpWordElementText($section);
                }
                return implode("\n", $out);
            } catch (\Throwable $e) {
                // fall through to native
            }
        }

        // Native fallback: DOCX is a ZIP containing word/document.xml
        if (!class_exists(\ZipArchive::class)) {
            return '';
        }
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            return '';
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if ($xml === false) {
            return '';
        }
        // Paragraph + line breaks -> newlines, then strip all tags
        $xml = preg_replace('/<w:p[ >]/', "\n<w:p ", $xml);
        $xml = str_replace(['<w:br/>', '<w:tab/>'], ["\n", "\t"], $xml);
        $text = strip_tags($xml);
        return html_entity_decode($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function phpWordElementText($element): string
    {
        $text = '';
        if (method_exists($element, 'getElements')) {
            foreach ($element->getElements() as $child) {
                $text .= $this->phpWordElementText($child) . ' ';
            }
        } elseif (method_exists($element, 'getText')) {
            $t = $element->getText();
            if (is_string($t)) {
                $text .= $t . ' ';
            }
        }
        return $text;
    }

    // ---------------------------------------------------------------
    private function fromDoc(string $path): string
    {
        // Legacy binary .doc — best-effort extraction of readable runs.
        $content = @file_get_contents($path) ?: '';
        // Keep printable ASCII + common UTF-8 letters, collapse the rest
        $content = preg_replace('/[^\P{C}\n\t]+/u', ' ', $content) ?? $content;
        $ascii = preg_replace('/[^\x09\x0A\x20-\x7E\x{0400}-\x{04FF}]+/u', ' ', $content) ?? '';
        // Drop short binary noise tokens
        $parts = preg_split('/\s+/', $ascii);
        $parts = array_filter($parts, fn($w) => mb_strlen($w) >= 2);
        return implode(' ', $parts);
    }

    // ---------------------------------------------------------------
    private function fromPdf(string $path): string
    {
        // Prefer smalot/pdfparser if installed
        if (class_exists(\Smalot\PdfParser\Parser::class)) {
            try {
                $parser = new \Smalot\PdfParser\Parser();
                $pdf = $parser->parseFile($path);
                return $pdf->getText();
            } catch (\Throwable $e) {
                // fall through
            }
        }
        return $this->nativePdfText($path);
    }

    /**
     * Minimal native PDF text extraction: inflate stream objects and
     * pull text from Tj / TJ operators. Works for many uncompressed or
     * FlateDecode PDFs; not a full parser.
     */
    private function nativePdfText(string $path): string
    {
        $data = @file_get_contents($path);
        if ($data === false) {
            return '';
        }

        $text = '';
        // Find all stream...endstream blocks
        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $data, $streams)) {
            foreach ($streams[1] as $stream) {
                $decoded = @gzuncompress($stream);
                if ($decoded === false) {
                    $decoded = @gzinflate(substr($stream, 2)) ?: $stream; // try raw deflate
                }
                $text .= $this->extractPdfOperators($decoded) . "\n";
            }
        }
        if (trim($text) === '') {
            // last resort: operators in raw data
            $text = $this->extractPdfOperators($data);
        }
        return $text;
    }

    private function extractPdfOperators(string $content): string
    {
        $out = '';
        // (text) Tj   and   [(a) (b)] TJ
        if (preg_match_all('/\(((?:[^()\\\\]|\\\\.)*)\)\s*T[jJ]/', $content, $m)) {
            foreach ($m[1] as $s) {
                $out .= $this->unescapePdfString($s) . ' ';
            }
        }
        if (preg_match_all('/\[(.*?)\]\s*TJ/s', $content, $arr)) {
            foreach ($arr[1] as $chunk) {
                if (preg_match_all('/\(((?:[^()\\\\]|\\\\.)*)\)/', $chunk, $mm)) {
                    foreach ($mm[1] as $s) {
                        $out .= $this->unescapePdfString($s);
                    }
                    $out .= ' ';
                }
            }
        }
        return $out;
    }

    private function unescapePdfString(string $s): string
    {
        return strtr($s, [
            '\\n' => "\n", '\\r' => "\r", '\\t' => "\t",
            '\\(' => '(', '\\)' => ')', '\\\\' => '\\',
        ]);
    }

    // ---------------------------------------------------------------
    private function normalize(string $text): string
    {
        $text = preg_replace('/\r\n?/', "\n", $text);
        $text = preg_replace('/[ \t]+/', ' ', $text);
        $text = preg_replace('/\n{3,}/', "\n\n", $text);
        return trim($text);
    }

    public static function wordCount(string $text): int
    {
        $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);
        return count($words);
    }
}
