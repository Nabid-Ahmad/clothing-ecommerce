<?php

namespace Database\Seeders;

use App\Actions\Inventory\AdjustStockAction;
use App\Enums\AttributeDisplayType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PaymentTransactionStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockMovementType;
use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Brand;
use App\Models\Category;
use App\Models\CustomerAddress;
use App\Models\CustomerProfile;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Catalog\CategoryTreeService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('user_type', UserType::Admin)->first();
        $adjustStock = app(AdjustStockAction::class);

        // 1. Brands
        $brandNames = [
            'Atelier Dhaka',
            'Noor Loom',
            'Studio Bengal',
            'Kora Essentials',
            'Vastra Minimal',
            'Zayr Craft',
        ];
        $brands = [];
        foreach ($brandNames as $idx => $name) {
            $brands[$name] = Brand::query()->updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'description' => "{$name} crafts contemporary minimal apparel tailored for comfort and durability.",
                    'is_featured' => true,
                    'is_active' => true,
                    'sort_order' => $idx + 1,
                ],
            );
        }

        // 2. Nested Categories
        $categoryTree = [
            'Men' => [
                'featured' => true,
                'palette' => [[24, 24, 27], [63, 63, 70]],
                'children' => ['Shirts', 'Panjabi', 'T-Shirts', 'Trousers'],
            ],
            'Women' => [
                'featured' => true,
                'palette' => [[120, 113, 108], [168, 162, 158]],
                'children' => ['Kameez & Tunics', 'Linen Dresses', 'Scarves'],
            ],
            'Accessories' => [
                'featured' => true,
                'palette' => [[68, 64, 60], [120, 113, 108]],
                'children' => ['Leather Belts', 'Caps', 'Tote Bags'],
            ],
            'Winter Edit' => [
                'featured' => true,
                'palette' => [[30, 41, 59], [71, 85, 105]],
                'children' => ['Overshirts', 'Knitwear'],
            ],
        ];

        $categories = [];
        $sort = 1;
        foreach ($categoryTree as $parentName => $cfg) {
            $parentSlug = Str::slug($parentName);
            $catImg = $this->generateEditorialWebp("categories/demo-{$parentSlug}.webp", 600, 750, $cfg['palette'][0], $cfg['palette'][1], $parentName, 'COLLECTION');

            $parent = Category::query()->updateOrCreate(
                ['slug' => $parentSlug],
                [
                    'name' => $parentName,
                    'description' => "Explore our curated {$parentName} collection.",
                    'image_path' => $catImg,
                    'image_alt' => "{$parentName} Apparel Collection",
                    'is_featured' => $cfg['featured'],
                    'is_active' => true,
                    'sort_order' => $sort++,
                ],
            );
            $categories[$parentName] = $parent;

            foreach ($cfg['children'] as $cIdx => $childName) {
                $childSlug = Str::slug($childName);
                $childImg = $this->generateEditorialWebp("categories/demo-{$childSlug}.webp", 600, 750, $cfg['palette'][1], $cfg['palette'][0], $childName, strtoupper($parentName));

                $categories[$childName] = Category::query()->updateOrCreate(
                    ['slug' => $childSlug],
                    [
                        'parent_id' => $parent->id,
                        'name' => $childName,
                        'description' => "Minimal {$childName} crafted for everyday wear.",
                        'image_path' => $childImg,
                        'image_alt' => $childName,
                        'is_featured' => $cIdx === 0,
                        'is_active' => true,
                        'sort_order' => $cIdx + 1,
                    ],
                );
            }
        }

        // 3. Attributes & Values
        $sizeAttr = Attribute::query()->updateOrCreate(
            ['slug' => 'size'],
            ['name' => 'Size', 'display_type' => AttributeDisplayType::TextButton, 'is_variation' => true, 'is_filterable' => true, 'sort_order' => 1],
        );
        $sizes = [];
        foreach (['S', 'M', 'L', 'XL', 'XXL'] as $idx => $s) {
            $sizes[$s] = AttributeValue::query()->updateOrCreate(
                ['attribute_id' => $sizeAttr->id, 'slug' => Str::slug($s)],
                ['value' => $s, 'sort_order' => $idx + 1],
            );
        }

        $colorAttr = Attribute::query()->updateOrCreate(
            ['slug' => 'color'],
            ['name' => 'Color', 'display_type' => AttributeDisplayType::ColorSwatch, 'is_variation' => true, 'is_filterable' => true, 'sort_order' => 2],
        );
        $colors = [];
        foreach ([
            'Midnight Black' => '#111111',
            'Ivory White' => '#F5F5F0',
            'Deep Navy' => '#1E293B',
            'Olive Green' => '#3F6212',
            'Sand Beige' => '#D6C7B2',
            'Terracotta' => '#9A3412',
        ] as $cName => $hex) {
            $colors[$cName] = AttributeValue::query()->updateOrCreate(
                ['attribute_id' => $colorAttr->id, 'slug' => Str::slug($cName)],
                ['value' => $cName, 'color_hex' => $hex],
            );
        }

        $fabricAttr = Attribute::query()->updateOrCreate(
            ['slug' => 'fabric'],
            ['name' => 'Fabric', 'display_type' => AttributeDisplayType::Select, 'is_variation' => false, 'is_filterable' => true, 'sort_order' => 3],
        );
        $fabrics = [];
        foreach (['100% Cotton', 'Pure Linen', 'Oxford Weave', 'Brushed Twill', 'Full-Grain Leather'] as $f) {
            $fabrics[$f] = AttributeValue::query()->updateOrCreate(
                ['attribute_id' => $fabricAttr->id, 'slug' => Str::slug($f)],
                ['value' => $f],
            );
        }

        // 4. 12 Realistic Products (Variable + Simple)
        $catalogItems = [
            [
                'name' => 'Relaxed Pure Linen Shirt',
                'sku' => 'ATD-LIN-001',
                'type' => ProductType::Variable,
                'category' => 'Shirts',
                'brand' => 'Atelier Dhaka',
                'fabric' => 'Pure Linen',
                'regular_price' => 2490,
                'sale_price' => 2150,
                'cost_price' => 1150,
                'featured' => true,
                'sales' => 42,
                'short' => 'Breathable 100% European-weave linen shirt with a clean camp collar and relaxed drape.',
                'palette' => [[214, 199, 178], [168, 152, 130]],
                'palette2' => [[30, 41, 59], [51, 65, 85]],
                'variants' => [
                    ['color' => 'Sand Beige', 'size' => 'M', 'stock' => 14],
                    ['color' => 'Sand Beige', 'size' => 'L', 'stock' => 18],
                    ['color' => 'Deep Navy', 'size' => 'L', 'stock' => 10],
                    ['color' => 'Ivory White', 'size' => 'XL', 'stock' => 8],
                ],
            ],
            [
                'name' => 'Minimal Mandarin Collar Panjabi',
                'sku' => 'NLM-PNJ-002',
                'type' => ProductType::Variable,
                'category' => 'Panjabi',
                'brand' => 'Noor Loom',
                'fabric' => '100% Cotton',
                'regular_price' => 3290,
                'sale_price' => 2890,
                'cost_price' => 1450,
                'featured' => true,
                'sales' => 65,
                'short' => 'Crisp long-staple cotton panjabi with concealed placket and tailored side slits.',
                'palette' => [[24, 24, 27], [52, 52, 60]],
                'palette2' => [[228, 224, 214], [190, 184, 170]],
                'variants' => [
                    ['color' => 'Midnight Black', 'size' => 'M', 'stock' => 12],
                    ['color' => 'Midnight Black', 'size' => 'L', 'stock' => 20],
                    ['color' => 'Ivory White', 'size' => 'L', 'stock' => 15],
                    ['color' => 'Ivory White', 'size' => 'XL', 'stock' => 9],
                ],
            ],
            [
                'name' => 'Heavyweight Supima Crew Tee',
                'sku' => 'KOR-TEE-003',
                'type' => ProductType::Variable,
                'category' => 'T-Shirts',
                'brand' => 'Kora Essentials',
                'fabric' => '100% Cotton',
                'regular_price' => 1190,
                'sale_price' => null,
                'cost_price' => 480,
                'featured' => true,
                'sales' => 94,
                'short' => '240 GSM combed Supima cotton t-shirt with structured rib neckline and boxy minimal fit.',
                'palette' => [[63, 98, 18], [94, 128, 45]],
                'palette2' => [[24, 24, 27], [63, 63, 70]],
                'variants' => [
                    ['color' => 'Olive Green', 'size' => 'S', 'stock' => 10],
                    ['color' => 'Olive Green', 'size' => 'M', 'stock' => 22],
                    ['color' => 'Midnight Black', 'size' => 'L', 'stock' => 25],
                    ['color' => 'Ivory White', 'size' => 'XL', 'stock' => 14],
                ],
            ],
            [
                'name' => 'Tailored Pleated Chino Trouser',
                'sku' => 'STB-TRS-004',
                'type' => ProductType::Variable,
                'category' => 'Trousers',
                'brand' => 'Studio Bengal',
                'fabric' => 'Brushed Twill',
                'regular_price' => 2690,
                'sale_price' => 2290,
                'cost_price' => 1180,
                'featured' => false,
                'sales' => 38,
                'short' => 'Single-pleat tapered chino in brushed stretch twill for effortless weekday tailoring.',
                'palette' => [[45, 55, 72], [74, 85, 104]],
                'palette2' => [[180, 165, 145], [140, 125, 105]],
                'variants' => [
                    ['color' => 'Deep Navy', 'size' => 'M', 'stock' => 11],
                    ['color' => 'Deep Navy', 'size' => 'L', 'stock' => 15],
                    ['color' => 'Sand Beige', 'size' => 'L', 'stock' => 9],
                ],
            ],
            [
                'name' => 'Handloom Cotton Tunic Kameez',
                'sku' => 'VSM-KMZ-005',
                'type' => ProductType::Variable,
                'category' => 'Kameez & Tunics',
                'brand' => 'Vastra Minimal',
                'fabric' => '100% Cotton',
                'regular_price' => 2850,
                'sale_price' => 2450,
                'cost_price' => 1200,
                'featured' => true,
                'sales' => 53,
                'short' => 'Lightweight handloom tunic featuring tonal minimal embroidery and soft A-line silhouette.',
                'palette' => [[154, 52, 18], [194, 88, 50]],
                'palette2' => [[214, 199, 178], [180, 164, 142]],
                'variants' => [
                    ['color' => 'Terracotta', 'size' => 'S', 'stock' => 12],
                    ['color' => 'Terracotta', 'size' => 'M', 'stock' => 16],
                    ['color' => 'Sand Beige', 'size' => 'L', 'stock' => 11],
                ],
            ],
            [
                'name' => 'Breezy Linen Midi Dress',
                'sku' => 'VSM-DRS-006',
                'type' => ProductType::Variable,
                'category' => 'Linen Dresses',
                'brand' => 'Vastra Minimal',
                'fabric' => 'Pure Linen',
                'regular_price' => 3490,
                'sale_price' => null,
                'cost_price' => 1550,
                'featured' => true,
                'sales' => 31,
                'short' => 'Sun-ready pure linen midi dress with hidden side pockets and detachable waist tie.',
                'palette' => [[225, 220, 210], [186, 179, 168]],
                'palette2' => [[63, 98, 18], [94, 128, 45]],
                'variants' => [
                    ['color' => 'Ivory White', 'size' => 'S', 'stock' => 8],
                    ['color' => 'Ivory White', 'size' => 'M', 'stock' => 14],
                    ['color' => 'Olive Green', 'size' => 'L', 'stock' => 7],
                ],
            ],
            [
                'name' => 'Structured Twill Overshirt',
                'sku' => 'ATD-OVR-007',
                'type' => ProductType::Variable,
                'category' => 'Overshirts',
                'brand' => 'Atelier Dhaka',
                'fabric' => 'Brushed Twill',
                'regular_price' => 3690,
                'sale_price' => 3190,
                'cost_price' => 1680,
                'featured' => true,
                'sales' => 29,
                'short' => 'Layering overshirt in heavy brushed twill with dual chest pockets and matte horn buttons.',
                'palette' => [[30, 41, 59], [15, 23, 42]],
                'palette2' => [[63, 98, 18], [45, 72, 14]],
                'variants' => [
                    ['color' => 'Deep Navy', 'size' => 'M', 'stock' => 9],
                    ['color' => 'Deep Navy', 'size' => 'L', 'stock' => 13],
                    ['color' => 'Olive Green', 'size' => 'XL', 'stock' => 6],
                ],
            ],
            [
                'name' => 'Oxford Button-Down Studio Shirt',
                'sku' => 'STB-OXF-008',
                'type' => ProductType::Variable,
                'category' => 'Shirts',
                'brand' => 'Studio Bengal',
                'fabric' => 'Oxford Weave',
                'regular_price' => 2190,
                'sale_price' => null,
                'cost_price' => 980,
                'featured' => false,
                'sales' => 47,
                'short' => 'Timeless Oxford weave shirt washed for immediate softness and clean smart-casual structure.',
                'palette' => [[236, 234, 228], [206, 203, 195]],
                'palette2' => [[30, 41, 59], [51, 65, 85]],
                'variants' => [
                    ['color' => 'Ivory White', 'size' => 'M', 'stock' => 15],
                    ['color' => 'Ivory White', 'size' => 'L', 'stock' => 18],
                    ['color' => 'Deep Navy', 'size' => 'XL', 'stock' => 10],
                ],
            ],
            [
                'name' => 'Fine Merino Crew Knit',
                'sku' => 'KOR-KNT-009',
                'type' => ProductType::Variable,
                'category' => 'Knitwear',
                'brand' => 'Kora Essentials',
                'fabric' => '100% Cotton',
                'regular_price' => 2990,
                'sale_price' => 2590,
                'cost_price' => 1350,
                'featured' => false,
                'sales' => 22,
                'short' => 'Lightweight fine-gauge knit pullover ideal for mild Dhaka winter evenings.',
                'palette' => [[68, 64, 60], [105, 99, 93]],
                'palette2' => [[24, 24, 27], [55, 55, 62]],
                'variants' => [
                    ['color' => 'Sand Beige', 'size' => 'M', 'stock' => 10],
                    ['color' => 'Midnight Black', 'size' => 'L', 'stock' => 12],
                ],
            ],
            [
                'name' => 'Full-Grain Minimal Leather Belt',
                'sku' => 'ZYR-BLT-010',
                'type' => ProductType::Simple,
                'category' => 'Leather Belts',
                'brand' => 'Zayr Craft',
                'fabric' => 'Full-Grain Leather',
                'regular_price' => 1490,
                'sale_price' => 1250,
                'cost_price' => 620,
                'featured' => false,
                'sales' => 58,
                'stock' => 24,
                'short' => 'Vegetable-tanned full-grain leather belt finished with a brushed gunmetal buckle.',
                'palette' => [[41, 37, 36], [87, 83, 78]],
                'palette2' => [[120, 53, 15], [154, 78, 35]],
            ],
            [
                'name' => 'Unstructured Cotton Twill Cap',
                'sku' => 'KOR-CAP-011',
                'type' => ProductType::Simple,
                'category' => 'Caps',
                'brand' => 'Kora Essentials',
                'fabric' => 'Brushed Twill',
                'regular_price' => 790,
                'sale_price' => null,
                'cost_price' => 310,
                'featured' => false,
                'sales' => 71,
                'stock' => 35,
                'short' => 'Six-panel washed cotton twill cap with tonal metal clasp and curved brim.',
                'palette' => [[24, 24, 27], [63, 63, 70]],
                'palette2' => [[63, 98, 18], [94, 128, 45]],
            ],
            [
                'name' => 'Heavy Canvas Studio Tote Bag',
                'sku' => 'ZYR-TOT-012',
                'type' => ProductType::Simple,
                'category' => 'Tote Bags',
                'brand' => 'Zayr Craft',
                'fabric' => '100% Cotton',
                'regular_price' => 1350,
                'sale_price' => 1090,
                'cost_price' => 540,
                'featured' => true,
                'sales' => 44,
                'stock' => 19,
                'short' => '16oz natural canvas everyday tote with reinforced straps and interior laptop sleeve.',
                'palette' => [[226, 220, 208], [186, 178, 164]],
                'palette2' => [[41, 37, 36], [87, 83, 78]],
            ],
        ];

        $createdProducts = [];

        foreach ($catalogItems as $item) {
            $slug = Str::slug($item['name']);
            $existing = Product::withTrashed()->where('sku', $item['sku'])->first();

            if ($existing !== null) {
                $createdProducts[] = $existing;

                continue;
            }

            $product = Product::query()->create([
                'category_id' => $categories[$item['category']]->id,
                'brand_id' => $brands[$item['brand']]->id,
                'product_type' => $item['type'],
                'name' => $item['name'],
                'slug' => $slug,
                'sku' => $item['sku'],
                'short_description' => $item['short'],
                'description' => "{$item['short']}\n\nDesigned with a focus on everyday versatility, breathable natural fibers, and enduring minimal tailoring. Machine wash cold on gentle cycle and hang dry in shade.",
                'regular_price' => $item['regular_price'],
                'sale_price' => $item['sale_price'],
                'cost_price' => $item['cost_price'],
                'stock_quantity' => 0,
                'low_stock_threshold' => 5,
                'track_inventory' => true,
                'allow_backorder' => false,
                'weight_grams' => 320,
                'is_featured' => $item['featured'],
                'status' => ProductStatus::Published,
                'published_at' => now()->subDays(rand(1, 20)),
                'sales_count' => $item['sales'],
            ]);

            // Attach fabric specification
            if (isset($fabrics[$item['fabric']])) {
                $product->attributeValues()->attach($fabrics[$item['fabric']]->id, ['attribute_id' => $fabricAttr->id]);
            }

            // SEO metadata
            $product->syncSeoMeta([
                'meta_title' => "{$product->name} | {$item['brand']}",
                'meta_description' => $item['short'],
            ]);

            // Generate 2 crisp editorial WebP images (front + hover/detail)
            $img1 = $this->generateProductImageSet($product, 'front', $item['palette'][0], $item['palette'][1], $item['name'], strtoupper($item['brand']));
            $img2 = $this->generateProductImageSet($product, 'detail', $item['palette2'][0], $item['palette2'][1], $item['name'], 'STUDIO DETAIL');

            ProductImage::query()->create([
                'product_id' => $product->id,
                'path' => $img1['path'],
                'variants_json' => $img1['variants'],
                'alt_text' => "{$product->name} — Front View",
                'width' => 800,
                'height' => 1000,
                'sort_order' => 1,
                'is_primary' => true,
            ]);

            ProductImage::query()->create([
                'product_id' => $product->id,
                'path' => $img2['path'],
                'variants_json' => $img2['variants'],
                'alt_text' => "{$product->name} — Detail View",
                'width' => 800,
                'height' => 1000,
                'sort_order' => 2,
                'is_primary' => false,
            ]);

            // Stock & Variants via AdjustStockAction
            if ($item['type'] === ProductType::Simple) {
                $adjustStock->execute(
                    product: $product,
                    type: StockMovementType::StockIn,
                    quantity: (int) ($item['stock'] ?? 15),
                    actor: $admin,
                    reason: 'Demo opening stock',
                    unitCost: (float) $item['cost_price'],
                );
            } else {
                foreach ($item['variants'] as $vIdx => $vCfg) {
                    $cVal = $colors[$vCfg['color']];
                    $sVal = $sizes[$vCfg['size']];
                    $vSku = $item['sku'].'-'.strtoupper(substr(Str::slug($vCfg['color']), 0, 3)).'-'.$vCfg['size'];

                    $variant = ProductVariant::query()->create([
                        'product_id' => $product->id,
                        'sku' => $vSku,
                        'name' => "{$vCfg['color']} / {$vCfg['size']}",
                        'regular_price' => $item['regular_price'],
                        'sale_price' => $item['sale_price'],
                        'cost_price' => $item['cost_price'],
                        'stock_quantity' => 0,
                        'low_stock_threshold' => 5,
                        'weight_grams' => 320,
                        'is_active' => true,
                        'is_default' => $vIdx === 0,
                    ]);

                    $variant->attributeValues()->sync([
                        $cVal->id => ['attribute_id' => $colorAttr->id],
                        $sVal->id => ['attribute_id' => $sizeAttr->id],
                    ]);

                    $adjustStock->execute(
                        product: $product,
                        type: StockMovementType::StockIn,
                        quantity: (int) $vCfg['stock'],
                        variant: $variant,
                        actor: $admin,
                        reason: 'Demo opening variant stock',
                        unitCost: (float) $item['cost_price'],
                    );
                }
            }

            $createdProducts[] = $product->fresh();
        }

        // 5. Demo Customer + Saved Address + Sample Order
        $customer = User::query()->firstOrCreate(
            ['email' => 'customer@example.com'],
            [
                'name' => 'Tanvir Rahman',
                'phone' => '01712345678',
                'password' => 'password',
                'user_type' => UserType::Customer,
                'status' => UserStatus::Active,
                'email_verified_at' => now(),
            ],
        );

        CustomerProfile::query()->firstOrCreate(
            ['user_id' => $customer->id],
            ['marketing_opt_in' => true, 'total_orders_count' => 1, 'total_spent' => 2960.00],
        );

        CustomerAddress::query()->firstOrCreate(
            ['user_id' => $customer->id, 'label' => 'Home'],
            [
                'recipient_name' => 'Tanvir Rahman',
                'phone' => '01712345678',
                'division' => 'Dhaka',
                'district' => 'Dhaka',
                'upazila_thana' => 'Dhanmondi',
                'postal_code' => '1209',
                'address_line' => 'House 18, Road 7/A, Dhanmondi',
                'is_default_shipping' => true,
                'is_default_billing' => true,
            ],
        );

        if (Order::query()->where('order_number', 'ORD-261213-DEMO')->doesntExist() && isset($createdProducts[1])) {
            $sampleProduct = $createdProducts[1];
            $order = Order::query()->create([
                'order_number' => 'ORD-261213-DEMO',
                'user_id' => $customer->id,
                'customer_name' => $customer->name,
                'customer_email' => $customer->email,
                'customer_phone' => $customer->phone,
                'status' => OrderStatus::Confirmed,
                'payment_status' => PaymentStatus::Unpaid,
                'payment_method' => PaymentMethod::Cod,
                'currency' => 'BDT',
                'subtotal' => 2890.00,
                'discount_amount' => 0.00,
                'shipping_cost' => 70.00,
                'tax_amount' => 0.00,
                'grand_total' => 2960.00,
                'paid_amount' => 0.00,
                'due_amount' => 2960.00,
                'shipping_address_json' => [
                    'recipient_name' => 'Tanvir Rahman',
                    'phone' => '01712345678',
                    'division' => 'Dhaka',
                    'district' => 'Dhaka',
                    'upazila_thana' => 'Dhanmondi',
                    'address_line' => 'House 18, Road 7/A, Dhanmondi',
                ],
                'source' => 'web',
                'placed_at' => now()->subHours(5),
                'confirmed_at' => now()->subHours(3),
            ]);

            OrderItem::query()->create([
                'order_id' => $order->id,
                'product_id' => $sampleProduct->id,
                'product_name' => $sampleProduct->name,
                'variant_name' => 'Midnight Black / L',
                'sku' => $sampleProduct->sku.'-MID-L',
                'quantity' => 1,
                'unit_price' => 2890.00,
                'cost_price' => 1450.00,
                'line_total' => 2890.00,
            ]);

            Payment::query()->create([
                'order_id' => $order->id,
                'gateway' => PaymentMethod::Cod,
                'merchant_reference' => 'PAY-ORD-261213-DEMO',
                'amount' => 2960.00,
                'currency' => 'BDT',
                'status' => PaymentTransactionStatus::Pending,
            ]);

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => OrderStatus::Pending->value,
                'comment' => 'Order placed via Cash on Delivery.',
                'is_customer_visible' => true,
                'created_at' => now()->subHours(5),
            ]);

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'from_status' => OrderStatus::Pending->value,
                'to_status' => OrderStatus::Confirmed->value,
                'comment' => 'Confirmed by fulfillment team.',
                'is_customer_visible' => true,
                'changed_by' => $admin?->id,
                'created_at' => now()->subHours(3),
            ]);
        }

        app(CategoryTreeService::class)->clearCache();
    }

    /**
     * @param  array{0: int, 1: int, 2: int}  $topRgb
     * @param  array{0: int, 1: int, 2: int}  $bottomRgb
     * @return array{path: string, variants: array<string, string>}
     */
    private function generateProductImageSet(Product $product, string $suffix, array $topRgb, array $bottomRgb, string $title, string $label): array
    {
        $base = "products/{$product->id}/demo-{$suffix}";
        $detail = $this->generateEditorialWebp("{$base}_detail.webp", 800, 1000, $topRgb, $bottomRgb, $title, $label);
        $card = $this->generateEditorialWebp("{$base}_card.webp", 600, 750, $topRgb, $bottomRgb, $title, $label);
        $thumb = $this->generateEditorialWebp("{$base}_thumb.webp", 200, 250, $topRgb, $bottomRgb, $title, $label);

        return [
            'path' => $detail,
            'variants' => [
                'thumb' => $thumb,
                'card' => $card,
                'detail' => $detail,
            ],
        ];
    }

    /**
     * Generates a clean, minimalist editorial WebP studio graphic using PHP GD (zero external image downloads).
     *
     * @param  array{0: int, 1: int, 2: int}  $topRgb
     * @param  array{0: int, 1: int, 2: int}  $bottomRgb
     */
    private function generateEditorialWebp(string $relativePath, int $width, int $height, array $topRgb, array $bottomRgb, string $title, string $eyebrow): string
    {
        $im = imagecreatetruecolor($width, $height);

        for ($y = 0; $y < $height; $y++) {
            $ratio = $y / max(1, $height - 1);
            $r = (int) round($topRgb[0] + ($bottomRgb[0] - $topRgb[0]) * $ratio);
            $g = (int) round($topRgb[1] + ($bottomRgb[1] - $topRgb[1]) * $ratio);
            $b = (int) round($topRgb[2] + ($bottomRgb[2] - $topRgb[2]) * $ratio);
            $color = imagecolorallocate($im, $r, $g, $b);
            imageline($im, 0, $y, $width, $y, $color);
        }

        $luminance = (0.299 * $topRgb[0]) + (0.587 * $topRgb[1]) + (0.114 * $topRgb[2]);
        $fg = $luminance > 155
            ? imagecolorallocate($im, 24, 24, 27)
            : imagecolorallocate($im, 248, 248, 247);
        $muted = $luminance > 155
            ? imagecolorallocate($im, 100, 100, 105)
            : imagecolorallocate($im, 190, 190, 196);
        $frame = $luminance > 155
            ? imagecolorallocate($im, 175, 170, 162)
            : imagecolorallocate($im, 110, 110, 118);

        $pad = (int) round($width * 0.08);
        imagerectangle($im, $pad, $pad, $width - $pad, $height - $pad, $frame);

        if ($width >= 300) {
            imagestring($im, 3, $pad + 18, $pad + 20, substr($eyebrow, 0, 28), $muted);
            imagestring($im, 5, $pad + 18, (int) ($height * 0.46), substr($title, 0, 28), $fg);
            imagestring($im, 2, $pad + 18, $height - $pad - 28, 'ATELIER STUDIO EDITION', $muted);
        }

        ob_start();
        imagewebp($im, null, 85);
        $binary = (string) ob_get_clean();
        imagedestroy($im);

        Storage::disk((string) config('ecommerce.media.disk', 'public'))->put($relativePath, $binary);

        return $relativePath;
    }
}
