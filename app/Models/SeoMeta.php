<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'seoable_type',
    'seoable_id',
    'meta_title',
    'meta_description',
    'canonical_url',
    'robots',
    'og_title',
    'og_description',
    'og_image',
    'twitter_card',
    'schema_override_json',
])]
class SeoMeta extends Model
{
    protected $table = 'seo_meta';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'schema_override_json' => 'array',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function seoable(): MorphTo
    {
        return $this->morphTo();
    }
}
