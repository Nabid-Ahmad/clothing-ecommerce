<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CmsFooterRequest extends FormRequest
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
        return [
            'footer_description' => ['nullable', 'string', 'max:500'],
            'footer_newsletter_enabled' => ['nullable', 'boolean'],
            'footer_newsletter_placeholder' => ['nullable', 'string', 'max:120'],
            'footer_newsletter_button' => ['nullable', 'string', 'max:40'],
            'footer_col1_title' => ['required', 'string', 'max:60'],
            'footer_col2_title' => ['required', 'string', 'max:60'],
            'footer_col3_title' => ['required', 'string', 'max:60'],
            'footer_col4_title' => ['required', 'string', 'max:60'],
            'footer_useful_links' => ['nullable', 'array', 'max:12'],
            'footer_useful_links.*.label' => ['nullable', 'string', 'max:60'],
            'footer_useful_links.*.url' => ['nullable', 'string', 'max:255'],
            'footer_address' => ['nullable', 'string', 'max:255'],
            'footer_payment_note' => ['nullable', 'string', 'max:160'],
            'social_facebook' => ['nullable', 'url', 'max:255'],
            'social_instagram' => ['nullable', 'url', 'max:255'],
            'social_youtube' => ['nullable', 'url', 'max:255'],
            'social_tiktok' => ['nullable', 'url', 'max:255'],
            'social_whatsapp' => ['nullable', 'string', 'max:40'],
            'footer_copyright' => ['nullable', 'string', 'max:200'],
            'footer_bottom_note' => ['nullable', 'string', 'max:160'],
        ];
    }
}
