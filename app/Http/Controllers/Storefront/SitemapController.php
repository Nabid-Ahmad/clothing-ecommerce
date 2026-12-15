<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $urls = [
            ['loc' => route('home'), 'lastmod' => null],
            ['loc' => route('shop.index'), 'lastmod' => null],
            ['loc' => route('pages.about'), 'lastmod' => null],
            ['loc' => route('pages.shipping'), 'lastmod' => null],
            ['loc' => route('pages.privacy'), 'lastmod' => null],
            ['loc' => route('pages.terms'), 'lastmod' => null],
        ];

        Category::query()->where('is_active', true)->get(['slug', 'updated_at'])
            ->each(function (Category $category) use (&$urls): void {
                $urls[] = ['loc' => route('shop.category', $category->slug), 'lastmod' => $category->updated_at];
            });

        Product::query()->where('status', ProductStatus::Published)->get(['slug', 'updated_at'])
            ->each(function (Product $product) use (&$urls): void {
                $urls[] = ['loc' => route('product.show', $product->slug), 'lastmod' => $product->updated_at];
            });

        return response()
            ->view('storefront.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /cart',
            'Disallow: /checkout',
            'Disallow: /account',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /track-order',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain']);
    }
}
