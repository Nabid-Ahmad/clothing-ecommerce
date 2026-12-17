<?php

namespace App\Services\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;
use InvalidArgumentException;
use Throwable;

class ImageUploadService
{
    public function __construct(private readonly ?DatabaseMediaStore $databaseMedia = null) {}

    /**
     * Securely validate, sanitize (re-encode to WebP to strip EXIF/payloads), and store an uploaded image.
     *
     * @param  list<string>  $variantKeys
     * @return array{path: string, width: int, height: int, variants: array<string, string>}
     */
    public function store(
        UploadedFile $file,
        string $directory = 'uploads',
        array $variantKeys = ['thumb', 'card'],
        ?string $disk = null,
    ): array {
        $this->validateFile($file);

        $diskName = $disk ?? (string) config('ecommerce.media.disk', 'public');
        $quality = (int) config('ecommerce.media.webp_quality', 82);
        $baseName = (string) Str::ulid();
        $cleanDir = trim($directory, '/');
        $primaryPath = "{$cleanDir}/{$baseName}.webp";

        try {
            $image = Image::decodePath($file->getRealPath());
            $width = $image->width();
            $height = $image->height();

            $encodedBinary = (string) $image->encodeUsingFileExtension('webp', quality: $quality);
            Storage::disk($diskName)->put($primaryPath, $encodedBinary);
            $this->mediaStore()->put($primaryPath, $encodedBinary, 'image/webp', $diskName);

            $variants = [];
            /** @var array<string, array{0: int, 1: int}> $configuredSizes */
            $configuredSizes = config('ecommerce.media.sizes', []);

            foreach ($variantKeys as $variantKey) {
                if (! isset($configuredSizes[$variantKey])) {
                    continue;
                }

                [$targetWidth, $targetHeight] = $configuredSizes[$variantKey];
                $variantImage = Image::decodePath($file->getRealPath())
                    ->scaleDown(width: $targetWidth, height: $targetHeight);

                $variantPath = "{$cleanDir}/{$baseName}_{$variantKey}.webp";
                $variantBinary = (string) $variantImage->encodeUsingFileExtension('webp', quality: $quality);
                Storage::disk($diskName)->put($variantPath, $variantBinary);
                $this->mediaStore()->put($variantPath, $variantBinary, 'image/webp', $diskName);

                $variants[$variantKey] = $variantPath;
            }

            return [
                'path' => $primaryPath,
                'width' => $width,
                'height' => $height,
                'variants' => $variants,
            ];
        } catch (Throwable $exception) {
            Log::channel('uploads')->error('Image upload processing failed.', [
                'directory' => $cleanDir,
                'mime' => $file->getMimeType(),
                'error' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    /**
     * @param  array<string, string>  $variants
     */
    public function delete(string $primaryPath, array $variants = [], ?string $disk = null): void
    {
        $diskName = $disk ?? (string) config('ecommerce.media.disk', 'public');
        $paths = array_values(array_filter(array_merge([$primaryPath], array_values($variants))));

        if ($paths !== []) {
            Storage::disk($diskName)->delete($paths);
            $this->mediaStore()->delete($paths, $diskName);
        }
    }

    private function mediaStore(): DatabaseMediaStore
    {
        return $this->databaseMedia ?? app(DatabaseMediaStore::class);
    }

    private function validateFile(UploadedFile $file): void
    {
        if (! $file->isValid()) {
            throw new InvalidArgumentException('Uploaded file is not valid.');
        }

        $maxBytes = ((int) config('ecommerce.media.max_upload_kb', 5120)) * 1024;
        if ($file->getSize() > $maxBytes) {
            throw new InvalidArgumentException('Uploaded image exceeds the maximum allowed file size.');
        }

        $detectedMime = $file->getMimeType();
        /** @var list<string> $allowedMimes */
        $allowedMimes = config('ecommerce.media.allowed_mimes', ['image/jpeg', 'image/png', 'image/webp']);

        if (! in_array($detectedMime, $allowedMimes, true)) {
            Log::channel('security')->warning('Blocked disallowed image MIME type upload.', [
                'detected_mime' => $detectedMime,
                'original_name' => $file->getClientOriginalName(),
            ]);

            throw new InvalidArgumentException('Unsupported image file type.');
        }
    }
}
