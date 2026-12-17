<?php

namespace App\View\Composers;

use App\Models\Category;
use App\Models\Wishlist;
use App\Services\Cart\CartService;
use App\Services\CmsService;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class StorefrontLayoutComposer
{
    public const NAV_CACHE_KEY = 'storefront:nav_categories:v2';

    public function __construct(
        private readonly SettingsService $settings,
        private readonly CartService $cartService,
        private readonly CmsService $cms,
    ) {}

    public function compose(View $view): void
    {
        /** @var list<array{id: int, name: string, slug: string, children: list<array{id: int, name: string, slug: string}>}> $navCategories */
        $navCategories = Cache::remember(self::NAV_CACHE_KEY, now()->addMinutes(30), function (): array {
            return Category::query()
                ->whereNull('parent_id')
                ->where('is_active', true)
                ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('name')])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->limit(8)
                ->get()
                ->map(fn (Category $category): array => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'children' => $category->children->map(fn (Category $child): array => [
                        'id' => $child->id,
                        'name' => $child->name,
                        'slug' => $child->slug,
                    ])->values()->all(),
                ])
                ->values()
                ->all();
        });

        $request = request();
        $cartSummary = $this->cartService->summary($request);

        $customer = $request->user('web');
        $wishlistProductIds = $customer !== null
            ? Wishlist::query()->where('user_id', $customer->id)->pluck('product_id')->all()
            : [];

        $view->with([
            'storeSettings' => $this->settings->all(),
            'cmsHeader' => $this->cms->header(),
            'cmsFooter' => $this->cms->footer(),
            'cmsHomepage' => $this->cms->homepage(),
            'navCategories' => $navCategories,
            'initialCartSummary' => $cartSummary,
            'wishlistProductIds' => $wishlistProductIds,
        ]);
    }
}
