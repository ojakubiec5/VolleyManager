<?php

declare(strict_types=1);

namespace App\Security;

use finfo;
use InvalidArgumentException;
use RuntimeException;

class FileUploadService
{
    private const MAX_SIZE_BYTES = 2 * 1024 * 1024; // 2 MB
    private const ALLOWED_MIME_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(
        private readonly string $uploadDir
    ) {
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0775, true);
        }
    }

    /** @param array<string, mixed> $file */
    public function uploadImage(array $file): string
    {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Wystąpił błąd podczas przesyłania pliku.');
        }

        if (($file['size'] ?? 0) > self::MAX_SIZE_BYTES) {
            throw new InvalidArgumentException('Plik jest za duży. Maksymalny rozmiar to 2 MB.');
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            throw new InvalidArgumentException('Nieprawidłowy plik tymczasowy.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($tmpPath);

        if ($mimeType === false || !array_key_exists($mimeType, self::ALLOWED_MIME_TYPES)) {
            throw new InvalidArgumentException('Dozwolone są wyłącznie obrazy JPG, PNG oraz WEBP.');
        }

        $extension = self::ALLOWED_MIME_TYPES[$mimeType];
        $safeFilename = bin2hex(random_bytes(16)) . '.' . $extension;
        $destination = rtrim($this->uploadDir, '/') . '/' . $safeFilename;

        if (!move_uploaded_file($tmpPath, $destination)) {
            throw new RuntimeException('Nie udało się zapisać przesłanego pliku na serwerze.');
        }

        return '/uploads/' . $safeFilename;
    }
}
