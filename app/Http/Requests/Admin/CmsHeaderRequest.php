<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CmsHeaderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('pages.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxKb = (int) config('ecommerce.media.max_upload_kb', 2048);

        return [
            'site_name' => ['required', 'string', 'max:120'],
            'header_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', "max:{$maxKb}"],
            'remove_logo' => ['nullable', 'boolean'],
            'announcement_enabled' => ['nullable', 'boolean'],
            'announcement_items' => ['nullable', 'array', 'max:10'],
            'announcement_items.*' => ['nullable', 'string', 'max:160'],
            'announcement_show_track' => ['nullable', 'boolean'],
            'announcement_show_phone' => ['nullable', 'boolean'],
            'search_placeholder' => ['required', 'string', 'max:120'],
            'header_show_categories_btn' => ['nullable', 'boolean'],
            'header_show_account' => ['nullable', 'boolean'],
            'header_show_cart' => ['nullable', 'boolean'],
            'header_show_category_links' => ['nullable', 'boolean'],
            'header_nav_links' => ['nullable', 'array', 'max:12'],
            'header_nav_links.*.label' => ['nullable', 'string', 'max:60'],
            'header_nav_links.*.url' => ['nullable', 'string', 'max:255'],
        ];
    }
}
