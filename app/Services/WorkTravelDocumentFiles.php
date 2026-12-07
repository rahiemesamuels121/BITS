<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class WorkTravelDocumentFiles
{
    private const array MIME_EXTENSIONS = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** @return array{available: bool, mime_type: string|null, size: int|null, previewable: bool} */
    public function metadata(?string $path): array
    {
        $available = $this->isSafePath($path) && Storage::disk('local')->exists($path);
        $mime = $available ? (Storage::disk('local')->mimeType($path) ?: null) : null;

        return ['available' => $available, 'mime_type' => $mime,
            'size' => $available ? Storage::disk('local')->size($path) : null,
            'previewable' => isset(self::MIME_EXTENSIONS[$mime ?? ''])];
    }

    public function stream(?string $path, bool $download = false, string $name = 'application-document'): StreamedResponse
    {
        $metadata = $this->metadata($path);
        abort_unless($metadata['available'], 404);
        abort_unless($download || $metadata['previewable'], 415, 'Download this document to review it.');
        $extension = self::MIME_EXTENSIONS[$metadata['mime_type'] ?? ''] ?? 'bin';

        return Storage::disk('local')->response($path, $name.'.'.$extension, [
            'Content-Type' => $metadata['previewable'] ? $metadata['mime_type'] : 'application/octet-stream',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ], $download ? 'attachment' : 'inline');
    }

    /** @param array<int, string> $paths */
    public function delete(array $paths): void
    {
        $paths = array_values(array_filter($paths, fn (string $path): bool => $this->isSafePath($path)));
        if ($paths === []) {
            return;
        }
        try {
            if (! Storage::disk('local')->delete($paths)) {
                report(new RuntimeException('Work & Travel document cleanup could not be completed.'));
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function isSafePath(?string $path): bool
    {
        return $path !== null && (str_starts_with($path, 'work-travel/') || str_starts_with($path, 'private/'))
            && ! str_contains($path, '..') && ! str_contains($path, '\\') && ! str_contains($path, "\0");
    }
}
