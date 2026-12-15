<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;
use Throwable;

class DemoMediaSeeder extends Seeder
{
    /**
     * Curated Unsplash fashion & apparel photography URLs (downloaded locally and converted to WebP).
     *
     * @var array<string, list<string>>
     */
    private array $productPhotos = [
        'ATD-LIN-001' => [
            'https://images.unsplash.com/photo-1596755094514-f87e34085b2c?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1602810318383-e386cc2a3ccf?auto=format&fit=crop&w=900&q=80',
        ],
        'NLM-PNJ-002' => [
            'https://images.unsplash.com/photo-1610030469983-98e550d6193c?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1593030761757-71fae45fa0e7?auto=format&fit=crop&w=900&q=80',
        ],
        'KOR-TEE-003' => [
            'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1583743814966-8936f5b7be1a?auto=format&fit=crop&w=900&q=80',
        ],
        'STB-TRS-004' => [
            'https://images.unsplash.com/photo-1473966968600-fa801b869a1a?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1624378439575-d8705ad7ae80?auto=format&fit=crop&w=900&q=80',
        ],
        'VSM-KMZ-005' => [
            'https://images.unsplash.com/photo-1583391733956-6c78276477e2?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1595777457583-95e059d581b8?auto=format&fit=crop&w=900&q=80',
        ],
        'VSM-DRS-006' => [
            'https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1496747611176-843222e1e57c?auto=format&fit=crop&w=900&q=80',
        ],
        'ATD-OVR-007' => [
            'https://images.unsplash.com/photo-1551028719-00167b16eac5?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1591047139829-d91aecb6caea?auto=format&fit=crop&w=900&q=80',
        ],
        'STB-OXF-008' => [
            'https://images.unsplash.com/photo-1620012253295-c15cc3e65df4?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1598033129183-c4f50c736f10?auto=format&fit=crop&w=900&q=80',
        ],
        'KOR-KNT-009' => [
            'https://images.unsplash.com/photo-1620799140408-edc6dcb6d633?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1576566588028-4147f3842f27?auto=format&fit=crop&w=900&q=80',
        ],
        'ZYR-BLT-010' => [
            'https://images.unsplash.com/photo-1624222247344-550fb60583dc?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=900&q=80',
        ],
        'KOR-CAP-011' => [
            'https://images.unsplash.com/photo-1588850561407-ed78c282e89b?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1556306535-0f09a537f0a3?auto=format&fit=crop&w=900&q=80',
        ],
        'ZYR-TOT-012' => [
            'https://images.unsplash.com/photo-1590874103328-eac38a683ce7?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1544816155-12df9643f363?auto=format&fit=crop&w=900&q=80',
        ],
    ];

    /**
     * @var array<string, string>
     */
    private array $categoryPhotos = [
        'men' => 'https://images.unsplash.com/photo-1490578474895-699cd4e2cf59?auto=format&fit=crop&w=700&q=80',
        'women' => 'https://images.unsplash.com/photo-1483985988355-763728e1935b?auto=format&fit=crop&w=700&q=80',
        'accessories' => 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=700&q=80',
        'winter-edit' => 'https://images.unsplash.com/photo-1539533113208-f6df8cc8b543?auto=format&fit=crop&w=700&q=80',
        'shirts' => 'https://images.unsplash.com/photo-1596755094514-f87e34085b2c?auto=format&fit=crop&w=700&q=80',
        'kameez-tunics' => 'https://images.unsplash.com/photo-1583391733956-6c78276477e2?auto=format&fit=crop&w=700&q=80',
        'leather-belts' => 'https://images.unsplash.com/photo-1624222247344-550fb60583dc?auto=format&fit=crop&w=700&q=80',
        'overshirts' => 'https://images.unsplash.com/photo-1551028719-00167b16eac5?auto=format&fit=crop&w=700&q=80',
    ];

    public function run(): void
    {
        $disk = (string) config('ecommerce.media.disk', 'public');
        $updatedCategories = 0;
        $updatedProducts = 0;

        foreach ($this->categoryPhotos as $slug => $url) {
            $category = Category::query()->where('slug', $slug)->first();
            if ($category === null) {
                continue;
            }

            $binary = $this->downloadPhoto($url);
            if ($binary === null) {
                continue;
            }

            try {
                $path = "categories/photo-{$slug}.webp";
                $encoded = Image::decodeBinary($binary)
                    ->cover(600, 750)
                    ->encodeUsingFileExtension('webp', quality: 84);

                Storage::disk($disk)->put($path, (string) $encoded);
                $category->update(['image_path' => $path]);
                $updatedCategories++;
            } catch (Throwable) {
                continue;
            }
        }

        foreach ($this->productPhotos as $sku => $urls) {
            $product = Product::query()->where('sku', $sku)->with('images')->first();
            if ($product === null) {
                continue;
            }

            $images = $product->images->values();

            foreach ($urls as $idx => $url) {
                $binary = $this->downloadPhoto($url);
                if ($binary === null) {
                    continue;
                }

                try {
                    $base = "products/{$product->id}/photo-".($idx + 1);
                    $detailPath = "{$base}_detail.webp";
                    $cardPath = "{$base}_card.webp";
                    $thumbPath = "{$base}_thumb.webp";

                    Storage::disk($disk)->put(
                        $detailPath,
                        (string) Image::decodeBinary($binary)->cover(800, 1000)->encodeUsingFileExtension('webp', quality: 84),
                    );
                    Storage::disk($disk)->put(
                        $cardPath,
                        (string) Image::decodeBinary($binary)->cover(600, 750)->encodeUsingFileExtension('webp', quality: 82),
                    );
                    Storage::disk($disk)->put(
                        $thumbPath,
                        (string) Image::decodeBinary($binary)->cover(200, 250)->encodeUsingFileExtension('webp', quality: 80),
                    );

                    /** @var ProductImage|null $existing */
                    $existing = $images->get($idx);
                    if ($existing !== null) {
                        $existing->update([
                            'path' => $detailPath,
                            'variants_json' => [
                                'thumb' => $thumbPath,
                                'card' => $cardPath,
                                'detail' => $detailPath,
                            ],
                            'width' => 800,
                            'height' => 1000,
                        ]);
                    } else {
                        ProductImage::query()->create([
                            'product_id' => $product->id,
                            'path' => $detailPath,
                            'variants_json' => [
                                'thumb' => $thumbPath,
                                'card' => $cardPath,
                                'detail' => $detailPath,
                            ],
                            'alt_text' => $product->name,
                            'width' => 800,
                            'height' => 1000,
                            'sort_order' => $idx + 1,
                            'is_primary' => $idx === 0,
                        ]);
                    }
                } catch (Throwable) {
                    continue;
                }
            }

            $updatedProducts++;
        }

        $this->command?->info("Updated {$updatedCategories} category photos and {$updatedProducts} product galleries with real WebP photography.");
    }

    private function downloadPhoto(string $url): ?string
    {
        try {
            $response = Http::timeout(15)->retry(1, 300)->get($url);

            return $response->successful() ? $response->body() : null;
        } catch (Throwable) {
            return null;
        }
    }
}
