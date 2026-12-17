<?php

namespace App\Http\Requests\Admin;

use App\Enums\BannerPlacement;
use App\Models\Banner;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BannerRequest extends FormRequest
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
        /** @var Banner|null $banner */
        $banner = $this->route('banner');
        $maxKb = (int) config('ecommerce.media.max_upload_kb', 5120);

        return [
            'placement' => ['required', Rule::enum(BannerPlacement::class)],
            'title' => ['nullable', 'string', 'max:150'],
            'highlight' => ['nullable', 'string', 'max:150'],
            'button_label' => ['nullable', 'string', 'max:60'],
            'image' => [$banner === null ? 'required' : 'nullable', 'image', 'mimes:jpeg,jpg,png,webp,avif', "max:{$maxKb}"],
            'link_url' => ['nullable', 'string', 'max:500', 'regex:/^(\/(?!\/)|https?:\/\/)/i'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'link_url.regex' => 'The link must start with "/" (a page on this site) or with http:// or https://.',
        ];
    }
}
