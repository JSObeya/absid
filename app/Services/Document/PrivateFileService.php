<?php

namespace App\Services\Document;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class PrivateFileService
{
    /**
     * Validate and store a sensitive file strictly on the private disk.
     *
     * @return array{path: string, mime: string, size: int, original_name: string, sha256: string}
     */
    public function store(UploadedFile $file, string $directory, ?array $allowedMimes = null, ?int $maxKb = null): array
    {
        $allowedMimes ??= config('absid.uploads.allowed_mimes', ['application/pdf', 'image/jpeg', 'image/png']);
        $allowedExtensions = config('absid.uploads.allowed_extensions', ['pdf', 'jpg', 'jpeg', 'png']);
        $maxBytes = ($maxKb ?? config('absid.uploads.max_kb', 5120)) * 1024;

        if (! $file->isValid()) {
            throw new InvalidArgumentException('Uploaded file is corrupted or incomplete.');
        }

        if ($file->getSize() > $maxBytes) {
            throw new InvalidArgumentException('File exceeds the maximum permitted size.');
        }

        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, $allowedExtensions, true)) {
            throw new InvalidArgumentException('File extension is not permitted. Only PDF, JPG, and PNG are allowed.');
        }

        // Guard against dangerous double extensions (e.g. shell.php.jpg)
        $baseName = strtolower($file->getClientOriginalName());
        if (preg_match('/\.(php|phtml|phar|exe|sh|bat|cmd|js|html|htm|svg)\./i', $baseName)) {
            throw new InvalidArgumentException('Suspicious filename rejected.');
        }

        $detectedMime = $file->getMimeType();
        if (! in_array($detectedMime, $allowedMimes, true)) {
            throw new InvalidArgumentException('File MIME type does not match an allowed document format.');
        }

        $safeDirectory = trim($directory, '/');
        $randomName = Str::uuid()->toString().'.'.$extension;
        $storedPath = $file->storeAs($safeDirectory, $randomName, 'private');

        if (! $storedPath) {
            throw new InvalidArgumentException('Failed to store file securely.');
        }

        $fullPath = Storage::disk('private')->path($storedPath);
        $hash = is_file($fullPath) ? hash_file('sha256', $fullPath) : null;

        return [
            'path' => $storedPath,
            'mime' => (string) $detectedMime,
            'size' => (int) $file->getSize(),
            'original_name' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
            'sha256' => (string) $hash,
        ];
    }

    public function deleteIfExists(?string $path): void
    {
        if ($path && Storage::disk('private')->exists($path)) {
            Storage::disk('private')->delete($path);
        }
    }
}
