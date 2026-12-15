<?php

namespace Tests\Feature\Foundation;

use App\Enums\SettingType;
use App\Models\CustomerAddress;
use App\Models\CustomerProfile;
use App\Models\User;
use App\Services\Media\ImageUploadService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class FoundationServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_relationships_and_cascade_integrity_work(): void
    {
        $customer = User::factory()->customer()->create();
        $profile = CustomerProfile::factory()->for($customer)->create();
        $address = CustomerAddress::factory()->for($customer)->create([
            'is_default_shipping' => true,
        ]);

        $customer->load(['customerProfile', 'addresses']);

        $this->assertTrue($customer->customerProfile->is($profile));
        $this->assertCount(1, $customer->addresses);
        $this->assertTrue($customer->addresses->first()->is($address));
    }

    public function test_settings_service_supports_typed_and_encrypted_values(): void
    {
        $service = app(SettingsService::class);

        $service->set('store', 'free_shipping_threshold', 3000, SettingType::Integer);
        $service->set('store', 'guest_checkout_enabled', true, SettingType::Boolean);
        $service->set('payment', 'bkash_secret', 'top-secret-key', SettingType::Encrypted);

        $this->assertSame(3000, $service->get('store.free_shipping_threshold'));
        $this->assertTrue($service->get('store.guest_checkout_enabled'));
        $this->assertSame('top-secret-key', $service->get('payment.bkash_secret'));

        $this->assertDatabaseMissing('settings', [
            'group' => 'payment',
            'key' => 'bkash_secret',
            'value' => 'top-secret-key',
        ]);
    }

    public function test_image_upload_service_sanitizes_to_webp_generates_variants_and_deletes(): void
    {
        Storage::fake('public');

        $service = app(ImageUploadService::class);
        $file = UploadedFile::fake()->image('shirt.jpg', 800, 1000);

        $result = $service->store($file, 'test-uploads', ['thumb', 'card'], 'public');

        $this->assertStringEndsWith('.webp', $result['path']);
        $this->assertSame(800, $result['width']);
        $this->assertSame(1000, $result['height']);
        $this->assertArrayHasKey('thumb', $result['variants']);
        $this->assertArrayHasKey('card', $result['variants']);

        Storage::disk('public')->assertExists($result['path']);
        Storage::disk('public')->assertExists($result['variants']['thumb']);
        Storage::disk('public')->assertExists($result['variants']['card']);

        $service->delete($result['path'], $result['variants'], 'public');

        Storage::disk('public')->assertMissing($result['path']);
        Storage::disk('public')->assertMissing($result['variants']['thumb']);
    }

    public function test_image_upload_service_rejects_non_image_files(): void
    {
        Storage::fake('public');

        $service = app(ImageUploadService::class);
        $malicious = UploadedFile::fake()->createWithContent('shell.php', '<?php echo "hi";');

        $this->expectException(InvalidArgumentException::class);
        $service->store($malicious, 'test-uploads', ['thumb'], 'public');
    }
}
