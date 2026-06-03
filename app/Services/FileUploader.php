<?php

namespace App\Services;

use App\Core\Config;

/**
 * Validates and stores uploaded documents securely.
 */
class FileUploader
{
    private array $errors = [];

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        return $this->errors[0] ?? null;
    }

    /**
     * Validate & move an uploaded file.
     *
     * @param array  $file      $_FILES entry
     * @param string $subdir    relative subdirectory under the upload path
     * @return array|null        ['path' => storage-relative, 'abs' => absolute, 'name', 'type', 'size'] or null on failure
     */
    public function store(array $file, string $subdir = 'submissions'): ?array
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            $this->errors[] = "Noto'g'ri fayl yuborildi.";
            return null;
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $this->errors[] = $this->uploadErrorMessage($file['error']);
            return null;
        }

        $maxSize = (int) Config::get('upload.max_size', 20971520);
        if ($file['size'] > $maxSize) {
            $this->errors[] = 'Fayl hajmi juda katta (maks: ' . round($maxSize / 1048576) . ' MB).';
            return null;
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExt = Config::get('upload.allowed_ext', ['pdf', 'docx', 'doc', 'txt']);
        if (!in_array($ext, $allowedExt, true)) {
            $this->errors[] = "Ruxsat etilmagan format. Faqat: " . strtoupper(implode(', ', $allowedExt)) . ".";
            return null;
        }

        // MIME check (best-effort)
        $mime = $this->detectMime($file['tmp_name']);
        $allowedMime = Config::get('upload.allowed_mime', []);
        if ($mime && $allowedMime && !in_array($mime, $allowedMime, true)) {
            // Allow text/plain detected as application/octet-stream for some envs
            if (!($ext === 'txt' && str_contains($mime, 'text'))) {
                // Don't hard-block on MIME for .doc which is often octet-stream; only warn-block on mismatch
                if (!in_array($ext, ['doc', 'docx'], true)) {
                    $this->errors[] = "Fayl turi mosligi tasdiqlanmadi ({$mime}).";
                    return null;
                }
            }
        }

        // Build destination
        $baseDir = BASE_PATH . DIRECTORY_SEPARATOR . trim(Config::get('upload.path', 'storage/uploads'), '/\\');
        $destDir = $baseDir . DIRECTORY_SEPARATOR . $subdir;
        if (!is_dir($destDir) && !mkdir($destDir, 0775, true) && !is_dir($destDir)) {
            $this->errors[] = "Saqlash papkasini yaratib bo'lmadi.";
            return null;
        }

        $safeName = bin2hex(random_bytes(8)) . '_' . time() . '.' . $ext;
        $absPath  = $destDir . DIRECTORY_SEPARATOR . $safeName;

        if (!move_uploaded_file($file['tmp_name'], $absPath)) {
            // Fallback for non-HTTP contexts (rare); normally move_uploaded_file is required
            if (!@rename($file['tmp_name'], $absPath)) {
                $this->errors[] = "Faylni saqlab bo'lmadi.";
                return null;
            }
        }

        $relPath = trim(Config::get('upload.path', 'storage/uploads'), '/\\') . '/' . $subdir . '/' . $safeName;

        return [
            'path' => str_replace('\\', '/', $relPath),
            'abs'  => $absPath,
            'name' => $file['name'],
            'type' => $ext,
            'size' => (int) $file['size'],
        ];
    }

    private function detectMime(string $tmp): ?string
    {
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $tmp);
            finfo_close($finfo);
            return $mime ?: null;
        }
        return null;
    }

    private function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Fayl hajmi ruxsat etilgan chegaradan oshdi.',
            UPLOAD_ERR_PARTIAL    => 'Fayl to\'liq yuklanmadi.',
            UPLOAD_ERR_NO_FILE    => 'Fayl tanlanmadi.',
            UPLOAD_ERR_NO_TMP_DIR => 'Vaqtinchalik papka topilmadi.',
            UPLOAD_ERR_CANT_WRITE => 'Diskka yozib bo\'lmadi.',
            default               => 'Faylni yuklashda xatolik.',
        };
    }
}
