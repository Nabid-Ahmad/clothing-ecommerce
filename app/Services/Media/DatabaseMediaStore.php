<?php

namespace App\Services\Media;

use App\Models\MediaFile;
use Illuminate\Support\Facades\Log;
use Throwable;

class DatabaseMediaStore
{
    public function enabled(string $diskName = 'public'): bool
    {
        return $diskName === 'public' && (bool) config('ecommerce.media.persist_in_database', true);
    }

    public function put(string $path, string $binary, string $mimeType = 'image/webp', string $diskName = 'public'): void
    {
        if (! $this->enabled($diskName)) {
            return;
        }

        $cleanPath = ltrim(str_replace('\\', '/', $path), '/');
        if ($cleanPath === '' || str_contains($cleanPath, '..')) {
            return;
        }

        try {
            MediaFile::query()->updateOrCreate(
                ['path' => $cleanPath],
                [
                    'mime_type' => $mimeType,
                    'size' => strlen($binary),
                    'contents' => base64_encode($binary),
                ],
            );
        } catch (Throwable $exception) {
            Log::warning('Failed to persist media file to database.', [
                'path' => $cleanPath,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @param  string|list<string>  $paths
     */
    public function delete(string|array $paths, string $diskName = 'public'): void
    {
        if (! $this->enabled($diskName)) {
            return;
        }

        $cleanPaths = array_values(array_filter(array_map(
            fn (string $p): string => ltrim(str_replace('\\', '/', $p), '/'),
            is_array($paths) ? $paths : [$paths],
        )));

        if ($cleanPaths === []) {
            return;
        }

        try {
            MediaFile::query()->whereIn('path', $cleanPaths)->delete();
        } catch (Throwable $exception) {
            Log::warning('Failed to delete media file from database.', [
                'paths' => $cleanPaths,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @return array{binary: string, mime_type: string}|null
     */
    public function get(string $path): ?array
    {
        $cleanPath = ltrim(str_replace('\\', '/', $path), '/');
        if ($cleanPath === '' || str_contains($cleanPath, '..') || str_contains($cleanPath, "\0")) {
            return null;
        }

        $media = MediaFile::query()->where('path', $cleanPath)->first();
        if ($media === null) {
            return null;
        }

        $binary = base64_decode($media->contents, true);
        if ($binary === false) {
            return null;
        }

        return [
            'binary' => $binary,
            'mime_type' => $media->mime_type ?: 'image/webp',
        ];
    }
}

