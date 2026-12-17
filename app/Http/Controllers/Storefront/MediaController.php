<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Services\Media\DatabaseMediaStore;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Throwable;

class MediaController extends Controller
{
    public function __construct(private readonly DatabaseMediaStore $databaseMedia) {}

    public function show(string $path): Response
    {
        $cleanPath = ltrim(str_replace('\\', '/', $path), '/');

        if ($cleanPath === '' || str_contains($cleanPath, '..') || str_contains($cleanPath, "\0")) {
            abort(404);
        }

        // Serve from local disk if it exists
        if (Storage::disk('public')->exists($cleanPath)) {
            $binary = (string) Storage::disk('public')->get($cleanPath);
            $mime = Storage::disk('public')->mimeType($cleanPath) ?: 'application/octet-stream';

            return response($binary, 200, [
                'Content-Type' => $mime,
                'Cache-Control' => 'public, max-age=31536000, immutable',
            ]);
        }

        // Fallback to PostgreSQL/MySQL media_files table & self-heal local cache
        $stored = $this->databaseMedia->get($cleanPath);
        if ($stored === null) {
            abort(404);
        }

        try {
            Storage::disk('public')->put($cleanPath, $stored['binary']);
        } catch (Throwable) {
            // Serving from database directly even if disk write fails
        }

        return response($stored['binary'], 200, [
            'Content-Type' => $stored['mime_type'],
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}

