<?php

namespace Tests\Feature\Storefront;

use App\Models\MediaFile;
use App\Services\Media\ImageUploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DatabaseMediaFallbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_uploaded_image_is_persisted_in_database_and_restored_when_local_disk_is_wiped(): void
    {
        Storage::fake('public');

        $uploader = app(ImageUploadService::class);
        $file = UploadedFile::fake()->image('hero-banner.png', 800, 400);

        $stored = $uploader->store($file, 'banners', ['banner']);
        $path = $stored['path'];

        $this->assertDatabaseHas('media_files', ['path' => $path]);
        Storage::disk('public')->assertExists($path);

        // Simulate Render ephemeral filesystem wipe on sleep/redeploy
        Storage::disk('public')->delete($path);
        Storage::disk('public')->assertMissing($path);

        // Requesting /media/{path} serves the image from DB and self-heals local disk
        $this->get('/media/'.$path)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp');

        Storage::disk('public')->assertExists($path);

        // Deleting removes both disk file and database row
        $uploader->delete($path, $stored['variants']);
        $this->assertSame(0, MediaFile::query()->where('path', $path)->count());
    }

    public function test_media_route_blocks_directory_traversal(): void
    {
        $this->get('/media/../../.env')->assertNotFound();
        $this->get('/media/does-not-exist.webp')->assertNotFound();
    }
}
