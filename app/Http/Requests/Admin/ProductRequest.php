<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var Product|null $product */
        $product = $this->route('product');
        $maxKb = (int) config('ecommerce.media.max_upload_kb', 5120);

        return [
            'product_type' => ['required', Rule::enum(ProductType::class)],
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:191',
                Rule::unique('products', 'slug')->ignore($product?->id),
            ],
            'sku' => [
                'required',
                'string',
                'max:100',
                Rule::unique('products', 'sku')->ignore($product?->id),
            ],
            'barcode' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'secondary_category_ids' => ['nullable', 'array'],
            'secondary_category_ids.*' => ['integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'short_description' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'regular_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'lte:regular_price'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'sale_starts_at' => ['nullable', 'date'],
            'sale_ends_at' => ['nullable', 'date', 'after:sale_starts_at'],
            'initial_stock' => ['nullable', 'integer', 'min:0'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'track_inventory' => ['nullable', 'boolean'],
            'allow_backorder' => ['nullable', 'boolean'],
            'weight_grams' => ['nullable', 'integer', 'min:0'],
            'length_cm' => ['nullable', 'numeric', 'min:0'],
            'width_cm' => ['nullable', 'numeric', 'min:0'],
            'height_cm' => ['nullable', 'numeric', 'min:0'],
            'is_featured' => ['nullable', 'boolean'],
            'status' => ['required', Rule::enum(ProductStatus::class)],

            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'mimes:jpeg,jpg,png,webp,avif', "max:{$maxKb}"],
            'image_alts' => ['nullable', 'array'],
            'image_alts.*' => ['nullable', 'string', 'max:255'],
            'existing_image_alts' => ['nullable', 'array'],
            'existing_image_alts.*' => ['nullable', 'string', 'max:255'],

            'attribute_value_ids' => ['nullable', 'array'],
            'attribute_value_ids.*' => ['integer', 'exists:attribute_values,id'],
            'related_product_ids' => ['nullable', 'array'],
            'related_product_ids.*' => ['integer', 'exists:products,id'],

            'variants' => ['nullable', 'array'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.sku' => ['required_with:variants.*.name', 'string', 'max:100', 'distinct'],
            'variants.*.name' => ['required_with:variants.*.sku', 'string', 'max:255'],
            'variants.*.regular_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'variants.*.sale_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'variants.*.cost_price' => ['nullable', 'numeric', 'min:0'],
            'variants.*.initial_stock' => ['nullable', 'integer', 'min:0'],
            'variants.*.stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'variants.*.stock_original' => ['nullable', 'integer'],
            'variants.*.low_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'variants.*.weight_grams' => ['nullable', 'integer', 'min:0'],
            'variants.*.is_active' => ['nullable', 'boolean'],
            'variants.*.attribute_value_ids' => ['nullable', 'array'],
            'variants.*.attribute_value_ids.*' => ['integer', 'exists:attribute_values,id'],

            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'canonical_url' => ['nullable', 'url', 'max:500'],
            'robots' => ['nullable', 'string', 'max:60'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('status') === ProductStatus::Published->value) {
                    $admin = $this->user('admin');
                    if ($admin !== null && ! $admin->can('products.publish')) {
                        $validator->errors()->add('status', 'You do not have permission to publish products.');
                    }
                }

                $variants = (array) $this->input('variants', []);
                foreach ($variants as $index => $row) {
                    $regular = ($row['regular_price'] ?? '') !== '' ? (float) $row['regular_price'] : (float) $this->input('regular_price');
                    $sale = ($row['sale_price'] ?? '') !== '' ? (float) $row['sale_price'] : null;
                    if ($sale !== null && $sale > $regular) {
                        $validator->errors()->add("variants.{$index}.sale_price", 'Variant sale price cannot be higher than its regular price.');
                    }

                    $sku = strtoupper(trim((string) ($row['sku'] ?? '')));
                    if ($sku === '') {
                        continue;
                    }

                    $variantId = isset($row['id']) && $row['id'] !== '' ? (int) $row['id'] : null;

                    $exists = ProductVariant::withTrashed()
                        ->where('sku', $sku)
                        ->when($variantId !== null, fn ($q) => $q->where('id', '!=', $variantId))
                        ->exists();

                    if ($exists) {
                        $validator->errors()->add("variants.{$index}.sku", "Variant SKU '{$sku}' is already in use.");
                    }
                }
            },
        ];
    }
}
