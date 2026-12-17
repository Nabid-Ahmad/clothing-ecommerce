<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CmsHomepageRequest extends FormRequest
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
            'hero_show_about_btn' => ['nullable', 'boolean'],
            'hero_about_btn_label' => ['required', 'string', 'max:40'],
            'home_show_trust_strip' => ['nullable', 'boolean'],
            'home_show_categories' => ['nullable', 'boolean'],
            'home_show_why_choose_us' => ['nullable', 'boolean'],
            'home_show_explore' => ['nullable', 'boolean'],
            'home_show_reviews' => ['nullable', 'boolean'],
            'about_badge' => ['required', 'string', 'max:80'],
            'about_hero_title' => ['required', 'string', 'max:140'],
            'about_hero_highlight' => ['required', 'string', 'max:140'],
            'about_hero_intro' => ['required', 'string', 'max:600'],
            'about_story_heading' => ['required', 'string', 'max:120'],
            'about_story_accent' => ['required', 'string', 'max:120'],
            'about_story_body_1' => ['required', 'string', 'max:1000'],
            'about_story_body_2' => ['nullable', 'string', 'max:1000'],
            'about_promise_body' => ['required', 'string', 'max:800'],
        ];
    }
}
