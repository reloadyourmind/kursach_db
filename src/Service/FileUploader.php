<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Stores uploaded media inside public/uploads and returns a path
 * relative to the public directory (e.g. "projects/ab12….jpg").
 */
class FileUploader
{
    public function __construct(private readonly string $uploadsDirectory)
    {
    }

    public function upload(UploadedFile $file, string $subDirectory = ''): string
    {
        $extension = $file->guessExtension() ?: 'bin';
        $fileName = bin2hex(random_bytes(16)).'.'.$extension;

        $subDirectory = trim($subDirectory, '/');
        $targetDirectory = rtrim($this->uploadsDirectory, '/')
            .($subDirectory !== '' ? '/'.$subDirectory : '');

        if (!is_dir($targetDirectory)) {
            mkdir($targetDirectory, 0o775, true);
        }

        $file->move($targetDirectory, $fileName);

        return ($subDirectory !== '' ? $subDirectory.'/' : '').$fileName;
    }

    public function remove(?string $relativePath): void
    {
        if ($relativePath === null || trim($relativePath) === '') {
            return;
        }

        $path = rtrim($this->uploadsDirectory, '/').'/'.ltrim($relativePath, '/');
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
